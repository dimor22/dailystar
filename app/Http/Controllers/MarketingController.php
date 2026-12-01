<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class MarketingController extends Controller
{
    public function home(): View
    {
        return view('pages.marketing.home');
    }

    public function about(): View
    {
        return view('pages.marketing.about');
    }

    public function contact(): View
    {
        return view('pages.marketing.contact');
    }

    public function terms(): View
    {
        return view('pages.marketing.terms');
    }

    public function privacy(): View
    {
        return view('pages.marketing.privacy');
    }

    public function donate(): View
    {
        return view('pages.marketing.donate');
    }

    public function pricing(): View
    {
        return view('pages.marketing.pricing');
    }

}
