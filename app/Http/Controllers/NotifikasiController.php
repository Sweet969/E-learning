<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();

        $query = Notifikasi::where('user_id', $userId)
            ->orderBy('created_at', 'desc');

        if ($request->filled('filter') && $request->filter === 'belum_dibaca') {
            $query->where('is_read', false);
        }

        $notifikasiList = $query->paginate(15)->withQueryString();
        $totalBelumDibaca = Notifikasi::where('user_id', $userId)->where('is_read', false)->count();

        return view('notifikasi.index', compact('notifikasiList', 'totalBelumDibaca'));
    }

    public function baca(Notifikasi $notifikasi, NotifikasiService $notifikasiService)
    {
        if ($notifikasi->user_id !== auth()->id()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $notifikasiService->tandaiDibaca($notifikasi->id, auth()->id());

        if ($notifikasi->url) {
            return redirect($notifikasi->url);
        }

        return redirect()->route('notifikasi.index');
    }

    public function tandaiSemuaDibaca(NotifikasiService $notifikasiService)
    {
        $notifikasiService->tandaiSemuaDibaca(auth()->id());

        return back()->with('success', 'Seluruh notifikasi telah ditandai sebagai dibaca.');
    }
}
