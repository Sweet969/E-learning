<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Admin dashboard.
     */
    public function index(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        $stats = [
            'total_guru'     => User::guru()->count(),
            'total_siswa'    => User::siswa()->count(),
            'total_kelas'    => Kelas::when($tahunAjaranAktif, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))->count(),
            'total_mapel'    => MataPelajaran::when($tahunAjaranAktif, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))->count(),
            'jadwal_hari_ini'=> JadwalPertemuan::whereDate('tanggal', today())->count(),
        ];

        $jadwalHariIni = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran', 'pengajaran.guru'])
            ->whereDate('tanggal', today())
            ->orderBy('jam_mulai')
            ->take(6)
            ->get();

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->take(5)->get();

        return view('admin.dashboard.index', compact('tahunAjaranAktif', 'stats', 'jadwalHariIni', 'tahunAjaranList'));
    }
}
