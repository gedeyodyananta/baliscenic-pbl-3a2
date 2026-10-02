<?php

namespace App\Providers;

use App\Models\DayTour;
use App\Models\Tour;
use App\Support\Site;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $view->with('navTours', Tour::published()->orderBy('title')->get());
            $view->with('navDayTours', DayTour::published()->orderBy('title')->get());
            $view->with('siteSettings', Site::all());
            $view->with('whatsappUrl', Site::whatsappUrl());
        });
    }
}
