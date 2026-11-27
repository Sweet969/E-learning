@props([
    'status' => '',
    'type' => null,
    'label' => null,
    'icon' => null,
])

@php
    $normalized = strtolower((string) $status);
    $map = [
        'aktif'        => ['class' => 'bg-success-lt text-success', 'label' => 'Aktif'],
        'active'       => ['class' => 'bg-success-lt text-success', 'label' => 'Aktif'],
        'nonaktif'     => ['class' => 'bg-secondary-lt text-secondary', 'label' => 'Nonaktif'],
        'arsip'        => ['class' => 'bg-secondary-lt text-secondary', 'label' => 'Arsip'],
        'dikonfirmasi' => ['class' => 'bg-success-lt text-success', 'label' => 'Dikonfirmasi'],
        'draft'        => ['class' => 'bg-warning-lt text-warning', 'label' => 'Draft'],
        'selesai'      => ['class' => 'bg-success text-white', 'label' => 'Selesai'],
        'berlangsung'  => ['class' => 'bg-warning text-dark', 'label' => 'Berlangsung'],
        'terjadwal'    => ['class' => 'bg-secondary text-white', 'label' => 'Akan Datang'],
        'akan_datang'  => ['class' => 'bg-secondary text-white', 'label' => 'Akan Datang'],
        'akan datang'  => ['class' => 'bg-secondary text-white', 'label' => 'Akan Datang'],
        'belum_mulai'  => ['class' => 'bg-secondary text-white', 'label' => 'Akan Datang'],
        'published'    => ['class' => 'bg-success-lt text-success', 'label' => 'Dipublikasikan'],
        'unpublished'  => ['class' => 'bg-secondary-lt text-secondary', 'label' => 'Belum Dipublikasikan'],
        'dinilai'      => ['class' => 'bg-success-lt text-success', 'label' => 'Sudah Dinilai'],
        'belum_dinilai'=> ['class' => 'bg-warning-lt text-warning', 'label' => 'Menunggu Penilaian'],
        'terkumpul'    => ['class' => 'bg-primary-lt text-primary', 'label' => 'Sudah Dikumpulkan'],
        'belum_kumpul' => ['class' => 'bg-secondary-lt text-secondary', 'label' => 'Belum Dikumpulkan'],
        'terlambat'    => ['class' => 'bg-danger text-white', 'label' => 'Terlambat'],
    ];

    $cfg = $map[$normalized] ?? [
        'class' => $type ? "bg-{$type}-lt text-{$type}" : 'bg-secondary text-white',
        'label' => $label ?? ($normalized !== '' ? ucfirst(str_replace('_', ' ', (string) $status)) : 'Terjadwal'),
    ];

    $badgeClass = $type ? "bg-{$type}-lt text-{$type}" : $cfg['class'];
    $text = $label ?? ($slot->isNotEmpty() ? $slot : $cfg['label']);
@endphp

<span {{ $attributes->merge(['class' => "badge {$badgeClass}"]) }}>
    @if ($icon)
        <i class="bi {{ $icon }} me-1"></i>
    @endif
    {{ $text }}
</span>
