@extends('layouts.app')

@section('title', 'Mulai Topik Diskusi Baru')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Forum Diskusi', 'url' => route('siswa.forum.index')],
    ['label' => 'Buat Topik Baru', 'url' => '']
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Mulai Diskusi atau Tanya Guru">
            <form action="{{ route('siswa.forum.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label fw-semibold">Pilih Mata Pelajaran <span class="text-danger">*</span></label>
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
                    <label for="judul" class="form-label fw-semibold">Judul Pertanyaan / Bahasan <span class="text-danger">*</span></label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Pertanyaan mengenai cara memfaktorkan persamaan kuadrat" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="isi" class="form-label fw-semibold">Detail Pertanyaan / Topik <span class="text-danger">*</span></label>
                    <textarea name="isi" id="isi" rows="6" class="form-control @error('isi') is-invalid @enderror" placeholder="Jelaskan pertanyaan atau topik diskusi Anda secara jelas dan sopan..." required>{{ old('isi') }}</textarea>
                    @error('isi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('siswa.forum.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send-check me-1"></i> Terbitkan Diskusi
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
