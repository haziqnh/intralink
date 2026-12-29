<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\ZeroTrust\RequestVisitorMagicLinkAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index(): View
    {
        return view('landing.index', [
            'universityName' => config('intralink.university_name'),
            'shortCode' => config('intralink.university_short_code'),
            'unitName' => config('intralink.unit_name'),
            'showDemoSwitcher' => (bool) config('intralink.demo_switcher') && ! app()->isProduction(),
        ]);
    }

    public function visitor(): View
    {
        return view('landing.visitor', [
            'universityName' => config('intralink.university_name'),
            'shortCode' => config('intralink.university_short_code'),
            'unitName' => config('intralink.unit_name'),
        ]);
    }

    public function requestMagicLink(Request $request, RequestVisitorMagicLinkAction $action): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191'],
        ]);

        $action->execute((string) $data['email'], $request->ip());

        // Anti-enumeration: identical message whether the email exists or not.
        return redirect()
            ->route('visitor')
            ->with('status', 'If that email is linked to an active verified company account, a fresh 15-minute signed login link has been sent. Please check your inbox (local demo: Mailpit at http://127.0.0.1:8025).');
    }
}
