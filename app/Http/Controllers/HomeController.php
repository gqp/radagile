<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * "/": the landing page once Admin → Settings → Live homepage is on,
     * otherwise the Coming Soon page.
     */
    public function index(): View
    {
        return Setting::get('homepage_live') ? $this->landing() : view('home');
    }

    /**
     * The landing page regardless of the setting, so admins can preview it
     * before going live (admin.homepage.preview).
     */
    public function landing(): View
    {
        return view('landing', [
            'plans' => Plan::cached()->where('is_active', true)->sortBy('price')->values(),
        ]);
    }
}
