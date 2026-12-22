<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', User::ROLE_CUSTOMER)->latest('id');
        if ($request->filled('search')) {
            $q = $request->validate(['search' => 'string|max:100'])['search'];
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%$q%")
                   ->orWhere('email', 'like', "%$q%")
                   ->orWhere('username', 'like', "%$q%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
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
}
