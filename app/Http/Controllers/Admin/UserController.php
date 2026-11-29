<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::latest('id');

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%$q%")
                   ->orWhere('email', 'like', "%$q%")
                   ->orWhere('username', 'like', "%$q%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, creating: true);

        User::create([
            'name'      => $data['name'],
            'username'  => $data['username'] ?? null,
            'email'     => $data['email'] ?? null,
            'password'  => Hash::make($data['password']),
            'role'      => $data['role'],
            'is_active' => $data['is_active'],
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, creating: false, user: $user);

        if ($user->id === auth()->id()
            && ($data['role'] !== User::ROLE_ADMIN || $data['is_active'] === false)) {
            return back()->with('error', 'Tidak bisa mengubah role atau menonaktifkan akun sendiri.');
        }

        $update = [
            'name'      => $data['name'],
            'username'  => $data['username'] ?? null,
            'email'     => $data['email'] ?? null,
            'role'      => $data['role'],
            'is_active' => $data['is_active'],
        ];

        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }

        $user->update($update);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User dihapus.');
    }

    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Status user diperbarui.');
    }

    private function validated(Request $request, bool $creating, ?User $user = null): array
    {
        $rules = [
            'name'     => 'required|string|max:100',
            'role'     => ['required', Rule::in(User::ROLES)],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user?->id)],
            'email'    => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user?->id)],
            'is_active'=> 'nullable|boolean',
            'password' => $creating
                ? 'required|string|min:8|confirmed'
                : 'nullable|string|min:8|confirmed',
        ];

        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
