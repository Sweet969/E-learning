<?php

namespace Database\Seeders;

use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\VideoPembelajaran;
use App\Services\JadwalService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoRuangMapelSeeder extends Seeder
{
    /**
     * Seeder lanjutan untuk mengisi Ruang Mapel (pertemuan terkonfirmasi dari PolaJadwal
     * serta variasi materi, video, tugas, dan kuis per pertemuan) untuk kelas X-A, X-B, XI-A, XI-B.
     *
     * Jalankan HANYA setelah `php artisan migrate` mengeksekusi kolom `jadwal_pertemuan_id`.
     */
    public function run(): void
    {
        foreach (['materi', 'video_pembelajaran', 'tugas', 'kuis'] as $table) {
            if (!Schema::hasColumn($table, 'jadwal_pertemuan_id')) {
                throw new \RuntimeException(
                    "Kolom 'jadwal_pertemuan_id' belum ada pada tabel '{$table}'. Jalankan `php artisan migrate` terlebih dahulu."
                );
            }
        }

        $tahunAjaran = TahunAjaran::where('is_aktif', true)->first();
        if (!$tahunAjaran) {
            throw new \RuntimeException('Tahun Pelajaran aktif tidak ditemukan.');
        }

        $kelasIds = Kelas::where('tahun_ajaran_id', $tahunAjaran->id)
            ->whereIn('nama', ['X-A', 'X-B', 'XI-A', 'XI-B'])
            ->pluck('id');

        if ($kelasIds->isEmpty()) {
            throw new \RuntimeException('Kelas demo (X-A, X-B, XI-A, XI-B) tidak ditemukan pada Tahun Pelajaran aktif.');
        }

        $jadwalService = app(JadwalService::class);
        $now = Carbon::now('Asia/Jakarta');

        $stats = [
            'pola_diproses'       => 0,
            'pertemuan_digenerate'=> 0,
            'pertemuan_dikonfirm' => 0,
            'konten_dikaitkan'    => 0,
            'materi_baru'         => 0,
            'video_baru'          => 0,
            'tugas_baru'          => 0,
            'kuis_baru'           => 0,
        ];

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->whereIn('kelas_id', $kelasIds)
            ->get();

        // 1. Generate pertemuan otomatis dari PolaJadwal via JadwalService & konfirmasikan
        $polas = PolaJadwal::whereIn('pengajaran_id', $pengajaranList->pluck('id'))->get();
        foreach ($polas as $pola) {
            $stats['pola_diproses']++;
            $stats['pertemuan_digenerate'] += $jadwalService->generateFromPola($pola);
        }

        DB::transaction(function () use ($pengajaranList, $now, &$stats) {
            $stats['pertemuan_dikonfirm'] = JadwalPertemuan::whereIn('pengajaran_id', $pengajaranList->pluck('id'))
                ->where('status_konfirmasi', JadwalPertemuan::STATUS_DRAFT)
                ->update(['status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI]);

            foreach ($pengajaranList as $pengajaran) {
                $pertemuan = JadwalPertemuan::where('pengajaran_id', $pengajaran->id)
                    ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
                    ->orderBy('pertemuan_ke')
                    ->get();

                if ($pertemuan->isEmpty()) {
                    continue;
                }

                // Tentukan 3 titik pertemuan (awal/lampau, terdekat, lanjutan)
                $pPertama = $pertemuan->first();
                $pAktif = $pertemuan->first(fn($j) => $j->status !== 'selesai') ?? $pertemuan->last();
                $pBerikutnya = $pertemuan->first(fn($j) => $j->id !== $pAktif->id && $j->tanggal >= $pAktif->tanggal) ?? $pAktif;

                // Kaitkan konten demo yang belum punya jadwal_pertemuan_id (sisakan maksimal 1 materi pertama sebagai "Umum")
                $unlinkedMateri = Materi::where('pengajaran_id', $pengajaran->id)
                    ->whereNull('jadwal_pertemuan_id')
                    ->orderBy('id')
                    ->get();

                foreach ($unlinkedMateri->skip(1) as $idx => $m) {
                    $target = $idx % 2 === 0 ? $pPertama : $pAktif;
                    $m->update(['jadwal_pertemuan_id' => $target->id]);
                    $stats['konten_dikaitkan']++;
                }

                $stats['konten_dikaitkan'] += VideoPembelajaran::where('pengajaran_id', $pengajaran->id)
                    ->whereNull('jadwal_pertemuan_id')
                    ->update(['jadwal_pertemuan_id' => $pAktif->id]);

                $unlinkedTugas = Tugas::where('pengajaran_id', $pengajaran->id)
                    ->whereNull('jadwal_pertemuan_id')
                    ->orderBy('id')
                    ->get();
                foreach ($unlinkedTugas->skip(1) as $t) {
                    $t->update(['jadwal_pertemuan_id' => $pAktif->id]);
                    $stats['konten_dikaitkan']++;
                }

                $stats['konten_dikaitkan'] += Kuis::where('pengajaran_id', $pengajaran->id)
                    ->whereNull('jadwal_pertemuan_id')
                    ->update(['jadwal_pertemuan_id' => $pBerikutnya->id]);

                // Tambahkan variasi materi, video, tugas, kuis terikat pertemuan (idempoten)
                $mapelNama = $pengajaran->mataPelajaran?->nama ?? 'Mata Pelajaran';
                $kelasNama = $pengajaran->kelas?->nama ?? 'Kelas';

                $m1 = Materi::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaran->id,
                        'judul'         => "Ringkasan Sesi {$mapelNama} ({$kelasNama})",
                    ],
                    [
                        'jadwal_pertemuan_id' => $pAktif->id,
                        'deskripsi'           => "Materi inti pertemuan {$mapelNama} untuk kelas {$kelasNama}.",
                        'urutan'              => 1,
                        'is_published'        => true,
                    ]
                );
                if ($m1->wasRecentlyCreated) {
                    $stats['materi_baru']++;
                }

                $v1 = VideoPembelajaran::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaran->id,
                        'judul'         => "Video Pengantar {$mapelNama} ({$kelasNama})",
                    ],
                    [
                        'jadwal_pertemuan_id' => $pAktif->id,
                        'deskripsi'           => "Penjelasan ringkas konsep {$mapelNama}.",
                        'url_video'           => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'urutan'              => 1,
                        'is_published'        => true,
                    ]
                );
                if ($v1->wasRecentlyCreated) {
                    $stats['video_baru']++;
                }

                $t1 = Tugas::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaran->id,
                        'judul'         => "Latihan Terstruktur {$mapelNama} ({$kelasNama})",
                    ],
                    [
                        'jadwal_pertemuan_id' => $pAktif->id,
                        'deskripsi'           => "Kerjakan latihan pemahaman konsep {$mapelNama} sebelum tenggat.",
                        'tipe_pengumpulan'    => 'teks',
                        'batas_pengumpulan'   => $now->copy()->addDays(4)->setTime(23, 59, 0),
                        'is_nilai_published'  => false,
                    ]
                );
                if ($t1->wasRecentlyCreated) {
                    $stats['tugas_baru']++;
                }

                $k1 = Kuis::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaran->id,
                        'judul'         => "Kuis Singkat {$mapelNama} ({$kelasNama})",
                    ],
                    [
                        'jadwal_pertemuan_id' => $pBerikutnya->id,
                        'deskripsi'           => "Evaluasi pemahaman pertemuan {$mapelNama}.",
                        'durasi_menit'        => 20,
                        'max_percobaan'       => 1,
                        'waktu_mulai'         => $now->copy()->subHour(),
                        'waktu_selesai'       => $now->copy()->addDays(5),
                        'is_nilai_published'  => false,
                    ]
                );
                if ($k1->wasRecentlyCreated) {
                    $stats['kuis_baru']++;
                }
            }
        });

        if ($this->command) {
            $this->command->info(
                "DemoRuangMapelSeeder selesai -> Pola: {$stats['pola_diproses']}, Pertemuan baru: {$stats['pertemuan_digenerate']}, " .
                "Dikonfirmasi: {$stats['pertemuan_dikonfirm']}, Konten dikaitkan: {$stats['konten_dikaitkan']}, " .
                "Materi baru: {$stats['materi_baru']}, Video baru: {$stats['video_baru']}, " .
                "Tugas baru: {$stats['tugas_baru']}, Kuis baru: {$stats['kuis_baru']}."
            );
        }
    }
}
