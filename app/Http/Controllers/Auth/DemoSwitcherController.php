<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\ZeroTrust\IssueExternalMagicLinkAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CompanyContact;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoSwitcherController extends Controller
{
    public function __invoke(Request $request, string $persona, IssueExternalMagicLinkAction $issuer): RedirectResponse
    {
        $externalPersonas = [
            'chr_nadia' => ['email' => 'nadia.hr@nusantaracloud.test', 'role' => UserRole::CompanyHr],
            'chr_hafiz' => ['email' => 'hafiz.hr@sinarcyber.test', 'role' => UserRole::CompanyHr],
            'csv_daniel' => ['email' => 'daniel.csv@nusantaracloud.test', 'role' => UserRole::CompanySupervisor],
        ];

        // Confirmed Decision #4: Authentic Mailpit flow — NEVER bypass OTP login.
        if (isset($externalPersonas[$persona])) {
            $spec = $externalPersonas[$persona];
            $contact = CompanyContact::query()
                ->where('email', $spec['email'])
                ->where('is_active', true)
                ->firstOrFail();

            $issued = $issuer->execute(
                contact: $contact,
                roleScope: $spec['role'],
                actionScope: 'DEMO_PORTAL_ACCESS',
            );

            return redirect()
                ->route('visitor')
                ->with('status', sprintf(
                    'Fresh 15-minute signed magic link sent to %s! Open Mailpit (http://127.0.0.1:8025), click the link, and enter the 6-digit Email OTP (expires %s).',
                    $spec['email'],
                    $issued['token']->expires_at->timezone(config('intralink.display_timezone'))->format('H:i:s')
                ));
        }

        $internalPersonas = [
            'intra_admin' => ['email' => 'intra.admin@utn.test', 'redirect' => '/admin', 'role' => UserRole::IntraAdmin],
            'usv_razak' => ['email' => 'usv.razak@utn.test', 'redirect' => '/usv', 'role' => UserRole::UniversitySupervisor],
            'student_aiman' => ['email' => 'aiman.hakim@student.utn.test', 'redirect' => '/student/dashboard', 'role' => UserRole::Student],
            'student_nurul' => ['email' => 'nurul.izzah@student.utn.test', 'redirect' => '/student/dashboard', 'role' => UserRole::Student],
            'student_chong' => ['email' => 'chong.weiming@student.utn.test', 'redirect' => '/student/dashboard', 'role' => UserRole::Student],
            'student_kavitha' => ['email' => 'kavitha.subra@student.utn.test', 'redirect' => '/student/dashboard', 'role' => UserRole::Student],
        ];

        if (! isset($internalPersonas[$persona])) {
            abort(404);
        }

        $target = $internalPersonas[$persona];
        $user = User::query()->where('email', $target['email'])->where('is_external', false)->firstOrFail();

        if (! $user->hasRole($target['role']->value, 'web')) {
            abort(403);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->to($target['redirect']);
    }
}
