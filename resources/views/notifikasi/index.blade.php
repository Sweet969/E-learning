@extends('layouts.app')

@section('title', 'Pusat Notifikasi')

@section('page-header')
<x-page-header
    title="Pusat Notifikasi"
    subtitle="Pembaruan tugas, jadwal pelajaran, kuis daring, nilai, dan forum diskusi."
    :breadcrumbs="[['label' => 'Notifikasi', 'url' => '']]"
>
    @if ($totalBelumDibaca > 0)
        <x-slot:actions>
            <form method="POST" action="{{ route('notifikasi.tandai-semua') }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-check2-all me-1"></i> Tandai Semua Dibaca
                </button>
            </form>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <div class="btn-group btn-group-sm" role="group">
            <a href="{{ route('notifikasi.index') }}" class="btn {{ !request('filter') ? 'btn-primary' : 'btn-outline-secondary' }}">
                Semua
            </a>
            <a href="{{ route('notifikasi.index', ['filter' => 'belum_dibaca']) }}" class="btn {{ request('filter') === 'belum_dibaca' ? 'btn-primary' : 'btn-outline-secondary' }}">
                Belum Dibaca
                @if ($totalBelumDibaca > 0)
                    <span class="badge bg-danger text-white ms-1">{{ $totalBelumDibaca }}</span>
                @endif
            </a>
        </div>
    </div>

    @if ($notifikasiList->isEmpty())
        <x-empty-state
            icon="bi-bell-slash"
            title="Belum Ada Notifikasi"
            subtitle="Anda akan menerima pemberitahuan saat ada pembaruan aktivitas belajar."
        />
    @else
        <div class="list-group list-group-flush">
            @foreach ($notifikasiList as $notif)
                @php
                    $iconClass = match($notif->tipe) {
                        'tugas'  => 'bi-journal-check text-primary',
                        'kuis'   => 'bi-patch-question text-warning',
                        'nilai'  => 'bi-award text-success',
                        'forum'  => 'bi-chat-dots text-info',
                        'jadwal' => 'bi-calendar-event text-secondary',
                        default  => 'bi-bell text-secondary',
                    };
                @endphp
                <div class="list-group-item py-3 d-flex align-items-start gap-3 {{ !$notif->is_read ? 'bg-light' : '' }}">
                    <span class="avatar avatar-sm bg-white border flex-shrink-0">
                        <i class="bi {{ $iconClass }}"></i>
                    </span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="fw-semibold {{ !$notif->is_read ? 'text-primary' : 'text-body' }}">
                                {{ $notif->judul }}
                            </span>
                            <small class="text-secondary text-nowrap">{{ $notif->created_at->locale('id')->diffForHumans() }}</small>
                        </div>
                        <p class="text-secondary small mb-2">{{ $notif->pesan }}</p>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('notifikasi.baca', $notif) }}" class="btn btn-sm btn-outline-primary">
                                Lihat Rincian <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                            @if (!$notif->is_read)
                                <span class="badge bg-primary-lt text-primary">Baru</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($notifikasiList->hasPages())
            <div class="card-footer">
                <x-pagination :paginator="$notifikasiList" />
            </div>
        @endif
    @endif
</div>
@endsection
