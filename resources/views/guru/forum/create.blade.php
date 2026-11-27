@extends('layouts.app')

@section('title', 'Buat Topik Diskusi Baru')

@section('page-header')
<x-page-header
    title="Buat Topik Diskusi Baru"
    subtitle="Mulai bahasan atau forum tanya jawab bersama siswa di kelas."
    :breadcrumbs="[
        ['label' => 'Forum Diskusi', 'url' => route('guru.forum.index')],
        ['label' => 'Buat Topik Baru', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.forum.store') }}" method="POST">
            @csrf
            <x-form-section title="Topik Diskusi Baru" icon="bi-chat-square-plus">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $selectedPengajaranId) == $p->id ? 'selected' : '' }}>
                                Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('pengajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="judul" class="form-label required">Judul Topik Diskusi</label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Diskusi Pemecahan Soal Latihan Bab 2" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="isi" class="form-label required">Isi Pertanyaan / Topik Pembahasan</label>
                    <textarea name="isi" id="isi" rows="6" class="form-control @error('isi') is-invalid @enderror" placeholder="Tuliskan bahasan atau pengantar diskusi secara detail..." required>{{ old('isi') }}</textarea>
                    @error('isi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('guru.forum.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-send-check me-1"></i> Terbitkan Topik Diskusi
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
