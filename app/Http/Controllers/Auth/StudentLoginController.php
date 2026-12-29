<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentLoginController extends Controller
{
    public function show(): View
    {
        return view('auth.student-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $attempted = Auth::guard('web')->attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'is_external' => false,
            'status' => UserStatus::Active->value,
        ], $request->boolean('remember'));

        if (! $attempted) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match an active student account.']);
        }

        $user = Auth::guard('web')->user();

        if (! $user || ! $user->hasRole(UserRole::Student->value, 'web')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Please use the Staff or Visitor portal for this account.']);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('student.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
