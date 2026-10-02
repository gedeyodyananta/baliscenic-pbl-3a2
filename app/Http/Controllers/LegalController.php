<?php

namespace App\Http\Controllers;

class LegalController extends Controller
{
    public function privacy()
    {
        return $this->render('privacy');
    }

    public function terms()
    {
        return $this->render('terms');
    }

    protected function render(string $key)
    {
        $page = config("legal.{$key}");

        abort_unless($page, 404);

        return view('legal.show', [
            'page' => $page,
            'slug' => $key,
        ]);
    }
}
