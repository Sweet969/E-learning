@extends('layouts.app')

@section('title', 'Kelas & Mapel Saya')

@section('page-header')
<x-page-header
    title="Kelas & Mapel Saya"
    subtitle="{{ $tahunAjaranAktif ? 'Daftar kelas dan mata pelajaran yang Anda ampu pada TA ' . $tahunAjaranAktif->nama . ' (' . ucfirst($tahunAjaranAktif->semester) . ').' : 'Daftar kelas dan mata pelajaran yang Anda ampu.' }}"
    :breadcrumbs="[['label' => 'Kelas & Mapel Saya', 'url' => '']]"
/>
@endsection

@section('content')
<div class="guru-mapel">
    @if (!$tahunAjaranAktif)
        <div class="card">
            <x-empty-state
                icon="bi-calendar-x"
                title="Belum ada tahun pelajaran aktif"
                subtitle="Tahun pelajaran aktif belum ditetapkan oleh Administrator."
            />
        </div>
    @elseif ($mapelCards->isEmpty())
        <div class="card">
            <x-empty-state
                icon="bi-journals"
                title="Belum ada kelas &amp; mata pelajaran"
                subtitle="Anda belum memiliki penugasan mengajar pada tahun pelajaran aktif saat ini."
            />
        </div>
    @else
        <div class="row row-cards">
            @foreach ($mapelCards as $card)
                @php
                    $p = $card['pengajaran'];
                    $color = $card['color'];
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100" style="border-top: 4px solid {{ $color }};">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <span class="badge bg-light text-dark border mb-1">
                                        {{ $p->mataPelajaran?->kode ?? 'MAPEL' }}
                                    </span>
                                    <h3 class="card-title mb-0">{{ $p->mataPelajaran?->nama ?? '-' }}</h3>
                                </div>
                                @if ($card['tugas_perlu_dinilai'] > 0)
                                    <span class="badge bg-warning text-dark flex-shrink-0">
                                        {{ $card['tugas_perlu_dinilai'] }} Perlu Dinilai
                                    </span>
                                @else
                                    <span class="badge bg-success-lt text-success flex-shrink-0">
                                        Penilaian Aman
                                    </span>
                                @endif
                            </div>

                            <div class="text-secondary small mb-3 d-flex flex-wrap gap-3">
                                <span>
                                    <i class="bi bi-mortarboard me-1"></i>
                                    {{ $p->kelas?->nama_lengkap ?? '-' }}
                                </span>
                                <span>
                                    <i class="bi bi-people me-1"></i>
                                    {{ $card['siswa_count'] }} Siswa
                                </span>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-secondary">Progres Pertemuan</span>
                                    <span class="fw-semibold text-body">
                                        {{ $card['selesai_count'] }}/{{ $card['total_pertemuan'] }}
                                    </span>
                                </div>
                                <div class="progress progress-sm">
                                    <div
                                        class="progress-bar"
                                        role="progressbar"
                                        style="width: {{ $card['progress_pct'] }}%; background-color: {{ $color }};"
                                        aria-valuenow="{{ $card['progress_pct'] }}"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                    ></div>
                                </div>
                            </div>

                            <div class="small text-secondary mb-3">
                                @if ($card['berikutnya'])
                                    <i class="bi bi-calendar-event me-1"></i>
                                    Berikutnya:
                                    <span class="text-body fw-medium">
                                        {{ \Carbon\Carbon::parse($card['berikutnya']->tanggal)->locale('id')->translatedFormat('d M') }},
                                        {{ substr($card['berikutnya']->jam_mulai, 0, 5) }} WIB
                                    </span>
                                @elseif ($card['total_pertemuan'] > 0)
                                    <i class="bi bi-check-circle text-success me-1"></i>
                                    Semua pertemuan terjadwal selesai
                                @else
                                    <i class="bi bi-calendar2-minus me-1"></i>
                                    Belum ada pertemuan terjadwal
                                @endif
                            </div>

                            <div class="mt-auto">
                                <a href="{{ route('guru.mapel.show', $p) }}" class="btn btn-primary w-100">
                                    <i class="bi bi-door-open me-1"></i> Masuk Ruang Mapel
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
