@extends('layouts.app')

@section('title', 'Tambah Video Pembelajaran')

@section('page-header')
<x-page-header
    title="Tambah Video Pembelajaran"
    subtitle="Bagikan video pembelajaran melalui tautan YouTube/Vimeo atau unggah berkas MP4."
    :breadcrumbs="[
        ['label' => 'Video Pembelajaran', 'url' => route('guru.video.index')],
        ['label' => 'Tambah Video', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.video.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <x-form-section title="Detail Video Pembelajaran" icon="bi-play-btn">
                @include('guru.video._form')

                <x-slot:footer>
                    <a href="{{ !empty($dariMapelId) ? route('guru.mapel.show', $dariMapelId) : route('guru.video.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-play-btn me-1"></i> Simpan Video Pembelajaran
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
