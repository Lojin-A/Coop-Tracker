<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    // After login every role lands on the Dashboard service (Shahad's), which shows
    // the right dashboard for the role. It goes through /login so the dashboard
    // receives a token (the user is already logged in, so no form is shown).
    public function index()
    {
        return redirect('/login?redirect=' . urlencode(config('services.coop.dashboard_url') . '/auth/callback?lang=' . app()->getLocale()));
    }
}