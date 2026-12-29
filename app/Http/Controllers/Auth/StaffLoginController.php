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

class StaffLoginController extends Controller
{
    public function show(): View
    {
        return view('auth.staff-login');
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
                ->withErrors(['email' => 'These credentials do not match an active staff account.']);
        }

        $user = Auth::guard('web')->user();

        if (! $user) {
            return back()->withErrors(['email' => 'Authentication failed.']);
        }

        if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->saveQuietly();

            return redirect()->intended('/admin');
        }

        if ($user->hasRole(UserRole::UniversitySupervisor->value, 'web')) {
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->saveQuietly();

            return redirect()->intended('/usv');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Please use the Student or Visitor portal for this account.']);
    }
}
