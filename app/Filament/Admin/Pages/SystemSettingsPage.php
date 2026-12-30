<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\SystemSetting;
use App\Services\Audit\HashChainedAuditService;
use App\Services\Recommender\FitScoreCalculator;
use App\Services\Recommender\RecommendationCacheService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Throwable;

class SystemSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Cog6Tooth;

    protected static ?string $navigationLabel = 'System Settings';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.admin.pages.system-settings-page';

    public int $programme = 25;

    public int $skills_exact = 20;

    public int $cgpa = 15;

    public int $semantic = 15;

    public int $alumni = 15;

    public int $location_mode = 10;

    public int $pic_cooldown_hours = 24;

    public int $pic_max_reminders = 3;

    public function mount(): void
    {
        $weights = SystemSetting::getValue('recommender.weights', config('intralink.defaults.recommender_weights'));
        $this->programme = (int) ($weights['programme'] ?? 25);
        $this->skills_exact = (int) ($weights['skills_exact'] ?? 20);
        $this->cgpa = (int) ($weights['cgpa'] ?? 15);
        $this->semantic = (int) ($weights['semantic'] ?? 15);
        $this->alumni = (int) ($weights['alumni'] ?? 15);
        $this->location_mode = (int) ($weights['location_mode'] ?? 10);

        $notifyPolicy = SystemSetting::getValue('applications.pic_notify_policy', config('intralink.defaults.pic_notify_policy'));
        $this->pic_cooldown_hours = max(1, (int) ($notifyPolicy['cooldown_hours'] ?? 24));
        $this->pic_max_reminders = max(1, (int) ($notifyPolicy['max_reminders'] ?? 3));
    }

    public function saveWeights(HashChainedAuditService $audit): void
    {
        $newWeights = [
            'programme' => (int) $this->programme,
            'skills_exact' => (int) $this->skills_exact,
            'cgpa' => (int) $this->cgpa,
            'semantic' => (int) $this->semantic,
            'alumni' => (int) $this->alumni,
            'location_mode' => (int) $this->location_mode,
        ];

        try {
            FitScoreCalculator::validateWeights($newWeights);
        } catch (Throwable $e) {
            Notification::make()->title('Invalid Weights')->body($e->getMessage())->danger()->send();

            return;
        }

        $old = SystemSetting::getValue('recommender.weights');
        SystemSetting::query()->updateOrCreate(
            ['setting_key' => 'recommender.weights'],
            [
                'setting_group' => 'recommender',
                'value' => $newWeights,
                'description' => 'Smart Internship Recommender Fit Score factor weights (must sum to 100).',
                'updated_by' => auth('web')->id(),
            ]
        );

        RecommendationCacheService::invalidateAll();

        $audit->record(
            eventType: 'settings.recommender_weights_updated',
            subjectType: 'SystemSetting',
            subjectId: null,
            before: is_array($old) ? $old : null,
            after: $newWeights,
            actor: auth('web')->user(),
        );

        Notification::make()->title('Recommender weights updated & cache cleared')->success()->send();
    }

    public function savePicNotifyPolicy(HashChainedAuditService $audit): void
    {
        $cooldown = (int) $this->pic_cooldown_hours;
        $maxReminders = (int) $this->pic_max_reminders;

        if ($cooldown < 1 || $cooldown > 720 || $maxReminders < 1 || $maxReminders > 20) {
            Notification::make()
                ->title('Invalid Notify PIC Policy')
                ->body('Cooldown must be 1–720 hours and max reminders must be 1–20.')
                ->danger()
                ->send();

            return;
        }

        $old = SystemSetting::getValue('applications.pic_notify_policy');
        $newPolicy = [
            'cooldown_hours' => $cooldown,
            'max_reminders' => $maxReminders,
        ];

        SystemSetting::query()->updateOrCreate(
            ['setting_key' => 'applications.pic_notify_policy'],
            [
                'setting_group' => 'applications',
                'value' => $newPolicy,
                'description' => 'Cooldown duration (hours) and maximum reminder cap for Student "Notify PIC" emails.',
                'updated_by' => auth('web')->id(),
            ]
        );

        $audit->record(
            eventType: 'settings.pic_notify_policy_updated',
            subjectType: 'SystemSetting',
            subjectId: null,
            before: is_array($old) ? $old : null,
            after: $newPolicy,
            actor: auth('web')->user(),
        );

        Notification::make()->title('Application PIC reminder cooldown updated')->success()->send();
    }
}
