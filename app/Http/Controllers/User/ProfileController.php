<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\Pemesanan;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $jumlahPemesanan       = $user->pemesanan()->count();
        $jumlahBelumDibaca     = $user->notifikasiBelumDibaca()->count();

        return view('user.profile.index', compact('user', 'jumlahPemesanan', 'jumlahBelumDibaca'));
    }

    public function edit()
    {
        $user = auth()->user();

        return view('user.profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'nama'       => 'required|string|max:100',
            'foto_profil'=> 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('foto_profil')) {
            if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $validated['foto_profil'] = $request->file('foto_profil')->store('foto-profil', 'public');
        }

        $user->update($validated);

        return redirect()->route('profile.index')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function pemesanan()
    {
        $pemesanan = auth()->user()
            ->pemesanan()
            ->with('destinasi')
            ->latest()
            ->paginate(10);

        return view('user.profile.pemesanan', compact('pemesanan'));
    }

    public function changePasswordForm()
    {
        return view('user.profile.change-password');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->with('error', 'Password saat ini salah.');
        }

        $user->update(['password' => Hash::make($request->password)]);

        return redirect()->route('profile.index')
            ->with('success', 'Password berhasil diubah.');
    }
}
