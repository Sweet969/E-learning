@php
    $notifService = app(\App\Services\NotifikasiService::class);
    $userId = auth()->id();
    $unreadCount = $userId ? $notifService->hitungBelumDibaca($userId) : 0;
    $recentNotifs = $userId ? $notifService->getBelumDibaca($userId, 5) : collect();
@endphp

<div class="dropdown">
    <button class="btn btn-outline-light position-relative py-1 px-2 border-0 rounded-circle" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Pemberitahuan">
        <i class="bi bi-bell-fill fs-5"></i>
        @if ($unreadCount > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="font-size: 10px;">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                <span class="visually-hidden">notifikasi belum dibaca</span>
            </span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end shadow-lg py-0 border-0" aria-labelledby="notifDropdown" style="width: 320px; max-width: 90vw;">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light rounded-top">
            <div>
                <span class="fw-bold text-dark">Pemberitahuan</span>
                @if ($unreadCount > 0)
                    <span class="badge bg-success ms-1">{{ $unreadCount }} baru</span>
                @endif
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifikasi.tandai-semua') }}">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" style="font-size: 11px;">
                        Tandai dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="list-group list-group-flush" style="max-height: 300px; overflow-y: auto;">
            @forelse ($recentNotifs as $notif)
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
                <a href="{{ route('notifikasi.baca', $notif) }}" class="list-group-item list-group-item-action p-3 d-flex align-items-start gap-2 border-bottom">
                    <i class="bi {{ $iconClass }} fs-5 mt-1"></i>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="d-flex justify-content-between align-items-baseline mb-1">
                            <strong class="text-truncate d-block small text-dark" style="max-width: 170px;">{{ $notif->judul }}</strong>
                            <small class="text-muted" style="font-size: 10px;">{{ $notif->created_at->diffForHumans(null, true) }}</small>
                        </div>
                        <div class="text-muted small text-truncate" style="font-size: 11px;">{{ $notif->pesan }}</div>
                    </div>
                </a>
            @empty
                <div class="text-center py-4 px-3 text-muted">
                    <i class="bi bi-bell-slash fs-3 d-block mb-1 text-secondary opacity-50"></i>
                    <span class="small">Tidak ada notifikasi baru</span>
                </div>
            @endforelse
        </div>

        <div class="p-2 border-top text-center bg-light rounded-bottom">
            <a href="{{ route('notifikasi.index') }}" class="small fw-semibold text-success text-decoration-none">
                Lihat Semua Notifikasi <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</div>
