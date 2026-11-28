<?php

namespace App\Support;

use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

class GuruMapelContext
{
    /**
     * Validasi parameter `dari_mapel` secara ketat: hanya bilangan bulat positif
     * yang merujuk pengajaran milik guru yang sedang login. Menolak URL atau ID asing (403).
     */
    public static function resolveReturnMapelId(Request $request, ?int $guruId = null): ?int
    {
        $raw = $request->input('dari_mapel');
        if ($raw === null || $raw === '') {
            return null;
        }

        $str = trim((string) $raw);
        if (!ctype_digit($str) || (int) $str <= 0) {
            abort(403, 'Parameter kembali ke Ruang Mapel tidak valid.');
        }

        $id = (int) $str;
        $ownerId = $guruId ?? auth()->id();

        $owns = Pengajaran::where('id', $id)
            ->where('guru_id', $ownerId)
            ->exists();

        if (!$owns) {
            abort(403, 'Anda tidak memiliki hak akses untuk Ruang Mapel tersebut.');
        }

        return $id;
    }

    /**
     * Redirect kembali ke Ruang Mapel bila `dari_mapel` valid, atau ke route fallback lama.
     */
    public static function redirectAfterAction(
        Request $request,
        string $fallbackRoute,
        array $fallbackParams,
        string $message
    ): RedirectResponse {
        $mapelId = self::resolveReturnMapelId($request);

        if ($mapelId !== null) {
            return redirect()->route('guru.mapel.show', $mapelId)->with('success', $message);
        }

        return redirect()->route($fallbackRoute, $fallbackParams)->with('success', $message);
    }

    /**
     * Validasi bahwa jadwal_pertemuan_id (bila diisi) milik pengajaran_id yang sama.
     */
    public static function validatePertemuan(Validator $validator, mixed $pengajaranId, mixed $jadwalPertemuanId): void
    {
        if ($jadwalPertemuanId === null || $jadwalPertemuanId === '' || !$pengajaranId) {
            return;
        }

        $belongs = JadwalPertemuan::where('id', $jadwalPertemuanId)
            ->where('pengajaran_id', $pengajaranId)
            ->exists();

        if (!$belongs) {
            $validator->errors()->add('jadwal_pertemuan_id', 'Pertemuan yang dipilih tidak sesuai dengan pengajaran.');
        }
    }

    /**
     * Siapkan data konteks pengajaran, pertemuan, dan `dari_mapel` untuk form create/edit guru.
     */
    public static function buildFormContext(
        Request $request,
        int $guruId,
        Collection $pengajaranList,
        bool $isCreate = true
    ): array {
        $dariMapelId = self::resolveReturnMapelId($request, $guruId);

        $selectedPengajaranId = $request->query('pengajaran_id');
        if ($selectedPengajaranId !== null && $selectedPengajaranId !== '') {
            if (!ctype_digit((string) $selectedPengajaranId) || (int) $selectedPengajaranId <= 0) {
                abort(403, 'Parameter pengajaran tidak valid.');
            }
            $ownsPengajaran = Pengajaran::where('id', (int) $selectedPengajaranId)
                ->where('guru_id', $guruId)
                ->exists();
            if (!$ownsPengajaran) {
                abort(403, 'Anda tidak memiliki hak akses untuk pengajaran ini.');
            }
        }

        $selectedPertemuanId = $request->query('jadwal_pertemuan_id');
        $lockedPengajaran = null;
        $lockedPertemuanLabel = null;
        $lockedPertemuanId = null;

        if ($isCreate && $dariMapelId !== null) {
            $lockedPengajaran = $pengajaranList->firstWhere('id', $dariMapelId)
                ?? Pengajaran::with(['kelas', 'mataPelajaran'])->find($dariMapelId);

            if ($selectedPertemuanId !== null && $selectedPertemuanId !== '') {
                if (!ctype_digit((string) $selectedPertemuanId) || (int) $selectedPertemuanId <= 0) {
                    abort(403, 'Parameter pertemuan tidak valid.');
                }

                $pertemuan = JadwalPertemuan::where('id', (int) $selectedPertemuanId)
                    ->where('pengajaran_id', $dariMapelId)
                    ->first();

                if (!$pertemuan) {
                    abort(403, 'Pertemuan tidak ditemukan pada pengajaran ini.');
                }

                $lockedPertemuanId = $pertemuan->id;
                $lockedPertemuanLabel = 'Pertemuan ' . $pertemuan->pertemuan_ke
                    . ' — ' . Carbon::parse($pertemuan->tanggal)->locale('id')->translatedFormat('d M Y');
            } else {
                $lockedPertemuanId = null;
                $lockedPertemuanLabel = 'Umum (Tanpa Pertemuan)';
            }
        }

        return [
            'dariMapelId'           => $dariMapelId,
            'selectedPengajaranId'  => $selectedPengajaranId ?: $dariMapelId,
            'selectedPertemuanId'   => $selectedPertemuanId,
            'lockedPengajaran'      => $lockedPengajaran,
            'lockedPertemuanId'     => $lockedPertemuanId,
            'lockedPertemuanLabel'  => $lockedPertemuanLabel,
            'pertemuanByPengajaran' => self::getPertemuanGrouped($pengajaranList),
        ];
    }

    public static function getPertemuanGrouped(Collection $pengajaranList): array
    {
        $ids = $pengajaranList->pluck('id');
        if ($ids->isEmpty()) {
            return [];
        }

        return JadwalPertemuan::whereIn('pengajaran_id', $ids)
            ->orderBy('pertemuan_ke')
            ->orderBy('tanggal')
            ->get(['id', 'pengajaran_id', 'pertemuan_ke', 'tanggal', 'topik'])
            ->groupBy('pengajaran_id')
            ->map(fn($items) => $items->map(fn($p) => [
                'id'    => $p->id,
                'label' => 'Pertemuan ' . $p->pertemuan_ke
                    . ' (' . Carbon::parse($p->tanggal)->locale('id')->translatedFormat('d M Y') . ')'
                    . ($p->topik ? ' — ' . $p->topik : ''),
            ])->values()->all())
            ->all();
    }
}
