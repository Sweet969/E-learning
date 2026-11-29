@extends('layouts.app')

@section('title', 'Edit Pola Jadwal Mingguan')

@section('page-header')
<x-page-header
    title="Edit Pola Jadwal Mingguan"
    subtitle="Perbarui hari, jam, atau rentang periode pola jadwal."
    :breadcrumbs="[
        ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
        ['label' => 'Pola Mingguan', 'url' => route('admin.jadwal.pola.index')],
        ['label' => 'Edit', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.jadwal.pola.update', $pola) }}">
            @csrf
            @method('PUT')
            <x-form-section title="Edit Pola Jadwal" icon="bi-pencil-square">
                @include('admin.jadwal-pertemuan._pola-form', ['pola' => $pola])

                <div class="alert alert-info mb-0 py-2 small">
                    <i class="bi bi-info-circle me-1"></i>
                    Setelah menyimpan perubahan pola, klik tombol <strong>Sinkronkan</strong> pada halaman Pola Jadwal untuk menyesuaikan pertemuan mendatang yang masih kosong.
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.jadwal.pola.index', ['tahun_ajaran_id' => $pola->pengajaran?->tahun_ajaran_id]) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Pola
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
