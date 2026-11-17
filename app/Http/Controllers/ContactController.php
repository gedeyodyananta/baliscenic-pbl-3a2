<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact');
    }

    public function submit(Request $request)
    {
        $request->validate([
            'nama'    => 'required|string|max:100',
            'email'   => 'required|email|max:100',
            'telepon' => 'nullable|string|max:30',
            'pesan'   => 'required|string|max:3000',
        ]);

        // Halaman kontak cukup redirect dengan flash message
        // Integrasi email/notifikasi bisa ditambah belakangan
        return redirect()->route('contact')
            ->with('success', 'Pesan Anda telah kami terima. Kami akan menghubungi Anda segera.');
    }
}
