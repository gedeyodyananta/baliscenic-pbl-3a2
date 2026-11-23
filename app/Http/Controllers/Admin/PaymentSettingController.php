<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class PaymentSettingController extends Controller
{
    // Keys managed by this controller, stored under group 'payment'
    private const KEYS = [
        // Bank Transfer
        'payment_bank_transfer_enabled',
        'payment_bank_name',
        'payment_bank_code',
        'payment_account_number',
        'payment_account_name',
        'payment_branch',
        // QRIS
        'payment_qris_enabled',
        'payment_qris_merchant_name',
        'payment_qris_merchant_id',
        'payment_qris_payload',
        'payment_qris_image',
        // Settlement rules
        'payment_expiry_hours',
        'payment_steward_alert_hours',
        'payment_whatsapp_ping',
        // Notice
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
        $data = $request->validate([
            'payment_bank_transfer_enabled' => 'nullable|boolean',
            'payment_bank_name'             => 'nullable|string|max:120',
            'payment_bank_code'             => 'nullable|string|max:40',
            'payment_account_number'        => 'nullable|string|max:60',
            'payment_account_name'          => 'nullable|string|max:120',
            'payment_branch'                => 'nullable|string|max:80',
            'payment_qris_enabled'          => 'nullable|boolean',
            'payment_qris_merchant_name'    => 'nullable|string|max:120',
            'payment_qris_merchant_id'      => 'nullable|string|max:60',
            'payment_qris_payload'          => 'nullable|string|max:500',
            'payment_expiry_hours'          => 'nullable|integer|min:1|max:168',
            'payment_steward_alert_hours'   => 'nullable|integer|min:1|max:72',
            'payment_whatsapp_ping'         => 'nullable|boolean',
            'payment_display_notice'        => 'nullable|string|max:1000',
            'payment_policy_version'        => 'nullable|string|max:20',
        ]);

        foreach (self::KEYS as $key) {
            // Treat missing checkboxes as 0
            if (in_array($key, ['payment_bank_transfer_enabled', 'payment_qris_enabled', 'payment_whatsapp_ping'])) {
                SiteSetting::set($key, $request->has($key) ? '1' : '0', 'payment');
            } else {
                SiteSetting::set($key, $data[$key] ?? '', 'payment');
            }
        }

        return back()->with('success', 'Payment settings saved successfully. • Live reservation checkout synchronised.');
    }
}
