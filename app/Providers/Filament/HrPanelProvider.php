<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Enums\UserRole;
use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\EnforceExternalZeroTrustSession;
use App\Http\Middleware\EnsureExternalCompanyScope;
use App\Http\Middleware\EnsureUserActive;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class HrPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('hr')
            ->path('hr')
            ->authGuard('external')
            ->login(null)
            ->brandName('INTRALink — Company HR [CHR]')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Hr/Resources'), for: 'App\\Filament\\Hr\\Resources')
            ->pages([
                Dashboard::class,
            ])
            ->navigationItems([
                NavigationItem::make('Switch to Supervisor [CSV]')
                    ->url(fn (): string => url('/supervisor'))
                    ->icon(Heroicon::ArrowsRightLeft)
                    ->sort(99)
                    ->visible(function (): bool {
                        $user = auth('external')->user();

                        return $user !== null
                            && $user->hasRole(UserRole::CompanyHr->value, 'external')
                            && $user->hasRole(UserRole::CompanySupervisor->value, 'external');
                    }),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                ApplySecurityHeaders::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureUserActive::class.':external',
                EnforceExternalZeroTrustSession::class,
                EnsureExternalCompanyScope::class,
            ]);
    }
}
