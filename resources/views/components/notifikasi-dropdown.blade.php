@php
    $notifService = app(\App\Services\NotifikasiService::class);
    $userId = auth()->id();
    $unreadCount = $userId ? $notifService->hitungBelumDibaca($userId) : 0;
    $recentNotifs = $userId ? $notifService->getBelumDibaca($userId, 5) : collect();
@endphp

<div class="nav-item dropdown d-flex me-2">
    <a href="#" class="nav-link mhy-notif-trigger position-relative" id="notifDropdown" data-bs-toggle="dropdown" tabindex="-1" aria-label="Tampilkan pemberitahuan">
        <i class="bi bi-bell fs-5"></i>
        @if ($unreadCount > 0)
            <span class="badge bg-danger text-white rounded-pill mhy-notif-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </a>
    <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-end dropdown-menu-card" data-bs-theme="light" aria-labelledby="notifDropdown" style="width: 340px; max-width: 90vw;">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2 px-3">
                <h3 class="card-title mb-0 fs-4">Pemberitahuan</h3>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifikasi.tandai-semua') }}">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm p-0 text-secondary text-decoration-none">
                            Tandai dibaca ({{ $unreadCount }})
                        </button>
                    </form>
                @endif
            </div>
            <div class="list-group list-group-flush list-group-hoverable" style="max-height: 300px; overflow-y: auto;">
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
                    <a href="{{ route('notifikasi.baca', $notif) }}" class="list-group-item list-group-item-action">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <i class="bi {{ $iconClass }} fs-4"></i>
                            </div>
                            <div class="col text-truncate">
                                <div class="text-body d-block fw-semibold text-truncate">{{ $notif->judul }}</div>
                                <div class="d-block text-secondary text-truncate mt-n1 small">
                                    {{ $notif->pesan }}
                                </div>
                            </div>
                            <div class="col-auto text-secondary small">
                                {{ $notif->created_at->diffForHumans(null, true) }}
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="list-group-item text-center py-4 text-secondary">
                        <i class="bi bi-bell-slash fs-3 d-block mb-1 opacity-50"></i>
                        <span class="small">Tidak ada pemberitahuan baru</span>
                    </div>
                @endforelse
            </div>
            <div class="card-footer text-center py-2">
                <a href="{{ route('notifikasi.index') }}" class="small fw-semibold text-decoration-none">
                    Lihat Semua Pemberitahuan <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>
