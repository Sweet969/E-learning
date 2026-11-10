<?php

namespace App\Services;

use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JadwalService
{
    /**
     * Map nama hari Bahasa Indonesia ke Carbon dayOfWeek (1 = Monday, ..., 6 = Saturday).
     */
    protected static array $dayMap = [
        'senin'  => Carbon::MONDAY,
        'selasa' => Carbon::TUESDAY,
        'rabu'   => Carbon::WEDNESDAY,
        'kamis'  => Carbon::THURSDAY,
        'jumat'  => Carbon::FRIDAY,
        'sabtu'  => Carbon::SATURDAY,
    ];

    /**
     * Generate jadwal pertemuan berulang mingguan dari sebuah pola jadwal.
     * Pertemuan baru yang dihasilkan selalu berstatus DRAFT.
     *
     * @param PolaJadwal $pola
     * @return int Jumlah pertemuan draft baru yang berhasil digenerate
     */
    public function generateFromPola(PolaJadwal $pola): int
    {
        $targetDay = self::$dayMap[strtolower($pola->hari)] ?? null;
        if ($targetDay === null) {
            return 0;
        }

        return DB::transaction(function () use ($pola, $targetDay) {
            // 1. Ambil data induk pengajaran
            $pengajaran = Pengajaran::with('tahunAjaran')->where('id', $pola->pengajaran_id)->firstOrFail();
            $ta = $pengajaran->tahunAjaran;

            // 2. Kunci seluruh pengajaran terkait (guru yang sama atau kelas yang sama) secara terurut untuk mencegah race condition / deadlock
            $relatedPengajaranIds = Pengajaran::where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id)
                ->where(function ($q) use ($pengajaran) {
                    $q->where('guru_id', $pengajaran->guru_id)
                      ->orWhere('kelas_id', $pengajaran->kelas_id);
                })
                ->orderBy('id')
                ->pluck('id')
                ->all();
            Pengajaran::whereIn('id', $relatedPengajaranIds)->orderBy('id')->lockForUpdate()->get();

            // 3. Kunci pola jadwal
            $lockedPola = PolaJadwal::where('id', $pola->id)->lockForUpdate()->firstOrFail();

            $startDate = Carbon::parse($lockedPola->tanggal_mulai);
            $endDate   = Carbon::parse($lockedPola->tanggal_selesai);

            // Batasi rentang tanggal efektif agar berada dalam periode tahun ajaran yang berlaku
            if ($ta) {
                if ($ta->tanggal_mulai) {
                    $taStart = Carbon::parse($ta->tanggal_mulai);
                    if ($startDate->lt($taStart)) {
                        $startDate = $taStart->copy();
                    }
                }
                if ($ta->tanggal_selesai) {
                    $taEnd = Carbon::parse($ta->tanggal_selesai);
                    if ($endDate->gt($taEnd)) {
                        $endDate = $taEnd->copy();
                    }
                }
            }

            if ($startDate->gt($endDate)) {
                return 0;
            }

            // Cari tanggal pertama yang cocok dengan hari pola
            $currentDate = $startDate->copy();
            if ($currentDate->dayOfWeek !== $targetDay) {
                $currentDate->next($targetDay);
            }

            // Ambil semua jadwal eksisting untuk pengajaran ini dengan row locking
            $existingJadwals = JadwalPertemuan::where('pengajaran_id', $lockedPola->pengajaran_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $usedNumbers = $existingJadwals->pluck('pertemuan_ke')->all();
            $createdCount = 0;
            $nextPertemuan = 1;

            while ($currentDate->lessThanOrEqualTo($endDate)) {
                $tanggalStr = $currentDate->format('Y-m-d');

                // Filter pertemuan eksisting pada tanggal ini
                $meetingsOnDate = $existingJadwals->filter(fn($j) => $j->tanggal->format('Y-m-d') === $tanggalStr);

                // Cek apakah sudah ada pertemuan yang berasal DARI POLA INI
                $polaMeeting = $meetingsOnDate->firstWhere('pola_jadwal_id', $lockedPola->id);

                if ($polaMeeting) {
                    // Pertemuan dari pola ini sudah ada
                    // A. Jika sudah dikonfirmasi atau sudah memiliki absensi: JANGAN UBAH (Preservasi total)
                    if ($polaMeeting->isDikonfirmasi() || $polaMeeting->absensi()->exists()) {
                        $currentDate->addWeek();
                        continue;
                    }

                    // B. Jika masih draft dan belum ada absensi: sesuaikan waktu jika pola berubah
                    if ($polaMeeting->isDraft()) {
                        $timeChanged = ($polaMeeting->jam_mulai !== $lockedPola->jam_mulai || $polaMeeting->jam_selesai !== $lockedPola->jam_selesai);
                        if ($timeChanged) {
                            // Validasi bentrok sebelum menerapkan perubahan jam pada draft
                            $conflict = $this->validateConflict(
                                $lockedPola->pengajaran_id,
                                $tanggalStr,
                                $lockedPola->jam_mulai,
                                $lockedPola->jam_selesai,
                                $polaMeeting->id
                            );

                            if (!$conflict) {
                                $polaMeeting->update([
                                    'jam_mulai'   => $lockedPola->jam_mulai,
                                    'jam_selesai' => $lockedPola->jam_selesai,
                                ]);
                            }
                        }
                    }
                } else {
                    // Belum ada pertemuan untuk pola ini pada tanggal tersebut.
                    // Periksa apakah waktu pola ini bertabrakan dengan jadwal lain yang sudah ada pada tanggal yang sama
                    // (misalnya manual, dari pola lain, atau jadwal guru/kelas lain).
                    $conflict = $this->validateConflict(
                        $lockedPola->pengajaran_id,
                        $tanggalStr,
                        $lockedPola->jam_mulai,
                        $lockedPola->jam_selesai
                    );

                    // Jika tidak ada bentrok, buat draft baru!
                    // Ini memungkinkan satu pengajaran memiliki beberapa pertemuan pada tanggal yang sama dari pola berbeda.
                    if (!$conflict) {
                        while (in_array($nextPertemuan, $usedNumbers, true)) {
                            $nextPertemuan++;
                        }

                        $pertemuanKe = $nextPertemuan;
                        $usedNumbers[] = $pertemuanKe;
                        $nextPertemuan++;

                        $newJadwal = JadwalPertemuan::create([
                            'pengajaran_id'     => $lockedPola->pengajaran_id,
                            'pola_jadwal_id'    => $lockedPola->id,
                            'pertemuan_ke'      => $pertemuanKe,
                            'tanggal'           => $tanggalStr,
                            'jam_mulai'         => $lockedPola->jam_mulai,
                            'jam_selesai'       => $lockedPola->jam_selesai,
                            'topik'             => "Pertemuan {$pertemuanKe}",
                            'is_generated'      => true,
                            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
                        ]);

                        $existingJadwals->push($newJadwal);
                        $createdCount++;
                    }
                }

                $currentDate->addWeek();
            }

            return $createdCount;
        });
    }

    /**
     * Memvalidasi apakah tanggal berada dalam periode tahun ajaran pengajaran.
     */
    public function validateWithinTahunAjaran(int $pengajaranId, string $tanggal): bool
    {
        $pengajaran = Pengajaran::with('tahunAjaran')->find($pengajaranId);
        if (!$pengajaran || !$pengajaran->tahunAjaran) {
            return false;
        }

        $ta = $pengajaran->tahunAjaran;
        $tgl = Carbon::parse($tanggal);

        if ($ta->tanggal_mulai && $tgl->lt(Carbon::parse($ta->tanggal_mulai))) {
            return false;
        }
        if ($ta->tanggal_selesai && $tgl->gt(Carbon::parse($ta->tanggal_selesai))) {
            return false;
        }

        return true;
    }

    /**
     * Validasi bentrok jadwal (overlap rentang waktu):
     * 1. Bentrok dalam pengajaran yang sama
     * 2. Bentrok guru mengajar dua kelas bersamaan
     * 3. Bentrok kelas mengikuti dua pelajaran bersamaan
     *
     * Logika overlap: jam_mulai_baru < jam_selesai_lama AND jam_selesai_baru > jam_mulai_lama
     *
     * @return string|null Pesan kesalahan jika terjadi bentrok, atau null jika valid
     */
    public function validateConflict(
        int $pengajaranId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $excludeJadwalId = null
    ): ?string {
        $pengajaran = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])->find($pengajaranId);
        if (!$pengajaran) {
            return 'Data pengajaran tidak ditemukan.';
        }

        // Format waktu agar perbandingan string konsisten (H:i:s)
        $jamMulaiFormatted = substr($jamMulai, 0, 5) . ':00';
        $jamSelesaiFormatted = substr($jamSelesai, 0, 5) . ':00';

        // 1. Bentrok dalam pengajaran yang sama
        $conflictPengajaran = JadwalPertemuan::where('pengajaran_id', $pengajaranId)
            ->when($excludeJadwalId, fn($q) => $q->where('id', '!=', $excludeJadwalId))
            ->where('status_konfirmasi', '!=', JadwalPertemuan::STATUS_DIBATALKAN)
            ->whereDate('tanggal', $tanggal)
            ->where('jam_mulai', '<', $jamSelesaiFormatted)
            ->where('jam_selesai', '>', $jamMulaiFormatted)
            ->first();

        if ($conflictPengajaran) {
            return "Bentrok: Sudah terdapat Pertemuan Ke-{$conflictPengajaran->pertemuan_ke} pada mata pelajaran dan kelas ini pada jam " .
                substr($conflictPengajaran->jam_mulai, 0, 5) . " - " . substr($conflictPengajaran->jam_selesai, 0, 5) . ".";
        }

        // 2. Bentrok Guru (Guru tidak boleh mengajar kelas lain pada waktu bersamaan)
        $conflictGuru = JadwalPertemuan::whereHas('pengajaran', function ($q) use ($pengajaran) {
                $q->where('guru_id', $pengajaran->guru_id);
            })
            ->when($excludeJadwalId, fn($q) => $q->where('id', '!=', $excludeJadwalId))
            ->where('status_konfirmasi', '!=', JadwalPertemuan::STATUS_DIBATALKAN)
            ->whereDate('tanggal', $tanggal)
            ->where('jam_mulai', '<', $jamSelesaiFormatted)
            ->where('jam_selesai', '>', $jamMulaiFormatted)
            ->with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->first();

        if ($conflictGuru) {
            $guruName = $pengajaran->guru?->name ?? 'Guru bersangkutan';
            $kelasNama = $conflictGuru->pengajaran?->kelas
                ? ($conflictGuru->pengajaran->kelas->jenjang . ' ' . $conflictGuru->pengajaran->kelas->tingkat . ' ' . $conflictGuru->pengajaran->kelas->nama)
                : 'kelas lain';
            return "Bentrok: {$guruName} sudah memiliki jadwal mengajar di {$kelasNama} pada jam " .
                substr($conflictGuru->jam_mulai, 0, 5) . " - " . substr($conflictGuru->jam_selesai, 0, 5) . ".";
        }

        // 3. Bentrok Kelas (Kelas tidak boleh mengikuti dua mapel pada waktu bersamaan)
        $conflictKelas = JadwalPertemuan::whereHas('pengajaran', function ($q) use ($pengajaran) {
                $q->where('kelas_id', $pengajaran->kelas_id);
            })
            ->when($excludeJadwalId, fn($q) => $q->where('id', '!=', $excludeJadwalId))
            ->where('status_konfirmasi', '!=', JadwalPertemuan::STATUS_DIBATALKAN)
            ->whereDate('tanggal', $tanggal)
            ->where('jam_mulai', '<', $jamSelesaiFormatted)
            ->where('jam_selesai', '>', $jamMulaiFormatted)
            ->with(['pengajaran.mataPelajaran'])
            ->first();

        if ($conflictKelas) {
            $kelasNama = $pengajaran->kelas?->nama ?? 'Kelas bersangkutan';
            $mapelNama = $conflictKelas->pengajaran?->mataPelajaran?->nama ?? 'mata pelajaran lain';
            return "Bentrok: Kelas {$kelasNama} sudah memiliki jadwal pelajaran {$mapelNama} pada jam " .
                substr($conflictKelas->jam_mulai, 0, 5) . " - " . substr($conflictKelas->jam_selesai, 0, 5) . ".";
        }

        return null;
    }
}
