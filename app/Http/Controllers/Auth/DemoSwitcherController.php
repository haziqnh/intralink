<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoSwitcherController extends Controller
{
    public function __invoke(Request $request, string $persona): RedirectResponse
    {
        $externalPersonas = [
            'chr_nadia' => 'nadia.hr@nusantaracloud.test',
            'chr_hafiz' => 'hafiz.hr@sinarcyber.test',
            'csv_daniel' => 'daniel.csv@nusantaracloud.test',
        ];

        // Confirmed Decision #4: External personas NEVER bypass OTP login.
        if (isset($externalPersonas[$persona])) {
            return redirect()
                ->route('visitor')
                ->with('status', sprintf(
                    'External Zero-Trust access for %s never uses a password or one-click bypass. Signed 15-minute magic link + Mailpit OTP dispatch is implemented in Phase 2.',
                    $externalPersonas[$persona]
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
