@extends('layouts.app')

@section('title', 'Mulai Topik Diskusi Baru')

@section('page-header')
<x-page-header
    title="Mulai Diskusi atau Tanya Guru"
    subtitle="Ajukan pertanyaan atau mulai diskusi terkait materi kelas Anda."
    :breadcrumbs="[
        ['label' => 'Forum Diskusi', 'url' => route('siswa.forum.index')],
        ['label' => 'Buat Topik Baru', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('siswa.forum.store') }}" method="POST">
            @csrf
            <x-form-section title="Topik Diskusi Baru" icon="bi-chat-square-plus">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Pilih Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $selectedPengajaranId) == $p->id ? 'selected' : '' }}>
                                {{ $p->mataPelajaran->nama }} (Guru: {{ $p->guru->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('pengajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="judul" class="form-label required">Judul Pertanyaan / Bahasan</label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Pertanyaan mengenai cara memfaktorkan persamaan kuadrat" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="isi" class="form-label required">Detail Pertanyaan / Topik</label>
                    <textarea name="isi" id="isi" rows="6" class="form-control @error('isi') is-invalid @enderror" placeholder="Jelaskan pertanyaan atau topik diskusi Anda secara jelas..." required>{{ old('isi') }}</textarea>
                    @error('isi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('siswa.forum.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-send-check me-1"></i> Terbitkan Diskusi
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
