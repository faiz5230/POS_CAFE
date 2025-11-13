<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->with('role');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleId = $request->input('role_id')) {
            $query->where('role_id', $roleId);
        }

        $users = $query->orderBy('first_name')->paginate(25);
        $roles = Role::active()->orderBy('display_name')->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        $roles = Role::active()->orderBy('display_name')->get();
        return view('admin.users.form', [
            'user'  => new User(['is_active' => true]),
            'roles' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name'  => 'nullable|string|max:100',
            'email'      => 'required|email|unique:users,email',
            'role_id'    => 'required|exists:roles,id',
            'password'   => 'required|string|min:6|confirmed',
            'is_active'  => 'nullable|boolean',
        ]);

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name'  => $validated['last_name'] ?? '',
            'email'      => $validated['email'],
            'role_id'    => $validated['role_id'],
            'password'   => Hash::make($validated['password']),
            'is_active'  => $request->boolean('is_active', true),
            'must_change_password' => $request->boolean('must_change_password', false),
        ]);

        return redirect()->route('users.index')
            ->with('success', "User {$user->first_name} berhasil dibuat.");
    }

    public function edit(User $user)
    {
        $roles = Role::active()->orderBy('display_name')->get();
        return view('admin.users.form', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name'  => 'nullable|string|max:100',
            'email'      => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role_id'    => 'required|exists:roles,id',
            'password'   => 'nullable|string|min:6|confirmed',
            'is_active'  => 'nullable|boolean',
        ]);

        $update = [
            'first_name' => $validated['first_name'],
            'last_name'  => $validated['last_name'] ?? '',
            'email'      => $validated['email'],
            'role_id'    => $validated['role_id'],
            'is_active'  => $request->boolean('is_active', true),
        ];

        if (!empty($validated['password'])) {
            $update['password'] = Hash::make($validated['password']);
            $update['must_change_password'] = false;
        }

        $user->update($update);

        return redirect()->route('users.index')
            ->with('success', "User {$user->first_name} diperbarui.");
    }

    public function destroy(User $user)
    {
        // Tidak boleh delete diri sendiri
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Tidak bisa menghapus akun sendiri.']);
        }

        // Tidak boleh delete admin terakhir
        if ($user->isAdmin() && User::whereHas('role', fn($q) => $q->where('name', 'admin'))->count() <= 1) {
            return back()->withErrors(['user' => 'Tidak bisa menghapus admin terakhir.']);
        }

        $user->delete();
        return redirect()->route('users.index')->with('success', 'User dihapus.');
    }

    /**
     * Toggle aktif/non-aktif user.
     */
    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Tidak bisa menonaktifkan akun sendiri.']);
        }

        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "User {$user->first_name} {$status}.");
    }
}
