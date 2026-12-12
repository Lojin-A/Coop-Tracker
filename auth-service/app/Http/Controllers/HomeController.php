<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    // After login every role lands on the Dashboard service (Shahad's), which shows
    // the right dashboard for the role. It goes through /login so the dashboard
    // receives a token (the user is already logged in, so no form is shown).
    public function index()
    {
        return redirect('/login?redirect=' . urlencode('http://127.0.0.1:8000/auth/callback'));
    }
}