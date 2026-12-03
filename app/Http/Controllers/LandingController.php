<?php

namespace App\Http\Controllers;

use App\Services\Cms\LandingPageContentService;

class LandingController extends Controller
{
    public function index(LandingPageContentService $cms)
    {
        return view('welcome', [
            'cms' => $cms->getAllForWelcome(),
        ]);
    }
}
