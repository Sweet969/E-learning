<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    /**
     * Tampilkan formulir pengaturan batas waktu toleransi absensi guru.
     */
    public function absensi(): View
    {
        $batasEditAbsensiJam = Pengaturan::getBatasEditAbsensiJam();

        return view('admin.pengaturan.absensi', compact('batasEditAbsensiJam'));
    }

    /**
     * Perbarui nilai batas waktu toleransi absensi guru.
     */
    public function updateAbsensi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'batas_edit_absensi_jam' => ['required', 'integer', 'min:0', 'max:168'],
        ], [
            'batas_edit_absensi_jam.required' => 'Batas waktu toleransi pengeditan absensi wajib diisi.',
            'batas_edit_absensi_jam.integer'  => 'Batas waktu toleransi harus berupa bilangan bulat (jam).',
            'batas_edit_absensi_jam.min'      => 'Batas waktu toleransi tidak boleh kurang dari 0 jam.',
            'batas_edit_absensi_jam.max'      => 'Batas waktu toleransi maksimal adalah 168 jam (7 hari).',
        ]);

        $jamBaru = (int) $validated['batas_edit_absensi_jam'];

        Pengaturan::set(
            'batas_edit_absensi_jam',
            (string) $jamBaru,
            'Toleransi batas waktu pengisian dan pengubahan absensi guru dalam satuan jam setelah waktu selesai jadwal (jam_selesai).'
        );

        return redirect()->route('admin.pengaturan.absensi')
            ->with('success', "Pengaturan toleransi batas absensi berhasil diperbarui menjadi {$jamBaru} jam.");
    }
}
