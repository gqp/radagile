<?php

namespace App\Http\Controllers;

use App\Models\Setting;

class AboutController extends Controller
{
    /**
     * The About page. Once the landing page is live it has an About section,
     * so /about sends people there instead.
     */
    public function index()
    {
        if (Setting::get('homepage_live')) {
            return redirect()->to(url('/').'#about');
        }

        return view('about');
    }
}
