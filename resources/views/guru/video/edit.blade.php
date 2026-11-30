@extends('layouts.app')

@section('title', 'Edit Video Pembelajaran')

@section('page-header')
<x-page-header
    title="Edit Video Pembelajaran"
    subtitle="Perbarui informasi atau sumber video {{ $video->judul }}."
    :breadcrumbs="[
        ['label' => 'Video Pembelajaran', 'url' => route('guru.video.index')],
        ['label' => 'Edit Video', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.video.update', $video) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <x-form-section title="Data Video Pembelajaran" icon="bi-pencil-square">
                @include('guru.video._form', ['video' => $video])

                <x-slot:footer>
                    <a href="{{ !empty($dariMapelId) ? route('guru.mapel.show', $dariMapelId) : route('guru.video.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
