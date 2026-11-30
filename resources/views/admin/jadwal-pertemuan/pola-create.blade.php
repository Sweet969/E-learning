@extends('layouts.app')

@section('title', 'Tambah Pola Jadwal Mingguan')

@section('page-header')
<x-page-header
    title="Tambah Pola Jadwal Mingguan"
    subtitle="Konfigurasikan pola jam belajar mingguan untuk pembuatan jadwal otomatis."
    :breadcrumbs="[
        ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
        ['label' => 'Pola Mingguan', 'url' => route('admin.jadwal.pola.index')],
        ['label' => 'Tambah', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.jadwal.pola.store') }}">
            @csrf
            <x-form-section title="Konfigurasi Pola Jadwal" icon="bi-arrow-repeat">
                @include('admin.jadwal-pertemuan._pola-form')

                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input type="hidden" name="auto_generate" value="0">
                        <input class="form-check-input" type="checkbox" name="auto_generate" id="auto_generate" value="1" {{ old('auto_generate', '1') == '1' ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium" for="auto_generate">
                            Langsung generate jadwal pertemuan otomatis untuk satu semester ini
                        </label>
                    </div>
                    <div class="form-hint">
                        Sistem otomatis menghitung seluruh tanggal yang jatuh pada hari tersebut dalam rentang periode.
                    </div>
                </div>

                <div id="groupLangsungKonfirmasi">
                    <div class="form-check form-switch">
                        <input type="hidden" name="langsung_konfirmasi" value="0">
                        <input class="form-check-input" type="checkbox" name="langsung_konfirmasi" id="langsung_konfirmasi" value="1" {{ old('langsung_konfirmasi', '1') == '1' ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium" for="langsung_konfirmasi">
                            Langsung konfirmasi pertemuan hasil generate (langsung tampil untuk guru dan siswa)
                        </label>
                    </div>
                    <div class="form-hint">
                        Matikan opsi ini jika pertemuan hasil generate ingin ditinjau sebagai Draft terlebih dahulu.
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.jadwal.pola.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Pola
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const autoGen = document.getElementById('auto_generate');
    const groupKonf = document.getElementById('groupLangsungKonfirmasi');
    const konfInput = document.getElementById('langsung_konfirmasi');

    function syncKonfirmasiState() {
        const active = autoGen.checked;
        groupKonf.classList.toggle('opacity-50', !active);
        konfInput.disabled = !active;
    }

    syncKonfirmasiState();
    autoGen.addEventListener('change', syncKonfirmasiState);
});
</script>
@endpush
