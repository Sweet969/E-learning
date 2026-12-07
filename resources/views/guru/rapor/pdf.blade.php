<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor — {{ $siswa->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 10px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #2A7C13;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .header h2 { margin: 0; color: #2A7C13; font-size: 16px; text-transform: uppercase; }
        .header h3 { margin: 3px 0; font-size: 13px; color: #334155; }
        .meta-table { width: 100%; margin-bottom: 12px; }
        .meta-table td { padding: 2px 4px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 14px; }
        .data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 5px 4px; text-align: center; }
        .data-table th { background-color: #f1f5f9; font-weight: bold; }
        .text-left { text-align: left !important; padding-left: 6px !important; }
        .section-title { font-size: 12px; font-weight: bold; color: #2A7C13; margin: 10px 0 6px; }
        .note-box { border: 1px solid #cbd5e1; padding: 8px; min-height: 60px; font-size: 10px; }
        .footer { margin-top: 24px; width: 100%; }
        .footer td { text-align: center; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>E-LEARNING MH YASIN</h2>
        <h3>LAPORAN HASIL BELAJAR (E-RAPOR)</h3>
        <div style="font-size: 9px; color: #64748b;">Dicetak pada: {{ $tanggalCetak }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 18%;"><strong>Nama Siswa</strong></td>
            <td style="width: 32%;">: {{ $siswa->name }}</td>
            <td style="width: 18%;"><strong>Tahun Ajaran</strong></td>
            <td style="width: 32%;">: {{ $tahunAjaran->nama }} ({{ ucfirst($tahunAjaran->semester) }})</td>
        </tr>
        <tr>
            <td><strong>NIS</strong></td>
            <td>: {{ $siswa->nip_nis }}</td>
            <td><strong>Rombel Kelas</strong></td>
            <td>: {{ $kelas->nama_lengkap }}</td>
        </tr>
    </table>

    <div class="section-title">A. Capaian Nilai</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;">No</th>
                <th class="text-left">Mata Pelajaran</th>
                <th>Tugas<br>{{ $rapor['weights']['tugas'] ?? 20 }}%</th>
                <th>Kuis<br>{{ $rapor['weights']['kuis'] ?? 20 }}%</th>
                <th>Harian<br>{{ $rapor['weights']['harian'] ?? 20 }}%</th>
                <th>UTS<br>{{ $rapor['weights']['uts'] ?? 20 }}%</th>
                <th>UAS<br>{{ $rapor['weights']['uas'] ?? 20 }}%</th>
                <th>Nilai Akhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rapor['pengajaranList'] as $p)
                @php $score = $rapor['mapelScores'][$p->id] ?? null; @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-left">{{ $p->mataPelajaran->nama }}</td>
                    <td>{{ $score['avg_tugas'] ?? '-' }}<br><small>{{ $score['breakdown']['tugas']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                    <td>{{ $score['avg_kuis'] ?? '-' }}<br><small>{{ $score['breakdown']['kuis']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                    <td>{{ $score['harian'] ?? '-' }}<br><small>{{ $score['breakdown']['harian']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                    <td>{{ $score['uts'] ?? '-' }}<br><small>{{ $score['breakdown']['uts']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                    <td>{{ $score['uas'] ?? '-' }}<br><small>{{ $score['breakdown']['uas']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                    <td style="font-weight: bold;">{{ $score['akhir'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="padding: 12px; color: #64748b;">Belum ada data nilai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">B. Ketidakhadiran</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Total Pertemuan</th>
                <th>Hadir</th>
                <th>Izin</th>
                <th>Sakit</th>
                <th>Alpa</th>
                <th>Persentase Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $rapor['totalPertemuan'] }}</td>
                <td>{{ $rapor['absensi']['hadir'] }}</td>
                <td>{{ $rapor['absensi']['izin'] }}</td>
                <td>{{ $rapor['absensi']['sakit'] }}</td>
                <td>{{ $rapor['absensi']['alpa'] }}</td>
                <td>{{ $rapor['absensi']['persentase'] }}%</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">C. Keterangan Wali Kelas</div>
    <div class="note-box">{{ $catatan?->catatan ?: 'Tidak ada keterangan.' }}</div>

    <table class="footer">
        <tr>
            <td style="width: 50%;">
                Mengetahui,<br>
                Orang Tua / Wali Siswa
                <br><br><br><br>
                <strong>( _________________________ )</strong>
            </td>
            <td style="width: 50%;">
                Wali Kelas {{ $kelas->nama_lengkap }}
                <br><br><br><br>
                <strong>( {{ $kelas->waliKelas?->name ?? '_________________________' }} )</strong>
            </td>
        </tr>
    </table>
</body>
</html>
