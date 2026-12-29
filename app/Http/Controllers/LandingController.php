<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        return view('landing.index', [
            'universityName' => config('intralink.university_name'),
            'shortCode' => config('intralink.university_short_code'),
            'unitName' => config('intralink.unit_name'),
            'showDemoSwitcher' => (bool) config('intralink.demo_switcher') && ! app()->isProduction(),
        ]);
    }

    public function visitor(): View
    {
        return view('landing.visitor', [
            'universityName' => config('intralink.university_name'),
            'shortCode' => config('intralink.university_short_code'),
            'unitName' => config('intralink.unit_name'),
        ]);
    }
}
