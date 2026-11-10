<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Absensi — E-Learning M. HYASIN</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #333333;
            margin: 0;
            padding: 10px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        .header h2 {
            margin: 0 0 4px 0;
            color: #1e3a8a;
            text-transform: uppercase;
            font-size: 16px;
        }
        .header h3 {
            margin: 0 0 4px 0;
            font-size: 13px;
            color: #444444;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 11px;
        }
        .meta-table td {
            padding: 2px 4px;
        }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .report-table th, .report-table td {
            border: 1px solid #cccccc;
            padding: 6px 8px;
        }
        .report-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .footer-sign {
            width: 100%;
            margin-top: 30px;
        }
        .footer-sign td {
            text-align: center;
            padding: 0 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>E-Learning M. HYASIN</h2>
        <h3>Laporan Rekapitulasi Presensi Siswa</h3>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Tahun Ajaran</strong></td>
            <td style="width: 35%;">: {{ $tahunAjaran->nama }} (Semester {{ ucfirst($tahunAjaran->semester) }})</td>
            <td style="width: 15%;"><strong>Dicetak Pada</strong></td>
            <td style="width: 35%;">: {{ $tanggalCetak }}</td>
        </tr>
        <tr>
            <td><strong>Rombel Kelas</strong></td>
            <td>: {{ $kelas ? "{$kelas->jenjang} {$kelas->tingkat} - {$kelas->nama}" : 'Semua Kelas' }}</td>
            <td><strong>Total Pertemuan</strong></td>
            <td>: {{ $total }} Pertemuan</td>
        </tr>
        <tr>
            <td><strong>Mata Pelajaran</strong></td>
            <td>: {{ $mapel ? $mapel->nama : 'Semua Mata Pelajaran' }}</td>
            <td></td>
            <td></td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 80px;">NIS</th>
                <th>Nama Lengkap Siswa</th>
                <th style="width: 110px;">Kelas</th>
                <th style="width: 50px;">Hadir</th>
                <th style="width: 50px;">Izin</th>
                <th style="width: 50px;">Sakit</th>
                <th style="width: 50px;">Alpa</th>
                <th style="width: 50px;">Total</th>
                <th style="width: 60px;">% Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $row['siswa']->nip_nis }}</td>
                    <td>{{ $row['siswa']->name }}</td>
                    <td class="text-center">{{ $row['kelas'] }}</td>
                    <td class="text-center">{{ $row['hadir'] }}</td>
                    <td class="text-center">{{ $row['izin'] }}</td>
                    <td class="text-center">{{ $row['sakit'] }}</td>
                    <td class="text-center">{{ $row['alpa'] }}</td>
                    <td class="text-center fw-bold">{{ $row['total'] }}</td>
                    <td class="text-center fw-bold">{{ $row['persentase'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 15px;">Tidak ada data presensi yang ditemukan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-sign">
        <tr>
            <td style="width: 50%;">
                Mengetahui,<br>
                Kepala Sekolah
                <br><br><br><br>
                <strong>( ________________________ )</strong>
            </td>
            <td style="width: 50%;">
                Petugas Administrasi / Kesiswaan
                <br><br><br><br>
                <strong>( {{ auth()->user()->name }} )</strong>
            </td>
        </tr>
    </table>
</body>
</html>
