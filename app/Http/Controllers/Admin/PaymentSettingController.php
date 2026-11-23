<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentSettingController extends Controller
{
    private const CHECKBOXES = [
        'payment_bank_transfer_enabled',
        'payment_qris_enabled',
        'payment_whatsapp_ping',
    ];

    private const TEXT_KEYS = [
        'payment_bank_name',
        'payment_bank_code',
        'payment_account_number',
        'payment_account_name',
        'payment_branch',
        'payment_qris_merchant_name',
        'payment_qris_merchant_id',
        'payment_qris_payload',
        'payment_expiry_hours',
        'payment_steward_alert_hours',
        'payment_display_notice',
        'payment_policy_version',
    ];

    public function index()
    {
        $s = fn(string $key, string $default = '') => SiteSetting::get($key, $default);

        return view('admin.settings.payment', compact('s'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'payment_bank_name'             => 'nullable|string|max:120',
            'payment_bank_code'             => 'nullable|string|max:40',
            'payment_account_number'        => 'nullable|string|max:60',
            'payment_account_name'          => 'nullable|string|max:120',
            'payment_branch'                => 'nullable|string|max:80',
            'payment_qris_merchant_name'    => 'nullable|string|max:120',
            'payment_qris_merchant_id'      => 'nullable|string|max:60',
            'payment_qris_payload'          => 'nullable|string|max:500',
            'payment_expiry_hours'          => 'nullable|integer|min:1|max:168',
            'payment_steward_alert_hours'   => 'nullable|integer|min:1|max:72',
            'payment_display_notice'        => 'nullable|string|max:1000',
            'payment_policy_version'        => 'nullable|string|max:20',
            'payment_qris_image'            => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        // Save checkboxes
        foreach (self::CHECKBOXES as $key) {
            SiteSetting::set($key, $request->has($key) ? '1' : '0', 'payment');
        }

        // Save text fields
        foreach (self::TEXT_KEYS as $key) {
            SiteSetting::set($key, $request->input($key, ''), 'payment');
        }

        // Handle QRIS image upload
        if ($request->hasFile('payment_qris_image') && $request->file('payment_qris_image')->isValid()) {
            // Delete old image if stored
            $oldPath = SiteSetting::get('payment_qris_image_path', '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('payment_qris_image')
                ->store('payment/qris', 'public');

            SiteSetting::set('payment_qris_image_path', $path, 'payment');
        }

        return back()->with('success', 'Payment settings saved successfully. • Live reservation checkout synchronised.');
    }
}
