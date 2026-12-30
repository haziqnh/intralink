<?php

declare(strict_types=1);

namespace App\Http\Controllers\External;

use App\Actions\ZeroTrust\ClickMagicLinkAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class MagicLinkController extends Controller
{
    public function click(Request $request, string $uuid, ClickMagicLinkAction $action): RedirectResponse
    {
        $rawToken = (string) $request->query('token', '');

        if ($rawToken === '') {
            return redirect()
                ->route('external.link-invalid')
                ->with('status', 'Missing access token parameter.');
        }

        try {
            $challenge = $action->execute(
                uuid: $uuid,
                rawToken: $rawToken,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );

            return redirect()->route('external.otp.show', ['challenge' => $challenge->uuid]);
        } catch (Throwable $e) {
            return redirect()
                ->route('external.link-invalid')
                ->with('status', $e->getMessage());
        }
    }
}
