<?php

declare(strict_types=1);

namespace App\Actions\Students;

use App\Mail\StudentSetPasswordMail;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendStudentPasswordSetupAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(StudentProfile $studentProfile, ?User $actor = null, bool $recordAudit = true): void
    {
        $studentProfile->loadMissing(['user', 'programme', 'semester']);
        $user = $studentProfile->user;

        $token = Password::broker('users')->createToken($user);
        $setupUrl = route('student.password.setup', [
            'token' => $token,
            'email' => $user->email,
        ]);
        $expireMinutes = (int) config('auth.passwords.users.expire', 60);

        Mail::to($user->email)->send(new StudentSetPasswordMail(
            user: $user,
            studentProfile: $studentProfile,
            setupUrl: $setupUrl,
            expireMinutes: $expireMinutes,
        ));

        if ($recordAudit) {
            $this->audit->record(
                eventType: 'student.password_setup_sent',
                subjectType: 'StudentProfile',
                subjectId: $studentProfile->id,
                after: [
                    'student_id_no' => $studentProfile->student_id_no,
                    'email' => $user->email,
                ],
                actor: $actor,
            );
        }
    }
}
