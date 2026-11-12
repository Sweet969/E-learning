<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->get('role', 'all');
        $search = $request->get('search');

        $users = User::when($role !== 'all', fn($q) => $q->where('role', $role))
            ->when($search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nip_nis', 'like', "%{$search}%");
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all'   => User::count(),
            'admin' => User::admin()->count(),
            'guru'  => User::guru()->count(),
            'siswa' => User::siswa()->count(),
        ];

        return view('admin.pengguna.index', compact('users', 'role', 'search', 'counts'));
    }

    public function create(): View
    {
        return view('admin.pengguna.create');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active', true);

        User::create($data);

        return redirect()->route('admin.users.index', ['role' => $data['role']])
            ->with('success', "Pengguna baru ({$data['name']}) berhasil didaftarkan.");
    }

    public function edit(User $pengguna): View
    {
        return view('admin.pengguna.edit', compact('pengguna'));
    }

    public function update(UserRequest $request, User $pengguna): RedirectResponse
    {
        $data = $request->validated();
        $isCurrentAuth = ($pengguna->id === auth()->id());
        $requestedRole = $data['role'];
        $requestedActive = $request->boolean('is_active');

        // A. Proteksi self-demotion
        if ($isCurrentAuth && $requestedRole !== 'admin') {
            return back()->withInput()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // B. Proteksi self-deactivation
        if ($isCurrentAuth && !$requestedActive) {
            return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        // C. Proteksi Last Active Admin dalam transaksi dengan lockForUpdate
        return DB::transaction(function () use ($request, $pengguna, $data, $requestedRole, $requestedActive) {
            if ($pengguna->isAdmin() && $pengguna->is_active) {
                $isLosingAdmin = ($requestedRole !== 'admin' || !$requestedActive);
                if ($isLosingAdmin) {
                    $otherActiveAdmins = User::admin()->aktif()
                        ->where('id', '!=', $pengguna->id)
                        ->lockForUpdate()
                        ->count();

                    if ($otherActiveAdmins === 0) {
                        if ($requestedRole !== 'admin') {
                            return back()->withInput()->with('error', 'Tidak dapat mengubah role administrator aktif terakhir.');
                        }
                        return back()->withInput()->with('error', 'Tidak dapat menonaktifkan administrator aktif terakhir.');
                    }
                }
            }

            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $data['is_active'] = $requestedActive;
            $pengguna->update($data);

            return redirect()->route('admin.users.index', ['role' => $pengguna->role])
                ->with('success', "Data pengguna {$pengguna->name} berhasil diperbarui.");
        });
    }

    /**
     * Reset password pengguna oleh Admin.
     */
    public function resetPassword(Request $request, User $pengguna): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required'  => 'Password baru wajib diisi.',
            'password.min'       => 'Password minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $pengguna->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', "Password untuk pengguna {$pengguna->name} (ID: {$pengguna->nip_nis}) berhasil direset.");
    }

    /**
     * Toggle status aktif/nonaktif akun pengguna.
     */
    public function toggleActive(User $pengguna): RedirectResponse
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        return DB::transaction(function () use ($pengguna) {
            if ($pengguna->isAdmin() && $pengguna->is_active) {
                $otherActiveAdmins = User::admin()->aktif()
                    ->where('id', '!=', $pengguna->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins === 0) {
                    return back()->with('error', 'Tidak dapat menonaktifkan administrator aktif terakhir.');
                }
            }

            $pengguna->update([
                'is_active' => !$pengguna->is_active,
            ]);

            $statusStr = $pengguna->is_active ? 'diaktifkan' : 'dinonaktifkan';

            return back()->with('success', "Akun {$pengguna->name} berhasil {$statusStr}.");
        });
    }

    public function destroy(User $pengguna): RedirectResponse
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        return DB::transaction(function () use ($pengguna) {
            if ($pengguna->isAdmin() && $pengguna->is_active) {
                $otherActiveAdmins = User::admin()->aktif()
                    ->where('id', '!=', $pengguna->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins === 0) {
                    return back()->with('error', 'Tidak dapat menghapus administrator aktif terakhir.');
                }
            }

            $role = $pengguna->role;
            $name = $pengguna->name;
            $pengguna->delete();

            return redirect()->route('admin.users.index', ['role' => $role])
                ->with('success', "Pengguna {$name} berhasil dihapus.");
        });
    }
}
