<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\DayTour;
use App\Models\Destination;
use App\Support\Pages;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $tours = Tour::published()->orderBy('title')->get();
        $dayTours = DayTour::published()->orderBy('title')->get();
        $destinations = Destination::where('status', 'published')->orderBy('sort_order')->get();
        $page = Pages::get('home');

        return view('home', compact('tours', 'dayTours', 'destinations', 'page'));
    }
}
