<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\Tugas;
use App\Models\VideoPembelajaran;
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
     *
     * @param PolaJadwal $pola
     * @param bool $langsungKonfirmasi Jika true, pertemuan baru langsung berstatus dikonfirmasi; default false (draft).
     * @return int Jumlah pertemuan baru yang berhasil digenerate
     */
    public function generateFromPola(PolaJadwal $pola, bool $langsungKonfirmasi = false): int
    {
        return $this->executePatternSync($pola, $langsungKonfirmasi, false)['created'];
    }

    /**
     * Generate jadwal pertemuan beserta ringkasan jumlah bentrok yang dilewati.
     *
     * @return array{created: int, updated: int, skipped_conflict: int, preserved: int}
     */
    public function generateFromPolaWithStats(PolaJadwal $pola, bool $langsungKonfirmasi = false): array
    {
        return $this->executePatternSync($pola, $langsungKonfirmasi, false);
    }

    /**
     * Sinkronkan pertemuan MENDATANG yang masih kosong (tanpa absensi & tanpa konten) dari pola jadwal.
     *
     * @return array{created: int, updated: int, skipped_conflict: int, preserved: int}
     */
    public function syncFromPola(PolaJadwal $pola, bool $langsungKonfirmasi = true): array
    {
        return $this->executePatternSync($pola, $langsungKonfirmasi, true);
    }

    /**
     * Hitung perkiraan jumlah tanggal pertemuan yang cocok dengan rentang pola.
     */
    public function countExpectedDates(PolaJadwal $pola): int
    {
        $targetDay = self::$dayMap[strtolower($pola->hari)] ?? null;
        if ($targetDay === null) {
            return 0;
        }

        $ta = $pola->pengajaran?->tahunAjaran;
        [$startDate, $endDate] = $this->resolveEffectiveDateRange($pola, $ta);
        if ($startDate->gt($endDate)) {
            return 0;
        }

        $currentDate = $startDate->copy();
        if ($currentDate->dayOfWeek !== $targetDay) {
            $currentDate->next($targetDay);
        }

        $count = 0;
        while ($currentDate->lessThanOrEqualTo($endDate)) {
            $count++;
            $currentDate->addWeek();
        }

        return $count;
    }

    private function resolveEffectiveDateRange(PolaJadwal $pola, $ta): array
    {
        $startDate = Carbon::parse($pola->tanggal_mulai);
        $endDate   = Carbon::parse($pola->tanggal_selesai);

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

        return [$startDate, $endDate];
    }

    /**
     * @return array{created: int, updated: int, skipped_conflict: int, preserved: int}
     */
    private function executePatternSync(PolaJadwal $pola, bool $langsungKonfirmasi, bool $syncMode): array
    {
        $emptyStats = ['created' => 0, 'updated' => 0, 'skipped_conflict' => 0, 'preserved' => 0];
        $targetDay = self::$dayMap[strtolower($pola->hari)] ?? null;
        if ($targetDay === null) {
            return $emptyStats;
        }

        return DB::transaction(function () use ($pola, $targetDay, $langsungKonfirmasi, $syncMode, $emptyStats) {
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

            [$startDate, $endDate] = $this->resolveEffectiveDateRange($lockedPola, $ta);
            if ($startDate->gt($endDate)) {
                return $emptyStats;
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

            $existingIds = $existingJadwals->pluck('id')->all();
            $absensiJadwalIds = empty($existingIds)
                ? []
                : Absensi::whereIn('jadwal_pertemuan_id', $existingIds)->distinct()->pluck('jadwal_pertemuan_id')->all();

            $contentJadwalIds = [];
            if ($syncMode && !empty($existingIds)) {
                $contentJadwalIds = array_unique(array_merge(
                    Materi::whereIn('jadwal_pertemuan_id', $existingIds)->pluck('jadwal_pertemuan_id')->all(),
                    VideoPembelajaran::whereIn('jadwal_pertemuan_id', $existingIds)->pluck('jadwal_pertemuan_id')->all(),
                    Tugas::whereIn('jadwal_pertemuan_id', $existingIds)->pluck('jadwal_pertemuan_id')->all(),
                    Kuis::whereIn('jadwal_pertemuan_id', $existingIds)->pluck('jadwal_pertemuan_id')->all()
                ));
            }

            $nowWib = Carbon::now('Asia/Jakarta');
            $todayStr = $nowWib->toDateString();
            $nowTimeStr = $nowWib->format('H:i:s');

            $usedNumbers = $existingJadwals->pluck('pertemuan_ke')->all();
            $stats = $emptyStats;
            $nextPertemuan = 1;
            $targetStatus = $langsungKonfirmasi ? JadwalPertemuan::STATUS_DIKONFIRMASI : JadwalPertemuan::STATUS_DRAFT;

            while ($currentDate->lessThanOrEqualTo($endDate)) {
                $tanggalStr = $currentDate->format('Y-m-d');
                $meetingsOnDate = $existingJadwals->filter(fn($j) => $j->tanggal->format('Y-m-d') === $tanggalStr);
                $polaMeeting = $meetingsOnDate->firstWhere('pola_jadwal_id', $lockedPola->id);

                $isUpcomingDate = $tanggalStr > $todayStr
                    || ($tanggalStr === $todayStr && $lockedPola->jam_mulai > $nowTimeStr);

                if ($polaMeeting) {
                    $hasAbsensi = in_array($polaMeeting->id, $absensiJadwalIds, true);
                    $hasContent = in_array($polaMeeting->id, $contentJadwalIds, true);

                    if ($syncMode) {
                        $mDate = $polaMeeting->tanggal->format('Y-m-d');
                        $isUpcomingMeeting = $mDate > $todayStr
                            || ($mDate === $todayStr && $polaMeeting->jam_mulai > $nowTimeStr);

                        if (!$isUpcomingMeeting || $polaMeeting->isDibatalkan() || $hasAbsensi || $hasContent) {
                            $stats['preserved']++;
                            $currentDate->addWeek();
                            continue;
                        }

                        $timeChanged = ($polaMeeting->jam_mulai !== $lockedPola->jam_mulai || $polaMeeting->jam_selesai !== $lockedPola->jam_selesai);
                        if ($timeChanged) {
                            $conflict = $this->validateConflict(
                                $lockedPola->pengajaran_id,
                                $tanggalStr,
                                $lockedPola->jam_mulai,
                                $lockedPola->jam_selesai,
                                $polaMeeting->id
                            );

                            if ($conflict) {
                                $stats['skipped_conflict']++;
                            } else {
                                $polaMeeting->update([
                                    'jam_mulai'   => $lockedPola->jam_mulai,
                                    'jam_selesai' => $lockedPola->jam_selesai,
                                ]);
                                $stats['updated']++;
                            }
                        } else {
                            $stats['preserved']++;
                        }
                    } else {
                        if ($polaMeeting->isDikonfirmasi() || $hasAbsensi) {
                            $stats['preserved']++;
                            $currentDate->addWeek();
                            continue;
                        }

                        if ($polaMeeting->isDraft()) {
                            $timeChanged = ($polaMeeting->jam_mulai !== $lockedPola->jam_mulai || $polaMeeting->jam_selesai !== $lockedPola->jam_selesai);
                            if ($timeChanged) {
                                $conflict = $this->validateConflict(
                                    $lockedPola->pengajaran_id,
                                    $tanggalStr,
                                    $lockedPola->jam_mulai,
                                    $lockedPola->jam_selesai,
                                    $polaMeeting->id
                                );

                                if ($conflict) {
                                    $stats['skipped_conflict']++;
                                } else {
                                    $polaMeeting->update([
                                        'jam_mulai'   => $lockedPola->jam_mulai,
                                        'jam_selesai' => $lockedPola->jam_selesai,
                                    ]);
                                    $stats['updated']++;
                                }
                            }
                        }
                    }
                } else {
                    if ($syncMode && !$isUpcomingDate) {
                        $currentDate->addWeek();
                        continue;
                    }

                    $conflict = $this->validateConflict(
                        $lockedPola->pengajaran_id,
                        $tanggalStr,
                        $lockedPola->jam_mulai,
                        $lockedPola->jam_selesai
                    );

                    if ($conflict) {
                        $stats['skipped_conflict']++;
                    } else {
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
                            'status_konfirmasi' => $targetStatus,
                        ]);

                        $existingJadwals->push($newJadwal);
                        $stats['created']++;
                    }
                }

                $currentDate->addWeek();
            }

            return $stats;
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
