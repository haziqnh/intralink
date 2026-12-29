<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserActive
{
    public function handle(Request $request, Closure $next, string $guard = 'web'): Response
    {
        $user = Auth::guard($guard)->user();

        if ($user === null) {
            return redirect()->to($guard === 'external' ? '/visitor' : '/student/login');
        }

        if ($user->status !== UserStatus::Active || $user->trashed()) {
            Auth::guard($guard)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to('/')->withErrors(['email' => 'Your account is inactive or suspended. Please contact Unit INTRA.']);
        }

        return $next($request);
    }
}
