<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest')->except(['logout', 'showLoginForm', 'logoutFromService']);
        $this->middleware('auth')->only('logout');
    }

    // Logout for the other services (attendance, dashboard, ...).
    // They cannot clear this service's session cookie themselves, so they send
    // the browser here: GET /logout?redirect=http://127.0.0.1:8002/...
    // Without this, the login page sees the old session and sends the user
    // straight back with a new token, so logout looks like it does nothing.
    public function logoutFromService(Request $request)
    {
        if (Auth::check()) {
            Auth::user()->tokens()->delete();   // revoke all Sanctum tokens
            Auth::logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

            $final = $this->allowedRedirect($request->redirect)
            ? route('login', ['redirect' => $request->redirect])
            : route('login');

        return redirect()->away($this->logoutChain($final));
    }

    // Our own logout (POST form in the panel): also revoke the Sanctum tokens
    protected function loggedOut(Request $request)
    {
        return redirect()->away($this->logoutChain(route('login')));
    }

    public function logout(Request $request)
    {
        $request->user()?->tokens()->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->loggedOut($request);
    }

    public function showLoginForm(Request $request)
    {
        if (Auth::check()) {
            if ($this->allowedRedirect($request->redirect)) {
                return $this->sendBackWithToken($request->redirect);
            }
            return redirect($this->redirectTo);
        }

        return view('auth.login');
    }

    protected function authenticated(Request $request, $user)
    {
        if ($this->allowedRedirect($request->redirect)) {
            return $this->sendBackWithToken($request->redirect);
        }
    }

        private function allowedRedirect($url)
    {
        return $url && (str_starts_with($url, 'http://127.0.0.1:')
                     || str_starts_with($url, 'http://localhost:')
                     || str_starts_with($url, 'http://192.168.')
                     || str_starts_with($url, 'http://10.'));
    }

    private function sendBackWithToken($url)
    {
        $token = Auth::user()->createToken('web')->plainTextToken;
        $sep = str_contains($url, '?') ? '&' : '?';

        // Also send the language the user chose on our login page. If the link already has
        // a lang (from the other service), this one comes last, and PHP keeps the last value.
        return redirect()->away($url . $sep . 'lang=' . app()->getLocale() . '&token=' . $token);
    }
        // Logout chain: send the browser through each teammate's /logout-local,
    // each one clears its own session, and the last one returns to our login page
    private function logoutChain(string $finalUrl): string
    {
        $url = $finalUrl;
        foreach (['reports_url', 'attendance_url', 'dashboard_url'] as $key) {
            $url = config('services.coop.' . $key) . '/logout-local?next=' . urlencode($url);
        }
        return $url;
    }
}