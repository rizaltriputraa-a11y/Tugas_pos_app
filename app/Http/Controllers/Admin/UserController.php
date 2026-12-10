<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::latest()->paginate(10);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => [
                'required',
                Rule::in(['admin', 'manager', 'kasir'])
            ],
            'is_active' => 'required|boolean',
        ]);

        User::create($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'nullable|string|min:8',
            'role' => [
                'required',
                Rule::in(['admin', 'manager', 'kasir'])
            ],
            'is_active' => 'required|boolean',
        ]);

        if ($user->id === auth()->id()) {
            $validated['role'] = $user->role;
            $validated['is_active'] = $user->is_active;
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with(
                'error',
                'Anda tidak dapat menghapus akun sendiri.'
            );
        }

        if ($user->role === 'admin') {
            $adminCount = User::where('role', 'admin')
                ->where('is_active', true)
                ->count();

            if ($user->is_active && $adminCount <= 1) {
                return back()->with(
                    'error',
                    'Admin aktif terakhir tidak dapat dihapus.'
                );
            }
        }

        if ($user->sales()->exists()) {
            return back()->with(
                'error',
                'Pengguna tidak dapat dihapus karena memiliki riwayat transaksi.'
            );
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
