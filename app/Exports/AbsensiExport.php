<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AbsensiExport implements FromView, ShouldAutoSize
{
    public function __construct(
        protected array $data,
        protected $tahunAjaran,
        protected $kelas = null,
        protected $mapel = null
    ) {}

    public function view(): View
    {
        return view('admin.laporan.absensi-excel', [
            'rekap'       => $this->data['rekap'],
            'total'       => $this->data['total_pertemuan'],
            'tahunAjaran' => $this->tahunAjaran,
            'kelas'       => $this->kelas,
            'mapel'       => $this->mapel,
        ]);
    }
}
