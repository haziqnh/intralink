<?php

declare(strict_types=1);

namespace App\Filament\Supervisor\Resources;

use App\Actions\Evaluations\RequestEvaluationAmendmentAction;
use App\Actions\Evaluations\SubmitEvaluationAction;
use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\EvaluationStatus;
use App\Enums\OtpPurpose;
use App\Filament\Supervisor\Resources\SuperviseeEvaluationResource\Pages\ManageSuperviseeEvaluations;
use App\Models\Evaluation;
use App\Models\EvaluationRubric;
use App\Services\ZeroTrust\ExternalSessionContext;
use App\Services\ZeroTrust\PendingStepUpActionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class SuperviseeEvaluationResource extends Resource
{
    protected static ?string $model = Evaluation::class;

    protected static ?string $navigationLabel = 'Evaluations (Eval 1 & 2)';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    public static function getEloquentQuery(): Builder
    {
        $contactId = app(ExternalSessionContext::class)->contactId();

        return parent::getEloquentQuery()
            ->whereHas('placement', fn (Builder $q) => $q->where('csv_contact_id', $contactId ?? 0));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('placement.studentProfile.user.name')->label('Student')->searchable(),
                TextColumn::make('eval_type')->badge(),
                TextColumn::make('status')->badge()
                    ->color(fn (EvaluationStatus $state): string => match ($state) {
                        EvaluationStatus::SubmittedLocked, EvaluationStatus::ResubmittedLocked => 'success',
                        EvaluationStatus::UnlockedForRevision, EvaluationStatus::AmendmentRequested => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('total_score')->label('Score / 100')->placeholder('-'),
                TextColumn::make('revision_count')->label('Revisions'),
                TextColumn::make('unlocked_until')->dateTime('d M Y, H:i')->placeholder('-'),
            ])
            ->recordActions([
                Action::make('submit_eval')
                    ->label('Score & Submit')
                    ->color('success')
                    ->icon(Heroicon::CheckBadge)
                    ->visible(fn (Evaluation $record): bool => $record->isEditableByCsv())
                    ->schema(function (Evaluation $record): array {
                        $rubrics = EvaluationRubric::query()
                            ->where('eval_type', $record->eval_type->value)
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->get();

                        $fields = [];
                        foreach ($rubrics as $rubric) {
                            $fields[] = TextInput::make("score_{$rubric->id}")
                                ->label("[Section {$rubric->section_code}] {$rubric->criterion_label} (0–{$rubric->max_score}, {$rubric->weight_percent}%)")
                                ->numeric()
                                ->minValue(0)
                                ->maxValue((float) $rubric->max_score)
                                ->default(4)
                                ->required();
                        }
                        $fields[] = Textarea::make('supervisor_remark')->label('Evaluation Comment — Company Supervisor Remark')->required()->default($record->supervisor_remark);
                        $fields[] = Textarea::make('recommendation_improvement')->label('Recommendation for Improvement')->required()->default($record->recommendation_improvement);

                        return $fields;
                    })
                    ->action(function (Evaluation $record, array $data, SubmitEvaluationAction $submitAction, VerifyStepUpOtpAction $stepUp, ExternalSessionContext $context, PendingStepUpActionService $pendingActions): void {
                        $scores = [];
                        foreach ($data as $key => $val) {
                            if (str_starts_with($key, 'score_')) {
                                $rubricId = (int) substr($key, 6);
                                $scores[$rubricId] = ['score' => (float) $val];
                            }
                        }

                        $session = $context->session();
                        if (! $session || ! $stepUp->hasValidStepUp($session, OtpPurpose::StepUpEvaluation)) {
                            $pendingActions->store(
                                purpose: OtpPurpose::StepUpEvaluation,
                                type: 'evaluation_submit',
                                payload: [
                                    'evaluation_id' => $record->id,
                                    'scores' => $scores,
                                    'supervisor_remark' => (string) $data['supervisor_remark'],
                                    'recommendation_improvement' => (string) $data['recommendation_improvement'],
                                ],
                                returnTo: '/supervisor/supervisee-evaluations',
                                summary: "Submit & lock {$record->eval_type->value} for {$record->placement->studentProfile->user->name}",
                            );

                            redirect()->route('external.step-up.show', [
                                'purpose' => OtpPurpose::StepUpEvaluation->value,
                                'return_to' => '/supervisor/supervisee-evaluations',
                            ]);

                            return;
                        }

                        try {
                            $submitAction->execute($record, auth('external')->user(), $session, $scores, $data['supervisor_remark'], $data['recommendation_improvement']);
                            Notification::make()->title('Evaluation submitted & permanently locked')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Submission failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('request_amendment')
                    ->label('Request Unlock / Amendment')
                    ->color('warning')
                    ->icon(Heroicon::LockOpen)
                    ->visible(fn (Evaluation $record): bool => $record->status->isLocked() && $record->status !== EvaluationStatus::AmendmentRequested)
                    ->schema([
                        Textarea::make('justification_reason')->label('Justification Reason (min 20 chars)')->required()->minLength(20),
                    ])
                    ->action(function (Evaluation $record, array $data, RequestEvaluationAmendmentAction $amendmentAction, VerifyStepUpOtpAction $stepUp, ExternalSessionContext $context, PendingStepUpActionService $pendingActions): void {
                        $session = $context->session();
                        if (! $session || ! $stepUp->hasValidStepUp($session, OtpPurpose::StepUpAmendment)) {
                            $pendingActions->store(
                                purpose: OtpPurpose::StepUpAmendment,
                                type: 'evaluation_amendment',
                                payload: [
                                    'evaluation_id' => $record->id,
                                    'justification_reason' => (string) $data['justification_reason'],
                                ],
                                returnTo: '/supervisor/supervisee-evaluations',
                                summary: "Request unlock/amendment for {$record->eval_type->value} ({$record->placement->studentProfile->user->name})",
                            );

                            redirect()->route('external.step-up.show', [
                                'purpose' => OtpPurpose::StepUpAmendment->value,
                                'return_to' => '/supervisor/supervisee-evaluations',
                            ]);

                            return;
                        }

                        try {
                            $amendmentAction->execute($record, auth('external')->user(), $session, $data['justification_reason']);
                            Notification::make()->title('Amendment request submitted to Unit INTRA')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Request failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSuperviseeEvaluations::route('/')];
    }
}
