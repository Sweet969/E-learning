<table>
    <thead>
        <tr>
            <th colspan="3" style="font-weight: bold; font-size: 14px;">LAPORAN REKAPITULASI NILAI SISWA</th>
        </tr>
        <tr>
            <th>Tahun Ajaran</th>
            <th colspan="2">{{ $tahunAjaran->nama }} (Semester {{ ucfirst($tahunAjaran->semester) }})</th>
        </tr>
        <tr>
            <th>Rombel Kelas</th>
            <th colspan="2">{{ $kelas->nama_lengkap }}</th>
        </tr>
        <tr>
            <th>Wali Kelas</th>
            <th colspan="2">{{ $kelas->waliKelas ? $kelas->waliKelas->name : '-' }}</th>
        </tr>
        @if (isset($selectedSiswa) && $selectedSiswa)
        <tr>
            <th>Filter Siswa</th>
            <th colspan="2">{{ $selectedSiswa->nip_nis }} - {{ $selectedSiswa->name }} (Laporan Individual)</th>
        </tr>
        @endif
        <tr></tr>
        <tr>
            <th rowspan="2" style="font-weight: bold; text-align: center;">No</th>
            <th rowspan="2" style="font-weight: bold; text-align: center;">NIS</th>
            <th rowspan="2" style="font-weight: bold;">Nama Siswa</th>
            @foreach ($rekapData['pengajaranList'] as $p)
                <th colspan="6" style="font-weight: bold; text-align: center;">{{ $p->mataPelajaran->nama }} (Guru: {{ $p->guru?->name ?? '-' }})</th>
            @endforeach
        </tr>
        <tr>
            @foreach ($rekapData['pengajaranList'] as $p)
                <th style="font-weight: bold; text-align: center;">Tugas ({{ $rekapData['weights']['tugas'] ?? 20 }}%)</th>
                <th style="font-weight: bold; text-align: center;">Kuis ({{ $rekapData['weights']['kuis'] ?? 20 }}%)</th>
                <th style="font-weight: bold; text-align: center;">Harian ({{ $rekapData['weights']['harian'] ?? 20 }}%)</th>
                <th style="font-weight: bold; text-align: center;">UTS ({{ $rekapData['weights']['uts'] ?? 20 }}%)</th>
                <th style="font-weight: bold; text-align: center;">UAS ({{ $rekapData['weights']['uas'] ?? 20 }}%)</th>
                <th style="font-weight: bold; text-align: center;">Akhir</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($rekapData['rekap'] as $r)
            <tr>
                <td style="text-align: center;">{{ $loop->iteration }}</td>
                <td style="text-align: center;">'{{ $r['siswa']->nip_nis }}</td>
                <td>{{ $r['siswa']->name }}</td>
                @foreach ($rekapData['pengajaranList'] as $p)
                    @php
                        $score = $r['mapel_scores'][$p->id] ?? null;
                    @endphp
                    <td style="text-align: center;">{{ $score['avg_tugas'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $score['avg_kuis'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $score['harian'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $score['uts'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $score['uas'] ?? '-' }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $score['akhir'] ?? '-' }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="{{ 3 + count($rekapData['pengajaranList']) * 6 }}" style="text-align: center;">
                    Tidak ada data nilai yang ditemukan.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
