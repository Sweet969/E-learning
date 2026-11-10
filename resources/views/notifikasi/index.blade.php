@extends('layouts.app')

@section('title', 'Pusat Notifikasi')

@section('content')
<x-breadcrumb :items="[['label' => 'Notifikasi', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pusat Notifikasi</h4>
        <p class="text-muted small mb-0">Informasi pengumuman tugas baru, jadwal, kuis daring, evaluasi nilai, dan diskusi kelas.</p>
    </div>
    @if ($totalBelumDibaca > 0)
        <form method="POST" action="{{ route('notifikasi.tandai-semua') }}">
            @csrf
            <button type="submit" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-check2-all"></i> Tandai Semua Dibaca
            </button>
        </form>
    @endif
</div>

<x-card>
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
        <div class="btn-group btn-group-sm">
            <a href="{{ route('notifikasi.index') }}" class="btn {{ !request('filter') ? 'btn-success' : 'btn-outline-secondary' }}">
                Semua
            </a>
            <a href="{{ route('notifikasi.index', ['filter' => 'belum_dibaca']) }}" class="btn {{ request('filter') === 'belum_dibaca' ? 'btn-success' : 'btn-outline-secondary' }}">
                Belum Dibaca
                @if ($totalBelumDibaca > 0)
                    <span class="badge bg-danger ms-1">{{ $totalBelumDibaca }}</span>
                @endif
            </a>
        </div>
    </div>

    @if ($notifikasiList->isEmpty())
        <div class="text-center py-5">
            <i class="bi bi-bell-slash text-muted" style="font-size: 3rem;"></i>
            <h6 class="fw-bold text-dark mt-3 mb-1">Belum Ada Notifikasi</h6>
            <p class="text-muted small mb-0">Anda akan menerima pemberitahuan otomatis saat ada pembaruan aktivitas pembelajaran.</p>
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach ($notifikasiList as $notif)
                @php
                    $iconClass = match($notif->tipe) {
                        'tugas'  => 'bi-journal-check text-primary',
                        'kuis'   => 'bi-question-diamond text-warning',
                        'nilai'  => 'bi-award text-success',
                        'forum'  => 'bi-chat-dots text-info',
                        'jadwal' => 'bi-calendar-event text-secondary',
                        default  => 'bi-bell text-secondary',
                    };
                @endphp
                <div class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start gap-3 border-bottom {{ !$notif->is_read ? 'bg-light' : '' }}">
                    <div class="rounded-circle bg-white shadow-sm p-2 d-flex align-items-center justify-content-center border" style="width: 40px; height: 40px; min-width: 40px;">
                        <i class="bi {{ $iconClass }} fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-dark {{ !$notif->is_read ? 'text-success' : '' }}">
                                {{ $notif->judul }}
                            </span>
                            <small class="text-muted">{{ $notif->created_at->diffForHumans() }}</small>
                        </div>
                        <p class="text-muted small mb-2">{{ $notif->pesan }}</p>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('notifikasi.baca', $notif) }}" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 12px;">
                                Lihat Rincian <i class="bi bi-arrow-right"></i>
                            </a>
                            @if (!$notif->is_read)
                                <span class="badge bg-success" style="font-size: 10px;">Baru</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $notifikasiList->links() }}
        </div>
    @endif
</x-card>
@endsection
