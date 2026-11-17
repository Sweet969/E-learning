<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    /**
     * Tampilkan antarmuka profil akun pengguna terautentikasi.
     */
    public function show(): View
    {
        $user = auth()->user();

        // Eager load data kontekstual sesuai role pengguna
        if ($user->isGuru()) {
            $user->load([
                'kelasWali',
                'pengajaran.mataPelajaran',
                'pengajaran.kelas',
            ]);
        } elseif ($user->isSiswa()) {
            $user->load([
                'kelasAktif.waliKelas',
                'kelasAktif.tahunAjaran',
            ]);
        }

        return view('profil.index', compact('user'));
    }

    /**
     * Perbarui data profil akun pengguna mandiri (Nama Lengkap dan Foto Profil).
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = auth()->user();
        $validated = $request->validated();

        $newAvatarPath = null;
        if ($request->hasFile('avatar')) {
            $newAvatarPath = $request->file('avatar')->store('avatars', 'private');
        }

        $oldAvatarPath = null;

        try {
            DB::transaction(function () use ($user, $validated, $newAvatarPath, &$oldAvatarPath) {
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                if (!$lockedUser) {
                    abort(404, 'Akun pengguna tidak ditemukan.');
                }

                $oldAvatarPath = $lockedUser->avatar;

                $updateData = [
                    'name' => $validated['name'],
                ];

                if ($newAvatarPath) {
                    $updateData['avatar'] = $newAvatarPath;
                }

                $lockedUser->update($updateData);
            });
        } catch (\Throwable $e) {
            // Kompensasi Rollback: Jika berkas avatar baru sudah tersimpan tapi DB gagal, hapus berkas baru
            if ($newAvatarPath) {
                try {
                    if (Storage::disk('private')->exists($newAvatarPath)) {
                        Storage::disk('private')->delete($newAvatarPath);
                    }
                } catch (\Throwable $cleanupEx) {
                    Log::error('Gagal membersihkan berkas avatar baru setelah rollback transaksi', [
                        'user_id'  => $user->id,
                        'new_path' => $newAvatarPath,
                        'error'    => $cleanupEx->getMessage(),
                    ]);
                }
            }

            Log::error('Pembaruan profil gagal dalam transaksi database', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan perubahan profil.');
        }

        // Setelah transaksi database berhasil di-commit: Bersihkan berkas avatar lama
        if ($newAvatarPath && $oldAvatarPath && $oldAvatarPath !== $newAvatarPath) {
            // Validasi path whitelist ketat: hanya menerima berkas tunggal valid di dalam 'avatars/' (JPG, JPEG, PNG)
            $isSafeAvatarPath = is_string($oldAvatarPath)
                && preg_match('/\Aavatars\/[a-zA-Z0-9][a-zA-Z0-9_-]*\.(jpe?g|png)\z/i', $oldAvatarPath) === 1;

            if ($isSafeAvatarPath) {
                try {
                    if (Storage::disk('private')->exists($oldAvatarPath)) {
                        Storage::disk('private')->delete($oldAvatarPath);
                    } elseif (Storage::disk('public')->exists($oldAvatarPath)) {
                        Storage::disk('public')->delete($oldAvatarPath);
                    }
                } catch (\Throwable $deleteOldEx) {
                    Log::warning('Gagal menghapus berkas avatar lama setelah pembaruan profil berhasil', [
                        'user_id'  => $user->id,
                        'old_path' => $oldAvatarPath,
                        'error'    => $deleteOldEx->getMessage(),
                    ]);
                }
            } else {
                Log::warning('Penghapusan berkas avatar lama dibatalkan karena path berada di luar direktori avatars atau tidak aman', [
                    'user_id'  => $user->id,
                    'old_path' => $oldAvatarPath,
                ]);
            }
        }

        return redirect()->route('profil.show')
            ->with('success', 'Profil Anda berhasil diperbarui.');
    }

    /**
     * Perbarui password akun pengguna mandiri setelah verifikasi password lama.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = auth()->user();

        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()->route('profil.show')
            ->with('success', 'Password Anda berhasil diperbarui. Silakan gunakan password baru pada sesi berikutnya.');
    }

    /**
     * Sajikan foto profil pengguna aktif melalui endpoint terautentikasi (Anti-IDOR).
     */
    public function avatar(): Response
    {
        $user = auth()->user();

        if ($user && $user->avatar && Storage::disk('private')->exists($user->avatar)) {
            $filePath = Storage::disk('private')->path($user->avatar);
            $mimeType = Storage::disk('private')->mimeType($user->avatar) ?? 'image/jpeg';

            return response()->file($filePath, [
                'Content-Type'  => $mimeType,
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ]);
        }

        // Avatar SVG bawaan dinamis jika pengguna belum mengunggah foto profil (dengan sanitasi XML)
        $rawInitial = mb_strtoupper(mb_substr(trim($user->name ?? 'U'), 0, 1, 'UTF-8'), 'UTF-8');
        $safeInitial = htmlspecialchars($rawInitial !== '' ? $rawInitial : 'U', ENT_QUOTES | ENT_XML1, 'UTF-8');
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128">
    <rect width="128" height="128" rx="64" fill="#0d6efd"/>
    <text x="50%" y="54%" font-family="Arial, sans-serif" font-size="56" font-weight="bold" fill="#ffffff" dominant-baseline="middle" text-anchor="middle">{$safeInitial}</text>
</svg>
SVG;

        return response($svg, 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }
}
