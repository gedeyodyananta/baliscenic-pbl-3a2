<?php

namespace App\Http\Controllers;


class AboutController extends Controller
{
    public function index()
    {
        $team = [
            ['nama' => 'Gede Yodyananta',              'nim' => '2515354105', 'role' => 'Project Lead & Backend'],
            ['nama' => 'I Ketut Ari Sudiantara',        'nim' => '2515354073', 'role' => 'Backend Developer'],
            ['nama' => 'I Komang Panji Maha Wiryantha', 'nim' => '2515354081', 'role' => 'Frontend Developer'],
            ['nama' => 'I Wayan Gede Andhika Iswayana', 'nim' => '2515354061', 'role' => 'UI/UX & Frontend'],
        ];

        return view('about', compact('team'));
    }
}
