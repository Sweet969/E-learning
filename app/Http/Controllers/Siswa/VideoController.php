<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Pengajaran;
use App\Models\VideoPembelajaran;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return view('siswa.video.index', [
                'kelas' => null,
                'pengajaranList' => collect(),
                'videoList' => collect(),
                'selectedPengajaranId' => null,
            ]);
        }

        $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $videoList = VideoPembelajaran::whereHas('pengajaran', function ($q) use ($kelas, $selectedPengajaranId) {
            $q->where('kelas_id', $kelas->id);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
        ->orderBy('urutan')
        ->orderBy('created_at', 'desc')
        ->paginate(12)
        ->withQueryString();

        return view('siswa.video.index', compact('kelas', 'pengajaranList', 'videoList', 'selectedPengajaranId'));
    }
}
