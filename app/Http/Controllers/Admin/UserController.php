<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::whereIn('role', ['super_admin', 'admin', 'editor'])->orderBy('name')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        // Plain password — User model hashed cast handles hashing
        unset($data['password_confirmation']);

        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        abort_unless($user->isAdmin(), 404);

        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->isAdmin(), 404);

        $data = $this->validated($request, false, $user);
        unset($data['password_confirmation']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        abort_unless($user->isAdmin(), 404);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    private function validated(Request $request, bool $creating, ?User $user = null): array
    {
        $allowedRoles = auth()->user()->role === 'super_admin'
            ? ['super_admin', 'admin', 'editor']
            : ['admin', 'editor'];

        $rules = [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:120', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in($allowedRoles)],
            'is_active' => 'nullable|boolean',
            'password' => $creating ? 'required|string|min:8|confirmed' : 'nullable|string|min:8|confirmed',
        ];

        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
