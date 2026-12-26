<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuthenticatedSessionController
{
    public function create(): View
    {
        return view('auth.sign-in');
    }

    public function store(LoginRequest $request, AuthenticationService $auth): RedirectResponse
    {
        $auth->login($request, $request->validated('email'), $request->validated('password'));

        // No arbitrary intended redirect; dashboard dispatches from the authenticated role.
        $request->session()->forget('url.intended');

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request, AuthenticationService $auth): RedirectResponse
    {
        $auth->logout($request);

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }
}
