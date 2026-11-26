<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentAccountController extends Controller
{
    public function index()
    {
        $paymentAccounts = PaymentAccount::orderBy('type')->orderBy('id')->get();

        return view('admin.payment-accounts.index', compact('paymentAccounts'));
    }

    public function create()
    {
        return view('admin.payment-accounts.form', ['paymentAccount' => new PaymentAccount()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($request->hasFile('qr_code_image')) {
            $data['qr_code_image'] = $request->file('qr_code_image')->store('qris', 'public');
        }

        PaymentAccount::create($data);

        return redirect()->route('admin.payment-accounts.index')
            ->with('success', 'Rekening ditambahkan.');
    }

    public function edit(PaymentAccount $paymentAccount)
    {
        return view('admin.payment-accounts.form', compact('paymentAccount'));
    }

    public function update(Request $request, PaymentAccount $paymentAccount)
    {
        $data = $this->validated($request);
        if ($request->hasFile('qr_code_image')) {
            $newImage = $request->file('qr_code_image')->store('qris', 'public');
            $data['qr_code_image'] = $newImage;
        }

        $oldImage = $paymentAccount->qr_code_image;
        $paymentAccount->update($data);

        if (isset($data['qr_code_image']) && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.payment-accounts.index')
            ->with('success', 'Rekening diperbarui.');
    }

    public function destroy(PaymentAccount $paymentAccount)
    {
        if ($paymentAccount->payments()->exists()) {
            return back()->with('error', 'Rekening tidak dapat dihapus karena memiliki riwayat pembayaran.');
        }

        if ($paymentAccount->qr_code_image) {
            Storage::disk('public')->delete($paymentAccount->qr_code_image);
        }

        $paymentAccount->delete();

        return redirect()->route('admin.payment-accounts.index')
            ->with('success', 'Rekening dihapus.');
    }

    public function toggleActive(PaymentAccount $paymentAccount)
    {
        $paymentAccount->update(['is_active' => ! $paymentAccount->is_active]);

        return back()->with('success', 'Status rekening diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:bank,qris',
            'bank_name' => 'nullable|string|max:50',
            'account_number' => 'nullable|string|max:30',
            'account_holder' => 'nullable|string|max:100',
            'qr_code_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active' => 'nullable|boolean',
        ]);
    }
}
