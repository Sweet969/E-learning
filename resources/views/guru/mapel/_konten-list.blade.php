@php
    $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
    $mapelQuery = ['dari_mapel' => $pengajaran->id];
@endphp

<div class="list-group list-group-flush">
    @foreach ($materiList as $m)
        <div class="list-group-item guru-list-item py-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <span class="badge bg-primary-lt text-primary me-1">Materi</span>
                    <span class="fw-semibold text-body">{{ $m->judul }}</span>
                    @if ($m->is_published)
                        <span class="badge bg-success-lt text-success ms-1">Terbit</span>
                    @else
                        <span class="badge bg-secondary-lt text-secondary ms-1">Draft</span>
                    @endif
                    @if ($m->deskripsi)
                        <div class="small text-secondary text-truncate" style="max-width: 520px;">
                            {{ \Illuminate\Support\Str::limit($m->deskripsi, 100) }}
                        </div>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    @if ($m->file_path)
                        <a href="{{ route('guru.materi.download', $m) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-download me-1"></i> Unduh
                        </a>
                    @endif
                    <a href="{{ route('guru.materi.edit', [$m] + $mapelQuery) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil me-1"></i> Kelola
                    </a>
                    <form action="{{ route('guru.materi.destroy', $m) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus materi ini?');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="dari_mapel" value="{{ $pengajaran->id }}">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Materi">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @foreach ($videoList as $v)
        <div class="list-group-item guru-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="min-w-0">
                <span class="badge bg-info-lt text-info me-1">Video</span>
                <span class="fw-semibold text-body">{{ $v->judul }}</span>
                @if ($v->is_published)
                    <span class="badge bg-success-lt text-success ms-1">Terbit</span>
                @else
                    <span class="badge bg-secondary-lt text-secondary ms-1">Draft</span>
                @endif
                @if ($v->source_type === 'file')
                    <span class="badge bg-light text-dark border ms-1">MP4</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <a href="{{ route('guru.video.edit', [$v] + $mapelQuery) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Kelola
                </a>
                <form action="{{ route('guru.video.destroy', $v) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus video ini?');">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="dari_mapel" value="{{ $pengajaran->id }}">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Video">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
    @endforeach

    @foreach ($tugasList as $t)
        <div class="list-group-item guru-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="badge bg-warning-lt text-warning">Tugas</span>
                    <span class="fw-semibold text-body">{{ $t->judul }}</span>
                    @if ($t->perlu_dinilai_count > 0)
                        <span class="badge bg-warning text-dark">{{ $t->perlu_dinilai_count }} Perlu Dinilai</span>
                    @else
                        <span class="badge bg-success-lt text-success">Semua Dinilai</span>
                    @endif
                </div>
                <div class="small text-secondary mt-1">
                    Dikumpulkan: <strong>{{ $t->dikumpulkan_count }}/{{ $totalSiswa }}</strong> siswa
                    &bull; Tenggat: {{ $t->batas_pengumpulan->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                </div>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <a href="{{ route('guru.tugas.penilaian', $t) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-clipboard-check me-1"></i> Penilaian
                </a>
                <a href="{{ route('guru.tugas.edit', [$t] + $mapelQuery) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Kelola
                </a>
                <form action="{{ route('guru.tugas.destroy', $t) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus tugas ini?');">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="dari_mapel" value="{{ $pengajaran->id }}">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Tugas">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
    @endforeach

    @foreach ($kuisList as $k)
        @php
            $kuisStatus = 'terjadwal';
            if ($k->waktu_mulai && $k->waktu_selesai) {
                if ($nowWib->lt($k->waktu_mulai)) {
                    $kuisStatus = 'terjadwal';
                } elseif ($nowWib->between($k->waktu_mulai, $k->waktu_selesai)) {
                    $kuisStatus = 'berlangsung';
                } else {
                    $kuisStatus = 'selesai';
                }
            }
        @endphp
        <div class="list-group-item guru-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="badge bg-success-lt text-success">Kuis</span>
                    <span class="fw-semibold text-body">{{ $k->judul }}</span>
                    <x-status-badge :status="$kuisStatus" />
                </div>
                <div class="small text-secondary mt-1">
                    {{ $k->soal_count }} Soal &bull; {{ $k->durasi_menit }} Menit &bull; Selesai: {{ $k->selesai_count }}/{{ $totalSiswa }} siswa
                </div>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0 flex-wrap">
                <a href="{{ route('guru.kuis.soal', [$k] + $mapelQuery) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-list-ol me-1"></i> Soal
                </a>
                <a href="{{ route('guru.kuis.hasil', $k) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-bar-chart me-1"></i> Hasil
                </a>
                <a href="{{ route('guru.kuis.edit', [$k] + $mapelQuery) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Kelola
                </a>
                <form action="{{ route('guru.kuis.destroy', $k) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kuis ini?');">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="dari_mapel" value="{{ $pengajaran->id }}">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Kuis">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
    @endforeach
</div>
