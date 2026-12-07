<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\KuisRequest;
use App\Http\Requests\Guru\NilaiKuisIsianRequest;
use App\Http\Requests\Guru\SoalKuisRequest;
use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Models\PilihanJawaban;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Services\KuisService;
use App\Services\NilaiService;
use App\Services\PenilaianPolicyService;
use App\Support\GuruMapelContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class KuisController extends Controller
{
    public function index(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $kuisList = Kuis::whereHas('pengajaran', function ($q) use ($guruId, $selectedPengajaranId) {
            $q->where('guru_id', $guruId);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
        ->withCount(['soal', 'hasilKuis'])
        ->orderBy('waktu_mulai', 'desc')
        ->paginate(10)
        ->withQueryString();

        return view('guru.kuis.index', compact('kuisList', 'pengajaranList', 'selectedPengajaranId'));
    }

    public function create(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $context = GuruMapelContext::buildFormContext($request, $guruId, $pengajaranList, true);

        $penilaianPolicy = app(PenilaianPolicyService::class);
        $maksPercobaan = $penilaianPolicy->maximumAttempts();
        $defaultPercobaan = $penilaianPolicy->defaultAttempts();
        $kkm = $penilaianPolicy->kkm();
        $allowRetakeBelowKkm = $penilaianPolicy->allowRetakeBelowKkm();

        return view('guru.kuis.create', array_merge(compact('pengajaranList', 'maksPercobaan', 'defaultPercobaan', 'kkm', 'allowRetakeBelowKkm'), $context));
    }

    public function store(KuisRequest $request)
    {
        $dariMapelId = GuruMapelContext::resolveReturnMapelId($request);

        $jenis = $request->input('jenis', Kuis::JENIS_KUIS);
        $isUjian = in_array($jenis, [Kuis::JENIS_UTS, Kuis::JENIS_UAS], true);

        $data = [
            'pengajaran_id'       => $request->pengajaran_id,
            'jadwal_pertemuan_id' => $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null,
            'judul'               => $request->judul,
            'deskripsi'           => $request->deskripsi,
            'durasi_menit'        => $request->durasi_menit,
            'max_percobaan'       => $request->max_percobaan,
            'waktu_mulai'         => $request->waktu_mulai,
            'waktu_selesai'       => $request->waktu_selesai,
        ];

        if (Schema::hasColumn('kuis', 'jenis')) {
            $pakaiToken = $request->boolean('pakai_token', $isUjian);
            $rawToken = strtoupper(trim((string) $request->input('token_akses', '')));
            $tokenAkses = ($isUjian && $pakaiToken)
                ? ($rawToken !== '' ? $rawToken : Kuis::generateRandomToken())
                : null;

            $data['jenis'] = $jenis;
            $data['is_published'] = !$isUjian;
            $data['token_akses'] = $tokenAkses;
            $data['acak_soal'] = $request->boolean('acak_soal', false);
            $data['acak_opsi'] = $request->boolean('acak_opsi', false);
        }

        $kuis = Kuis::create($data);

        $soalParams = $dariMapelId ? ['kuis' => $kuis, 'dari_mapel' => $dariMapelId] : $kuis;

        return redirect()->route('guru.kuis.soal', $soalParams)
            ->with('success', ($isUjian ? $kuis->jenis_label : 'Kuis') . ' berhasil dibuat. Silakan tambahkan butir soal.');
    }

    public function edit(Request $request, Kuis $kuis)
    {
        if ($kuis->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk kuis ini.');
        }

        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $context = GuruMapelContext::buildFormContext($request, $guruId, $pengajaranList, false);
        $hasStartedAttempts = $kuis->isUjianResmi() && $kuis->hasStartedAttempts();
        $maksPercobaan = app(PenilaianPolicyService::class)->maximumAttempts();
        $penilaianPolicy = app(PenilaianPolicyService::class);
        $kkm = $penilaianPolicy->kkm();
        $allowRetakeBelowKkm = $penilaianPolicy->allowRetakeBelowKkm();

        return view('guru.kuis.edit', array_merge(compact('kuis', 'pengajaranList', 'hasStartedAttempts', 'maksPercobaan', 'kkm', 'allowRetakeBelowKkm'), $context));
    }

    public function update(KuisRequest $request, Kuis $kuis)
    {
        if ($kuis->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk kuis ini.');
        }

        GuruMapelContext::resolveReturnMapelId($request);

        $isLockedUjian = $kuis->isUjianResmi() && $kuis->hasStartedAttempts();

        if ($isLockedUjian) {
            $kuis->update([
                'pengajaran_id'       => $kuis->pengajaran_id,
                'jadwal_pertemuan_id' => $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null,
                'judul'               => $request->judul,
                'deskripsi'           => $request->deskripsi,
                'waktu_selesai'       => $request->waktu_selesai,
            ]);
        } else {
            $jenis = $request->input('jenis', $kuis->jenis ?? Kuis::JENIS_KUIS);
            $isUjian = in_array($jenis, [Kuis::JENIS_UTS, Kuis::JENIS_UAS], true);

            $data = [
                'pengajaran_id'       => $request->pengajaran_id,
                'jadwal_pertemuan_id' => $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null,
                'judul'               => $request->judul,
                'deskripsi'           => $request->deskripsi,
                'durasi_menit'        => $request->durasi_menit,
                'max_percobaan'       => $request->max_percobaan,
                'waktu_mulai'         => $request->waktu_mulai,
                'waktu_selesai'       => $request->waktu_selesai,
            ];

            if (Schema::hasColumn('kuis', 'jenis')) {
                $pakaiToken = $request->boolean('pakai_token', !empty($kuis->token_akses));
                $rawToken = strtoupper(trim((string) $request->input('token_akses', '')));
                $tokenAkses = ($isUjian && $pakaiToken)
                    ? ($rawToken !== '' ? $rawToken : ($kuis->token_akses ?: Kuis::generateRandomToken()))
                    : null;

                $data['jenis'] = $jenis;
                $data['token_akses'] = $tokenAkses;
                $data['acak_soal'] = $request->boolean('acak_soal', false);
                $data['acak_opsi'] = $request->boolean('acak_opsi', false);
            }

            $kuis->update($data);
        }

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.kuis.index',
            ['pengajaran_id' => $kuis->pengajaran_id],
            'Data kuis berhasil diperbarui.'
        );
    }

    public function destroy(Request $request, Kuis $kuis)
    {
        if ($kuis->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk kuis ini.');
        }

        GuruMapelContext::resolveReturnMapelId($request);

        $pengajaranId = $kuis->pengajaran_id;
        $kuis->delete();

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.kuis.index',
            ['pengajaran_id' => $pengajaranId],
            'Kuis berhasil dihapus.'
        );
    }

    public function soal(Request $request, Kuis $kuis)
    {
        if ($kuis->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk kuis ini.');
        }

        $dariMapelId = GuruMapelContext::resolveReturnMapelId($request);
        $soalList = $kuis->soal()->with('pilihanJawaban')->get();

        return view('guru.kuis.soal', compact('kuis', 'soalList', 'dariMapelId'));
    }

    public function storeSoal(SoalKuisRequest $request, Kuis $kuis)
    {
        if ($kuis->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if ($kuis->isUjianResmi() && $kuis->hasStartedAttempts()) {
            abort(403, 'Soal ujian tidak dapat ditambah setelah ada siswa yang mulai mengerjakan.');
        }

        $nextUrutan = ($kuis->soal()->max('urutan') ?? 0) + 1;

        $soal = SoalKuis::create([
            'kuis_id' => $kuis->id,
            'pertanyaan' => $request->pertanyaan,
            'tipe' => $request->tipe,
            'urutan' => $request->filled('urutan') ? $request->urutan : $nextUrutan,
            'poin' => $request->poin,
        ]);

        if ($request->tipe === 'pilihan_ganda' && is_array($request->pilihan)) {
            $jawabanBenarIndex = (int) $request->jawaban_benar;
            foreach ($request->pilihan as $idx => $teksOpsi) {
                if (!empty(trim($teksOpsi))) {
                    PilihanJawaban::create([
                        'soal_id' => $soal->id,
                        'teks' => trim($teksOpsi),
                        'is_benar' => ($idx === $jawabanBenarIndex),
                    ]);
                }
            }
        }

        $dariMapelId = GuruMapelContext::resolveReturnMapelId($request);
        $soalParams = $dariMapelId ? ['kuis' => $kuis, 'dari_mapel' => $dariMapelId] : $kuis;

        return redirect()->route('guru.kuis.soal', $soalParams)
            ->with('success', 'Butir soal kuis berhasil ditambahkan.');
    }

    public function destroySoal(Request $request, Kuis $kuis, SoalKuis $soal)
    {
        if ($kuis->pengajaran->guru_id !== auth()->id() || $soal->kuis_id !== $kuis->id) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if ($kuis->isUjianResmi() && $kuis->hasStartedAttempts()) {
            abort(403, 'Soal ujian tidak dapat dihapus setelah ada siswa yang mulai mengerjakan.');
        }

        $dariMapelId = GuruMapelContext::resolveReturnMapelId($request);
        $soal->delete();

        $soalParams = $dariMapelId ? ['kuis' => $kuis, 'dari_mapel' => $dariMapelId] : $kuis;

        return redirect()->route('guru.kuis.soal', $soalParams)
            ->with('success', 'Butir soal kuis berhasil dihapus.');
    }

    public function hasil(Kuis $kuis, NilaiService $nilaiService)
    {
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk kuis ini.');
        }

        $hasilList = $kuis->hasilKuis()
            ->with(['siswa', 'jawaban'])
            ->orderBy('mulai_at', 'desc')
            ->paginate(15);

        // Hitung statistik
        $totalPeserta = $kuis->hasilKuis()->distinct('siswa_id')->count('siswa_id');
        $nilaiRataRata = $kuis->hasilKuis()->whereNotNull('nilai')->avg('nilai');
        $nilaiTertinggi = $kuis->hasilKuis()->whereNotNull('nilai')->max('nilai');
        $nilaiTerendah = $kuis->hasilKuis()->whereNotNull('nilai')->min('nilai');
        $canPublish = $nilaiService->canPublishNilaiKuis($kuis);

        $siswaStatusList = collect();
        if ($kuis->isUjianResmi()) {
            $hasilBySiswa = $kuis->hasilKuis()->with('jawaban')->get()->keyBy('siswa_id');
            $siswaStatusList = SiswaKelas::with('siswa')
                ->where('kelas_id', $kuis->pengajaran->kelas_id)
                ->where('tahun_ajaran_id', $kuis->pengajaran->tahun_ajaran_id)
                ->get()
                ->filter(fn($sk) => $sk->siswa !== null)
                ->sortBy(fn($sk) => $sk->siswa->name)
                ->values()
                ->map(fn($sk) => (object) [
                    'siswa' => $sk->siswa,
                    'hasil' => $hasilBySiswa->get($sk->siswa_id),
                ]);
        }

        return view('guru.kuis.hasil', compact(
            'kuis',
            'hasilList',
            'siswaStatusList',
            'totalPeserta',
            'nilaiRataRata',
            'nilaiTertinggi',
            'nilaiTerendah',
            'canPublish'
        ));
    }

    public function resetSesi(Request $request, Kuis $kuis, HasilKuis $hasilKuis)
    {
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mereset sesi ujian ini.');
        }

        if ((int) $hasilKuis->kuis_id !== (int) $kuis->id) {
            abort(403, 'Sesi percobaan tidak berasal dari ujian ini.');
        }

        if (!$kuis->isUjianResmi()) {
            return back()->with('error', 'Reset sesi hanya berlaku untuk ujian resmi (UTS/UAS).');
        }

        if ($hasilKuis->selesai_at !== null) {
            return back()->with('error', 'Sesi tidak dapat direset karena percobaan siswa sudah selesai.');
        }

        if (Schema::hasColumn('hasil_kuis', 'session_token')) {
            $hasilKuis->update(['session_token' => null]);
        }

        Log::info('Reset sesi ujian oleh guru', [
            'guru_id'       => auth()->id(),
            'kuis_id'       => $kuis->id,
            'hasil_kuis_id' => $hasilKuis->id,
            'waktu'         => now()->toIso8601String(),
        ]);

        return back()->with('success', 'Sesi ujian siswa berhasil direset. Siswa dapat melanjutkan dari perangkat atau browser baru.');
    }

    public function publish(Request $request, Kuis $kuis, NilaiService $nilaiService)
    {
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mempublikasikan kuis ini.');
        }

        if (!$nilaiService->canPublishNilaiKuis($kuis)) {
            $finishedCount = $kuis->hasilKuis()->whereNotNull('selesai_at')->count();
            if ($finishedCount === 0) {
                $message = 'Nilai kuis belum dapat dipublikasikan karena belum ada siswa yang menyelesaikan pengerjaan kuis.';
            } else {
                $message = 'Nilai kuis belum dapat dipublikasikan. Pastikan seluruh soal isian pada seluruh pengerjaan siswa telah dinilai dan diverifikasi secara lengkap.';
            }

            return back()->with('error', $message);
        }

        $published = $nilaiService->publishNilaiKuis($kuis);
        if (!$published) {
            return back()->with('error', 'Gagal mempublikasikan nilai kuis. Kuis tidak lagi berada pada kondisi yang memenuhi syarat publikasi.');
        }

        return back()->with('success', 'Nilai kuis berhasil dipublikasikan kepada siswa.');
    }

    public function unpublish(Request $request, Kuis $kuis, NilaiService $nilaiService)
    {
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan publikasi kuis ini.');
        }

        $nilaiService->unpublishNilaiKuis($kuis);

        return back()->with('success', 'Publikasi nilai kuis berhasil dibatalkan.');
    }

    public function terbitkan(Request $request, Kuis $kuis)
    {
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menerbitkan ujian ini.');
        }

        if (!$kuis->canPublishUjian()) {
            return back()->with('error', 'Ujian belum dapat diterbitkan. Pastikan minimal terdapat 1 butir soal, durasi, serta jadwal buka-tutup terisi.');
        }

        $kuis->update(['is_published' => true]);

        return back()->with('success', "{$kuis->jenis_label} \"{$kuis->judul}\" berhasil diterbitkan dan sekarang terlihat oleh siswa.");
    }

    public function tarik(Request $request, Kuis $kuis)
    {
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menarik ujian ini.');
        }

        if ($kuis->hasStartedAttempts()) {
            return back()->with('error', 'Ujian tidak dapat ditarik kembali karena sudah ada siswa yang mulai mengerjakan.');
        }

        $kuis->update(['is_published' => false]);

        return back()->with('success', "{$kuis->jenis_label} \"{$kuis->judul}\" dikembalikan ke status Belum Terbit.");
    }

    public function generateToken(Request $request)
    {
        return response()->json([
            'token' => Kuis::generateRandomToken(),
        ]);
    }

    public function regenerateToken(Request $request, Kuis $kuis)
    {
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah token ujian ini.');
        }

        if ($kuis->hasStartedAttempts()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Token ujian tidak dapat diubah setelah ada siswa yang mulai mengerjakan.',
                ], 403);
            }
            return back()->with('error', 'Token ujian tidak dapat diubah setelah ada siswa yang mulai mengerjakan.');
        }

        $newToken = Kuis::generateRandomToken();
        $kuis->update(['token_akses' => $newToken]);

        if ($request->wantsJson()) {
            return response()->json(['token' => $newToken]);
        }

        return back()->with('success', 'Token akses ujian berhasil dibuat ulang.');
    }

    public function detailHasil(Kuis $kuis, HasilKuis $hasilKuis)
    {
        if ($kuis->pengajaran->guru_id !== auth()->id() || $hasilKuis->kuis_id !== $kuis->id) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $hasilKuis->load(['siswa', 'jawaban.soal.pilihanJawaban', 'jawaban.pilihan']);

        return view('guru.kuis.hasil-detail', compact('kuis', 'hasilKuis'));
    }

    public function nilaiIsian(NilaiKuisIsianRequest $request, Kuis $kuis, JawabanKuis $jawaban, KuisService $kuisService)
    {
        if (!$jawaban->relationLoaded('kuis') && $kuis) {
            $jawaban->setRelation('kuis', $kuis);
        }

        // 1. Otorisasi Guru Pengampu
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if (auth()->check() && auth()->user()->cannot('grade', $jawaban)) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        // 2. Fail-closed kuis_id check: jawaban harus memiliki kuis_id valid
        if ($jawaban->kuis_id === null || !is_numeric($jawaban->kuis_id) || (int) $jawaban->kuis_id <= 0) {
            abort(403, 'Jawaban kuis tidak memiliki kuis_id yang valid.');
        }

        if ((int) $jawaban->kuis_id !== (int) $kuis->id) {
            abort(403, 'Jawaban kuis berasal dari kuis berbeda.');
        }

        // 3. Relasi soal harus tersedia
        $soal = $jawaban->relationLoaded('soal') ? $jawaban->soal : null;
        if (!$soal) {
            try {
                $soal = $jawaban->soal;
            } catch (\Throwable $e) {
                $soal = null;
            }
        }
        if (!$soal) {
            abort(403, 'Relasi soal tidak ditemukan.');
        }

        // 4. Fail-closed soal.kuis_id check: wajib tersedia, valid (> 0), dan sama dengan kuis->id
        if ($soal->kuis_id === null || !is_numeric($soal->kuis_id) || (int) $soal->kuis_id <= 0) {
            abort(403, 'Soal tidak memiliki kuis_id yang valid.');
        }

        if ((int) $soal->kuis_id !== (int) $kuis->id) {
            abort(403, 'Soal berasal dari kuis berbeda.');
        }

        // 5. Essay Type Enforcement: Pastikan soal bertipe isian (bukan pilihan_ganda)
        if ($soal->tipe !== 'isian') {
            abort(403, 'Soal bukan merupakan tipe isian / esai.');
        }

        // 6. Bobot soal aktual harus valid (> 0)
        if ($soal->poin === null || !is_numeric($soal->poin) || (float) $soal->poin <= 0) {
            abort(403, 'Bobot soal tidak valid.');
        }

        $result = $kuisService->nilaiJawabanIsian(
            jawaban: $jawaban,
            poin: $request->poin,
            idempotencyKey: $request->idempotency_key,
            expectedRevisiKe: (int) $request->expected_revisi_ke,
            actor: auth()->user()
        );

        $msg = (is_array($result) && !empty($result['is_replay']))
            ? 'Poin jawaban isian telah berhasil disimpan sebelumnya (replay idempotent).'
            : 'Nilai jawaban isian berhasil disimpan.';

        $correlation = [
            'idempotency_key' => (string) $request->idempotency_key,
            'domain'          => 'kuis_isian',
            'target_id'       => (string) $jawaban->id,
            'status'          => 'completed',
            'is_replay'       => !empty($result['is_replay']),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'success'         => true,
                'message'         => $msg,
                'data'            => $result,
                'correlation'     => $correlation,
                'idempotency_key' => (string) $request->idempotency_key,
                'domain'          => 'kuis_isian',
                'target_id'       => (string) $jawaban->id,
                'status'          => 'completed',
            ]);
        }

        return back()
            ->with('success', $msg)
            ->with('idempotency_success', $correlation);
    }

    public function riwayatNilai(Kuis $kuis, JawabanKuis $jawaban)
    {
        $this->authorize('viewHistory', $jawaban);

        if ((int) $jawaban->kuis_id !== (int) $kuis->id) {
            abort(403, 'Jawaban kuis berasal dari kuis berbeda.');
        }

        $user = auth()->user();
        $query = $jawaban->riwayatPenilaian()->with('actor')->orderBy('revisi_ke', 'asc');

        // Kebijakan 3: Guru lama hanya boleh melihat baris riwayat yang dibuat oleh dirinya sendiri
        $pengajaran = $kuis->pengajaran;
        $isActive = $pengajaran && (int) $pengajaran->guru_id === (int) $user->id;
        if ($user->isGuru() && !$isActive && !$user->isAdmin()) {
            $query->where('actor_id', $user->id);
        }

        $riwayat = $query->get();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'riwayat' => $riwayat,
            ]);
        }

        return view('components.riwayat-penilaian-table', [
            'riwayat' => $riwayat,
            'targetTitle' => 'Kuis: ' . $kuis->judul . ' - ' . ($jawaban->siswa ? $jawaban->siswa->name : ''),
        ]);
    }
}
