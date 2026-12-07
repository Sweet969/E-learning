@php
    $tabJadwalMapel = [
        ['label' => 'Mata Pelajaran', 'icon' => 'bi-book', 'route' => 'admin.mapel.index', 'active' => request()->routeIs('admin.mapel.*')],
        ['label' => 'Penugasan Guru', 'icon' => 'bi-person-video3', 'route' => 'admin.pengajaran.index', 'active' => request()->routeIs('admin.pengajaran.*')],
        ['label' => 'Jadwal Pertemuan', 'icon' => 'bi-calendar-event', 'route' => 'admin.jadwal.index', 'active' => request()->routeIs('admin.jadwal.index', 'admin.jadwal.create', 'admin.jadwal.edit')],
        ['label' => 'Pola Jadwal', 'icon' => 'bi-arrow-repeat', 'route' => 'admin.jadwal.pola.index', 'active' => request()->routeIs('admin.jadwal.pola.*')],
    ];
@endphp

<ul class="nav nav-tabs mb-3">
    @foreach ($tabJadwalMapel as $tab)
        <li class="nav-item">
            <a href="{{ Route::has($tab['route']) ? route($tab['route']) : '#' }}" class="nav-link {{ $tab['active'] ? 'active' : '' }}">
                <i class="bi {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }}
            </a>
        </li>
    @endforeach
</ul>
