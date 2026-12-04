<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\Moderation\ReviewRewards;
use Illuminate\Http\Request;

final class ReviewRewardController extends Controller
{
    public function revoke(Request $request, Voucher $voucher, ReviewRewards $rewards)
    {
        $data = $request->validate(['category' => 'required|in:spam,fraud', 'reason' => 'required|string|max:1000']);
        $rewards->revoke($voucher, $request->user()->id, $data['category'], $data['reason']);

        return back()->with('success', __('review.reward_revoked'));
    }
}
