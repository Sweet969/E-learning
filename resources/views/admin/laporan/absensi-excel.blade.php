<table>
    <thead>
        <tr>
            <th colspan="10" style="font-size: 14px; font-weight: bold; text-align: center;">E-LEARNING M. HYASIN</th>
        </tr>
        <tr>
            <th colspan="10" style="font-size: 12px; font-weight: bold; text-align: center;">LAPORAN REKAPITULASI PRESENSI SISWA</th>
        </tr>
        <tr>
            <th colspan="10" style="text-align: center;">Tahun Ajaran: {{ $tahunAjaran->nama }} (Semester {{ ucfirst($tahunAjaran->semester) }})</th>
        </tr>
        <tr>
            <th colspan="10">Kelas: {{ $kelas ? "{$kelas->jenjang} {$kelas->tingkat} - {$kelas->nama}" : 'Semua Kelas' }} | Mapel: {{ $mapel ? $mapel->nama : 'Semua Mapel' }} | Total Pertemuan: {{ $total }}</th>
        </tr>
        <tr></tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">NIS</th>
            <th style="font-weight: bold; border: 1px solid #000000;">Nama Lengkap Siswa</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">Rombel Kelas</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">Hadir</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">Izin</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">Sakit</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">Alpa</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">Total Terdata</th>
            <th style="font-weight: bold; border: 1px solid #000000; text-align: center;">% Kehadiran</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rekap as $index => $row)
            <tr>
                <td style="border: 1px solid #000000; text-align: center;">{{ $index + 1 }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['siswa']->nip_nis }}</td>
                <td style="border: 1px solid #000000;">{{ $row['siswa']->name }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['kelas'] }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['hadir'] }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['izin'] }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['sakit'] }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['alpa'] }}</td>
                <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $row['total'] }}</td>
                <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $row['persentase'] }}%</td>
            </tr>
        @endforeach
    </tbody>
</table>
