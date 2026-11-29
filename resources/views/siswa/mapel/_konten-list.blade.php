<div class="list-group list-group-flush">
    @foreach ($materiList as $m)
        @php
            $bacaCollapseId = 'materiBaca-' . $scopeId . '-' . $m->id;
        @endphp
        <div class="list-group-item siswa-list-item py-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <span class="badge bg-primary-lt text-primary me-1">Materi</span>
                    <span class="fw-semibold text-body">{{ $m->judul }}</span>
                    @if ($m->deskripsi)
                        <div class="small text-secondary text-truncate" style="max-width: 520px;">
                            {{ \Illuminate\Support\Str::limit($m->deskripsi, 100) }}
                        </div>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    @if ($m->deskripsi)
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary"
                            data-bs-toggle="collapse"
                            data-bs-target="#{{ $bacaCollapseId }}"
                            aria-expanded="false"
                            aria-controls="{{ $bacaCollapseId }}"
                        >
                            <i class="bi bi-book me-1"></i> Baca
                        </button>
                    @endif
                    @if ($m->file_path)
                        <a href="{{ route('siswa.materi.download', $m) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-download me-1"></i> Unduh
                        </a>
                    @endif
                </div>
            </div>
            @if ($m->deskripsi)
                <div id="{{ $bacaCollapseId }}" class="collapse mt-2">
                    <div class="p-3 bg-light rounded border small text-body" style="white-space: pre-line; line-height: 1.6;">{{ $m->deskripsi }}</div>
                </div>
            @endif
        </div>
    @endforeach

    @foreach ($videoList as $v)
        <div class="list-group-item siswa-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="min-w-0">
                <span class="badge bg-info-lt text-info me-1">Video</span>
                <span class="fw-semibold text-body">{{ $v->judul }}</span>
                @if ($v->source_type === 'file')
                    <span class="badge bg-secondary-lt text-secondary ms-1">MP4</span>
                @endif
            </div>
            <button
                type="button"
                class="btn btn-sm btn-outline-primary flex-shrink-0"
                data-bs-toggle="modal"
                data-bs-target="#modalPutarVideoMapel"
                data-video-title="{{ $v->judul }}"
                data-video-source="{{ $v->source_type }}"
                data-video-src="{{ $v->source_type === 'file' ? route('siswa.video.stream', $v) : ($v->embed_url ?? '') }}"
                data-video-desc="{{ $v->deskripsi ?? '' }}"
            >
                <i class="bi bi-play-circle me-1"></i> Tonton
            </button>
        </div>
    @endforeach

    @foreach ($tugasList as $t)
        @php
            $submission = $t->pengumpulan->first();
            $submitted = $submission && $submission->submitted_at !== null;
            $isGradedPublished = $t->is_nilai_published && $submission && $submission->nilai !== null;
            $displayNilai = null;
            if ($isGradedPublished) {
                $val = (float) $submission->nilai;
                $displayNilai = (floor($val) == $val) ? (int) $val : number_format(round($val, 2), 2, '.', '');
            }
            $tugasUrl = route('siswa.tugas.show', [$t, 'from' => 'mapel', 'mapel_id' => $pengajaran->id]);
        @endphp
        <div class="list-group-item siswa-list-item py-2">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <span class="badge bg-warning-lt text-warning">Tugas</span>
                        <span class="fw-semibold text-body">{{ $t->judul }}</span>
                        @if ($isGradedPublished)
                            <span class="badge bg-success-lt text-success">Dinilai</span>
                            <span class="badge bg-success text-white fw-semibold">Nilai: {{ $displayNilai }}</span>
                        @elseif ($submitted)
                            <span class="badge bg-info-lt text-info">Dikumpulkan, menunggu penilaian</span>
                        @elseif ($t->isTerlambat())
                            <span class="badge bg-danger text-white">Terlambat</span>
                            <span class="badge bg-secondary-lt text-secondary">Belum dikumpulkan</span>
                        @else
                            <span class="badge bg-warning-lt text-warning">Belum dikumpulkan</span>
                        @endif
                    </div>
                    <div class="small text-secondary mt-1">
                        Tenggat: {{ $t->batas_pengumpulan->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                    </div>
                    @if ($isGradedPublished && $submission->catatan_guru)
                        <div class="mt-2 p-2 bg-light rounded border small text-secondary" style="white-space: pre-line;">
                            <span class="fw-semibold text-body">Catatan Guru:</span> {{ $submission->catatan_guru }}
                        </div>
                    @endif
                </div>
                <a href="{{ $tugasUrl }}" class="btn btn-sm {{ $submitted ? 'btn-outline-secondary' : 'btn-outline-primary' }} flex-shrink-0">
                    {{ $submitted ? 'Lihat Tugas' : 'Kumpulkan' }}
                </a>
            </div>
        </div>
    @endforeach

    @foreach ($kuisList as $k)
        @php
            $hasil = $k->hasilKuis->first();
        @endphp
        <div class="list-group-item siswa-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                @if ($k->isUjianResmi())
                    <span class="badge bg-primary text-white me-1">{{ $k->jenis_label }}</span>
                @else
                    <span class="badge bg-success-lt text-success me-1">Kuis</span>
                @endif
                <span class="fw-semibold text-body">{{ $k->judul }}</span>
                <div class="small text-secondary">
                    {{ $k->soal_count }} Soal &bull; {{ $k->durasi_menit }} Menit
                    @if ($hasil && $hasil->selesai_at && $k->is_nilai_published && $hasil->nilai !== null)
                        &bull; Nilai: <strong class="text-success">{{ $hasil->nilai }}</strong>
                    @endif
                </div>
            </div>
            <a href="{{ route('siswa.kuis.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-sm btn-outline-primary">
                Buka Kuis
            </a>
        </div>
    @endforeach
</div>
