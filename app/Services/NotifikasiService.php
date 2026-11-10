<?php

namespace App\Services;

use App\Models\ForumDiskusi;
use App\Models\Kuis;
use App\Models\Notifikasi;
use App\Models\SiswaKelas;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Support\Collection;

class NotifikasiService
{
    /**
     * Kirim notifikasi tunggal ke pengguna tertentu.
     */
    public function kirim(User|int $user, string $judul, string $pesan, string $tipe, ?string $url = null): Notifikasi
    {
        $userId = $user instanceof User ? $user->id : $user;

        return Notifikasi::create([
            'user_id' => $userId,
            'judul'   => $judul,
            'pesan'   => $pesan,
            'tipe'    => $tipe,
            'url'     => $url,
            'is_read' => false,
        ]);
    }

    /**
     * Kirim notifikasi ke banyak pengguna sekaligus (bulk insert).
     */
    public function kirimKeBanyak(array|Collection $userIds, string $judul, string $pesan, string $tipe, ?string $url = null): void
    {
        $now = now();
        $records = [];

        foreach ($userIds as $userId) {
            $records[] = [
                'user_id'    => $userId,
                'judul'      => $judul,
                'pesan'      => $pesan,
                'tipe'       => $tipe,
                'url'        => $url,
                'is_read'    => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($records)) {
            Notifikasi::insert($records);
        }
    }

    /**
     * Kirim notifikasi ke seluruh siswa dalam satu rombel kelas.
     */
    public function kirimKeSiswaKelas(int $kelasId, string $judul, string $pesan, string $tipe, ?string $url = null): void
    {
        $siswaIds = SiswaKelas::where('kelas_id', $kelasId)->pluck('siswa_id')->all();
        $this->kirimKeBanyak($siswaIds, $judul, $pesan, $tipe, $url);
    }

    /**
     * Kirim notifikasi tugas baru ke siswa rombel.
     */
    public function notifyTugasBaru(Tugas $tugas): void
    {
        $pengajaran = $tugas->pengajaran;
        if (!$pengajaran) return;

        $judul = 'Tugas Baru: ' . $tugas->judul;
        $mapelNama = $pengajaran->mataPelajaran->nama ?? 'Mata Pelajaran';
        $guruNama = $pengajaran->guru->name ?? 'Guru';
        $tenggat = $tugas->batas_pengumpulan ? $tugas->batas_pengumpulan->format('d/m/Y H:i') : 'Tanpa batas waktu';
        $pesan = "Guru {$guruNama} menerbitkan tugas baru untuk {$mapelNama}. Batas waktu: {$tenggat}.";
        $url = route('siswa.tugas.show', $tugas->id);

        $this->kirimKeSiswaKelas($pengajaran->kelas_id, $judul, $pesan, 'tugas', $url);
    }

    /**
     * Kirim notifikasi kuis baru ke siswa rombel.
     */
    public function notifyKuisBaru(Kuis $kuis): void
    {
        $pengajaran = $kuis->pengajaran;
        if (!$pengajaran) return;

        $judul = 'Kuis Baru: ' . $kuis->judul;
        $mapelNama = $pengajaran->mataPelajaran->nama ?? 'Mata Pelajaran';
        $pesan = "Kuis daring untuk {$mapelNama} telah dibuka dengan durasi {$kuis->durasi_menit} menit.";
        $url = route('siswa.kuis.index');

        $this->kirimKeSiswaKelas($pengajaran->kelas_id, $judul, $pesan, 'kuis', $url);
    }

    /**
     * Kirim notifikasi nilai tugas dipublikasikan ke siswa yang mengumpulkan.
     */
    public function notifyNilaiTugasDipublikasikan(Tugas $tugas): void
    {
        $pengajaran = $tugas->pengajaran;
        if (!$pengajaran) return;

        $siswaIds = $tugas->pengumpulan()->pluck('siswa_id')->all();
        if (empty($siswaIds)) return;

        $judul = 'Nilai Tugas Telah Diumumkan: ' . $tugas->judul;
        $mapelNama = $pengajaran->mataPelajaran->nama ?? 'Mata Pelajaran';
        $pesan = "Hasil evaluasi nilai untuk tugas {$tugas->judul} ({$mapelNama}) telah dipublikasikan oleh guru.";
        $url = route('siswa.tugas.show', $tugas->id);

        $this->kirimKeBanyak($siswaIds, $judul, $pesan, 'nilai', $url);
    }

    /**
     * Kirim notifikasi topik diskusi baru.
     */
    public function notifyForumTopik(ForumDiskusi $topik): void
    {
        $pengajaran = $topik->pengajaran;
        if (!$pengajaran) return;

        $authorId = $topik->user_id;

        // Jika siswa yang membuat topik -> notifikasi ke guru pengampu
        if ($topik->user && $topik->user->isSiswa() && $pengajaran->guru_id !== $authorId) {
            $this->kirim(
                $pengajaran->guru_id,
                'Topik Diskusi Baru: ' . $topik->judul,
                "Siswa {$topik->user->name} memulai topik diskusi baru pada kelas {$pengajaran->kelas->nama_lengkap}.",
                'forum',
                route('guru.forum.show', $topik->id)
            );
        }

        // Notifikasi ke rekan siswa di kelas kecuali si pembuat
        $siswaIds = SiswaKelas::where('kelas_id', $pengajaran->kelas_id)
            ->where('siswa_id', '!=', $authorId)
            ->pluck('siswa_id')
            ->all();

        $this->kirimKeBanyak(
            $siswaIds,
            'Topik Diskusi Baru: ' . $topik->judul,
            "Terdapat diskusi baru pada mata pelajaran {$pengajaran->mataPelajaran->nama}: \"{$topik->judul}\".",
            'forum',
            route('siswa.forum.show', $topik->id)
        );
    }

    /**
     * Kirim notifikasi balasan diskusi.
     */
    public function notifyForumReply(ForumDiskusi $reply): void
    {
        $topik = $reply->parent;
        if (!$topik) return;

        $pengajaran = $reply->pengajaran;
        $authorId = $reply->user_id;

        // Notifikasi pemilik topik jika bukan dirinya yang membalas
        if ($topik->user_id !== $authorId) {
            $url = $topik->user && $topik->user->isGuru()
                ? route('guru.forum.show', $topik->id)
                : route('siswa.forum.show', $topik->id);

            $this->kirim(
                $topik->user_id,
                'Tanggapan Baru di Diskusi',
                "{$reply->user->name} menanggapi topik diskusi: \"{$topik->judul}\".",
                'forum',
                $url
            );
        }

        // Jika yang membalas siswa dan guru bukan pembuat topik -> berikan info ke guru
        if ($reply->user && $reply->user->isSiswa() && $pengajaran->guru_id !== $topik->user_id && $pengajaran->guru_id !== $authorId) {
            $this->kirim(
                $pengajaran->guru_id,
                'Tanggapan Siswa di Forum',
                "Siswa {$reply->user->name} menanggapi diskusi \"{$topik->judul}\".",
                'forum',
                route('guru.forum.show', $topik->id)
            );
        }
    }

    /**
     * Ambil notifikasi belum dibaca untuk user.
     */
    public function getBelumDibaca(int $userId, int $limit = 5)
    {
        return Notifikasi::where('user_id', $userId)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->take($limit)
            ->get();
    }

    /**
     * Hitung total notifikasi belum dibaca.
     */
    public function hitungBelumDibaca(int $userId): int
    {
        return Notifikasi::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Tandai notifikasi sebagai telah dibaca.
     */
    public function tandaiDibaca(int $notifikasiId, int $userId): bool
    {
        $notifikasi = Notifikasi::where('id', $notifikasiId)
            ->where('user_id', $userId)
            ->first();

        if ($notifikasi) {
            return (bool) $notifikasi->update(['is_read' => true]);
        }

        return false;
    }

    /**
     * Tandai seluruh notifikasi user sebagai telah dibaca.
     */
    public function tandaiSemuaDibaca(int $userId): int
    {
        return Notifikasi::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
