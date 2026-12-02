<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $vouchers = $request->user()->vouchers()
            ->with(['sourceBooking.destination', 'currentBooking'])
            ->latest()
            ->paginate(20);

        return view('user.vouchers.index', compact('vouchers'));
    }
}
