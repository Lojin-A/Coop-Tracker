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
        $this->middleware('guest')->except(['logout', 'showLoginForm']);
        $this->middleware('auth')->only('logout');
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
                     || str_starts_with($url, 'http://localhost:'));
    }

    private function sendBackWithToken($url)
    {
        $token = Auth::user()->createToken('web')->plainTextToken;
        $sep = str_contains($url, '?') ? '&' : '?';

        return redirect()->away($url . $sep . 'token=' . $token);
    }
}