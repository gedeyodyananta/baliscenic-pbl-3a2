<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $administrators = $request->routeIs('admin.users.administrators');
        if (! $administrators && $request->query('role') === User::ROLE_ADMIN) {
            return redirect()->route('admin.users.administrators', $request->only('search'));
        }
        $query = User::where('role', $administrators ? User::ROLE_ADMIN : User::ROLE_CUSTOMER)->latest('id');
        if ($request->filled('search')) {
            $q = $request->validate(['search' => 'string|max:100'])['search'];
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%$q%")
                   ->orWhere('email', 'like', "%$q%")
                   ->orWhere('username', 'like', "%$q%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'administrators'));
    }

    public function showCustomer(User $user)
    {
        abort_unless($user->isCustomer(), 404);
        $events = DB::table('customer_access_events')->where('customer_id', $user->id)->latest('id')->paginate(10);

        return view('admin.users.customer', compact('user', 'events'))->with('bookingCount', $user->bookings()->count());
    }

    public function updateCustomerAccess(Request $request, User $user)
    {
        abort_unless($user->isCustomer(), 404);
        abort_if(array_diff(array_keys($request->all()), ['_token', '_method', 'action', 'reason', 'confirm']), 422);
        $data = $request->validate([
            'action' => 'required|in:suspend,reactivate',
            'reason' => 'required|string|max:1000',
            'confirm' => 'required|accepted',
        ], attributes: ['reason' => __('customer_management.reason'), 'confirm' => __('customer_management.confirmation')]);
        $active = $data['action'] === 'reactivate';

        $changed = $this->changeAccount($user, function (User $locked) use ($request, $data, $active): bool {
            abort_unless($locked->isCustomer(), 404);
            if ($locked->is_active === $active) {
                return false;
            }

            $locked->update(['is_active' => $active]);
            DB::table('customer_access_events')->insert([
                'customer_id' => $locked->id,
                'actor_id' => $request->user()->id,
                'is_active' => $active,
                'reason' => $data['reason'],
                'created_at' => now(),
            ]);

            return true;
        });

        return redirect()->route('admin.users.details', $user)->with('success', __('customer_management.'.(
            ! $changed ? 'unchanged' : ($active ? 'reactivated' : 'suspended')
        )));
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

        return redirect()->route('admin.users.administrators')->with('success', 'Admin berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        if ($user->isCustomer()) {
            return redirect()->route('admin.users.details', $user);
        }

        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->isAdmin(), 403);

        if ($user->id === auth()->id()
            && ($request->input('role', User::ROLE_ADMIN) !== User::ROLE_ADMIN || ! $request->boolean('is_active', true))) {
            return back()->with('error', 'Anda tidak dapat mengubah peran atau menonaktifkan akun sendiri.');
        }
        $data = $this->validated($request, creating: false, user: $user);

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

        $updated = $this->changeAccount($user, function (User $locked) use ($update): User {
            abort_unless($locked->isAdmin(), 403);
            $locked->update($update);

            return $locked;
        });
        if ($updated->id === $request->user()->id) {
            auth()->setUser($updated);
            AccountSession::refresh($request);
        }

        return redirect()->route('admin.users.administrators')->with('success', 'Data admin berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        abort_unless($user->isAdmin(), 403);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $removed = $this->changeAccount($user, function (User $locked): bool {
            abort_unless($locked->isAdmin(), 403);
            if ($locked->bookings()->exists() || $locked->vouchers()->exists()) {
                return false;
            }

            return (bool) $locked->delete();
        });

        if (! $removed) {
            return back()->with('error', __('review.account_history_preserved'));
        }

        return redirect()->route('admin.users.administrators')->with('success', 'Admin berhasil dihapus.');
    }

    public function toggleActive(User $user)
    {
        abort_unless($user->isAdmin(), 403);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $this->changeAccount($user, function (User $locked): void {
            abort_unless($locked->isAdmin(), 403);
            $locked->update(['is_active' => ! $locked->is_active]);
        });

        return back()->with('success', 'Status admin berhasil diperbarui.');
    }

    private function changeAccount(User $target, callable $change): mixed
    {
        $actor = auth()->id();

        return DB::transaction(function () use ($target, $change, $actor): mixed {
            $active = User::where('role', User::ROLE_ADMIN)->where('is_active', true)->orderBy('id')
                ->lockForUpdate()->get(['id']);
            abort_unless($active->contains('id', $actor), 403);

            return $change(User::whereKey($target->id)->lockForUpdate()->firstOrFail());
        }, 3);
    }

    private function validated(Request $request, bool $creating, ?User $user = null): array
    {
        $rules = [
            'name'     => 'required|string|max:100',
            'role'     => ['required', Rule::in([User::ROLE_ADMIN])],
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
