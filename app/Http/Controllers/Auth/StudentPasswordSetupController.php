<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class StudentPasswordSetupController extends Controller
{
    public function show(Request $request, string $token): View
    {
        return view('auth.student-set-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(Request $request, HashChainedAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $email = strtolower(trim($data['email']));

        $targetUser = User::query()
            ->where('email', $email)
            ->where('is_external', false)
            ->where('status', UserStatus::Active->value)
            ->first();

        if (! $targetUser || ! $targetUser->hasRole(UserRole::Student->value, 'web')) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid or expired password setup link.']);
        }

        $status = Password::broker('users')->reset(
            [
                'email' => $email,
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'] ?? $data['password'],
                'token' => $data['token'],
            ],
            function (User $user, string $password) use ($audit): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                $audit->record(
                    eventType: 'student.password_set',
                    subjectType: 'User',
                    subjectId: $user->id,
                    after: ['email' => $user->email],
                    actor: $user,
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This password setup link is invalid or has expired. Please ask Unit INTRA to resend it.']);
        }

        return redirect()
            ->route('student.login')
            ->with('status', 'Your password has been set! You can now sign in with your student email and new password.');
    }
}
