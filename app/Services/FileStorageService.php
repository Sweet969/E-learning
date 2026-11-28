<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileStorageService
{
    /**
     * Sanitasi nama asli berkas untuk kebutuhan penyimpanan metadata dan HTTP Content-Disposition.
     * Mencegah path traversal, stripping karakter kontrol / null bytes,
     * serta memastikan ekstensi berkas tetap utuh.
     */
    public static function sanitizeOriginalFilename(UploadedFile|string $file): string
    {
        $rawName = ($file instanceof UploadedFile) ? $file->getClientOriginalName() : (string) $file;

        // 1. Tangani null bytes dan path separator untuk mencegah path traversal
        $clean = str_replace(["\0", '/', '\\'], '', basename($rawName));

        // 2. Bersihkan karakter kontrol ASCII dan spasi berlebih di awal/akhir
        $clean = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $clean));

        // 3. Fallback jika nama berkas kosong atau hanya titik
        if ($clean === '' || preg_match('/^\.+$/', $clean)) {
            $ext = ($file instanceof UploadedFile)
                ? $file->getClientOriginalExtension()
                : pathinfo($rawName, PATHINFO_EXTENSION);

            $clean = $ext ? ('berkas_' . date('Ymd_His') . '.' . strtolower($ext)) : 'file_upload';
        }

        // 4. Batasi panjang maksimal 255 karakter (kapasitas kolom database) tanpa merusak ekstensi
        if (mb_strlen($clean) > 250) {
            $ext = pathinfo($clean, PATHINFO_EXTENSION);
            $filename = pathinfo($clean, PATHINFO_FILENAME);
            $maxFilenameLen = 250 - (strlen($ext) > 0 ? strlen($ext) + 1 : 0);
            $clean = mb_substr($filename, 0, $maxFilenameLen) . ($ext ? '.' . $ext : '');
        }

        return $clean;
    }

    /**
     * Simpan berkas ke disk privat dengan nama acak/unik dan kembalikan pasangan path internal serta nama asli.
     *
     * @return array{path: string, original_name: string, original_filename: string}
     */
    public static function storePrivate(UploadedFile $file, string $directory): array
    {
        $originalName = self::sanitizeOriginalFilename($file);
        $storedPath = $file->store($directory, 'private');

        return [
            'path'              => $storedPath,
            'original_name'     => $originalName,
            'original_filename' => $originalName,
        ];
    }

    /**
     * Sajikan berkas video MP4 dari disk privat dengan dukungan HTTP Range (206).
     */
    public static function streamPrivateMp4(?string $filePath): BinaryFileResponse
    {
        if (!$filePath || !Storage::disk('private')->exists($filePath)) {
            abort(404, 'Berkas video tidak ditemukan.');
        }

        $fullPath = Storage::disk('private')->path($filePath);

        return response()->file($fullPath, [
            'Content-Type'           => 'video/mp4',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store, must-revalidate',
        ]);
    }
}
