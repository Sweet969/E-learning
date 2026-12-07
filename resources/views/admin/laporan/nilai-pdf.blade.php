<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Nilai — Kelas {{ $kelas->nama_lengkap }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 10px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #2A7C13;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        .header h2 {
            margin: 0;
            color: #2A7C13;
            font-size: 16px;
            text-transform: uppercase;
        }
        .header h3 {
            margin: 3px 0;
            font-size: 13px;
            color: #334155;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .meta-table td {
            padding: 2px 4px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 3px;
            text-align: center;
        }
        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .text-left {
            text-align: left !important;
            padding-left: 5px !important;
        }
        .footer {
            margin-top: 25px;
            width: 100%;
        }
        .footer td {
            text-align: center;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>E-LEARNING MH YASIN</h2>
        <h3>LAPORAN REKAPITULASI NILAI SISWA</h3>
        <div style="font-size: 9px; color: #64748b;">Dicetak pada: {{ $tanggalCetak }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Tahun Ajaran</strong></td>
            <td style="width: 35%;">: {{ $tahunAjaran->nama }} (Semester {{ ucfirst($tahunAjaran->semester) }})</td>
            <td style="width: 15%;"><strong>Rombel Kelas</strong></td>
            <td style="width: 35%;">: {{ $kelas->nama_lengkap }}</td>
        </tr>
        <tr>
            <td><strong>Wali Kelas</strong></td>
            <td>: {{ $kelas->waliKelas ? $kelas->waliKelas->name : '-' }}</td>
            <td><strong>Jumlah Siswa</strong></td>
            <td>: {{ count($rekapData['rekap'] ?? []) }} Orang</td>
        </tr>
        @if (isset($selectedSiswa) && $selectedSiswa)
        <tr>
            <td><strong>Filter Siswa</strong></td>
            <td colspan="3">: {{ $selectedSiswa->nip_nis }} — {{ $selectedSiswa->name }} (Laporan Individual)</td>
        </tr>
        @endif
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 25px;">No</th>
                <th rowspan="2" style="width: 75px;">NIS</th>
                <th rowspan="2" style="width: 130px;">Nama Siswa</th>
                @foreach ($rekapData['pengajaranList'] as $p)
                    <th colspan="6">
                        <div>{{ $p->mataPelajaran->nama }}</div>
                        <div style="font-weight: normal; font-size: 8px; color: #475569;">
                            Guru: {{ $p->guru?->name ?? '-' }}
                        </div>
                    </th>
                @endforeach
            </tr>
            <tr>
                @foreach ($rekapData['pengajaranList'] as $p)
                    <th style="width: 30px;">Tugas<br>{{ $rekapData['weights']['tugas'] ?? 20 }}%</th>
                    <th style="width: 30px;">Kuis<br>{{ $rekapData['weights']['kuis'] ?? 20 }}%</th>
                    <th style="width: 30px;">Harian<br>{{ $rekapData['weights']['harian'] ?? 20 }}%</th>
                    <th style="width: 30px;">UTS<br>{{ $rekapData['weights']['uts'] ?? 20 }}%</th>
                    <th style="width: 30px;">UAS<br>{{ $rekapData['weights']['uas'] ?? 20 }}%</th>
                    <th style="width: 32px; background-color: #F1F7EC; color: #2A7C13;">Akhir</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapData['rekap'] as $r)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $r['siswa']->nip_nis }}</td>
                    <td class="text-left">{{ $r['siswa']->name }}</td>
                    @foreach ($rekapData['pengajaranList'] as $p)
                        @php
                            $score = $r['mapel_scores'][$p->id] ?? null;
                        @endphp
                        <td>{{ $score['avg_tugas'] ?? '-' }}<br><small>{{ $score['breakdown']['tugas']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td>{{ $score['avg_kuis'] ?? '-' }}<br><small>{{ $score['breakdown']['kuis']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td>{{ $score['harian'] ?? '-' }}<br><small>{{ $score['breakdown']['harian']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td>{{ $score['uts'] ?? '-' }}<br><small>{{ $score['breakdown']['uts']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td>{{ $score['uas'] ?? '-' }}<br><small>{{ $score['breakdown']['uas']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td style="font-weight: bold; background-color: #f0fdf4;">{{ $score['akhir'] ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 3 + count($rekapData['pengajaranList']) * 6 }}" style="padding: 15px; color: #64748b;">
                        Tidak ada data nilai siswa yang ditemukan untuk kriteria filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer">
        <tr>
            <td style="width: 50%;">
                Mengetahui,<br>
                Kepala Sekolah
                <br><br><br><br>
                <strong>( _________________________ )</strong>
            </td>
            <td style="width: 50%;">
                Wali Kelas {{ $kelas->nama_lengkap }}
                <br><br><br><br>
                <strong>( {{ $kelas->waliKelas ? $kelas->waliKelas->name : '_________________________' }} )</strong>
            </td>
        </tr>
    </table>
</body>
</html>
