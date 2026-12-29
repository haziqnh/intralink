<?php

declare(strict_types=1);

namespace App\Actions\Briefings;

use App\Models\BriefingAttendance;
use App\Models\BriefingSession;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;

class RecordBriefingAttendanceAction
{
    public function execute(BriefingSession $session, StudentProfile $student, ?string $ipAddress = null): BriefingAttendance
    {
        return DB::transaction(function () use ($session, $student, $ipAddress): BriefingAttendance {
            $attendance = BriefingAttendance::query()->firstOrCreate(
                [
                    'briefing_session_id' => $session->id,
                    'student_profile_id' => $student->id,
                ],
                [
                    'status' => 'ATTEND',
                    'timed_in_at' => now(),
                    'ip_address' => $ipAddress,
                ]
            );

            if (! $student->briefing_attended) {
                $student->forceFill(['briefing_attended' => true])->save();
            }

            return $attendance;
        });
    }
}
