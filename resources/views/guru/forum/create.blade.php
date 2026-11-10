@extends('layouts.app')

@section('title', 'Buat Topik Diskusi Baru')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Forum Diskusi', 'url' => route('guru.forum.index')],
    ['label' => 'Buat Topik Baru', 'url' => '']
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Mulai Topik Diskusi Baru">
            <form action="{{ route('guru.forum.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label fw-semibold">Rombel Kelas & Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas & Mapel --</option>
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
                    <label for="judul" class="form-label fw-semibold">Judul Topik Diskusi <span class="text-danger">*</span></label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Diskusi Pemecahan Soal Latihan Bab 2" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="isi" class="form-label fw-semibold">Isi Pertanyaan / Topik Pembahasan <span class="text-danger">*</span></label>
                    <textarea name="isi" id="isi" rows="6" class="form-control @error('isi') is-invalid @enderror" placeholder="Tuliskan bahasan atau pengantar diskusi secara detail..." required>{{ old('isi') }}</textarea>
                    @error('isi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('guru.forum.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send-check me-1"></i> Terbitkan Topik Diskusi
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
