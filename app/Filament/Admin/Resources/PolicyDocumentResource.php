<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Enums\PolicyDocumentStatus;
use App\Filament\Admin\Resources\PolicyDocumentResource\Pages\ManagePolicyDocuments;
use App\Jobs\EmbedPolicyDocumentJob;
use App\Models\PolicyDocument;
use App\Services\AI\PolicyRagService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PolicyDocumentResource extends Resource
{
    protected static ?string $model = PolicyDocument::class;

    protected static ?string $navigationLabel = 'Policy RAG Knowledge Base';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(200),
            TextInput::make('category')->default('FAQ')->required()->maxLength(60),
            TextInput::make('version')->default('1.0')->required()->maxLength(20),
            Select::make('source_type')
                ->options([
                    'FAQ_ENTRY' => 'FAQ Entry',
                    'UPLOADED_MD' => 'Markdown Text',
                    'UPLOADED_TXT' => 'Plain Text',
                ])
                ->default('FAQ_ENTRY')
                ->required(),
            Select::make('status')
                ->options(collect(PolicyDocumentStatus::cases())->mapWithKeys(fn (PolicyDocumentStatus $s) => [$s->value => $s->value]))
                ->default(PolicyDocumentStatus::EmbeddingPending->value)
                ->required(),
            Textarea::make('raw_content')->label('Policy / FAQ Content (Markdown supported)')->rows(12)->required()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->wrap(),
                TextColumn::make('category')->badge(),
                TextColumn::make('source_type')->badge()->color('gray'),
                TextColumn::make('chunk_count')->label('Chunks'),
                TextColumn::make('status')->badge()
                    ->color(fn (PolicyDocumentStatus $state): string => match ($state) {
                        PolicyDocumentStatus::Active => 'success',
                        PolicyDocumentStatus::EmbeddingPending => 'warning',
                        PolicyDocumentStatus::EmbeddingFailed => 'danger',
                        PolicyDocumentStatus::Archived => 'gray',
                    }),
                TextColumn::make('last_indexed_at')->dateTime('d M Y, H:i')->placeholder('Not embedded'),
            ])
            ->recordActions([
                Action::make('reembed')
                    ->label('Re-chunk & Embed')
                    ->icon(Heroicon::ArrowPath)
                    ->color('info')
                    ->action(function (PolicyDocument $record): void {
                        EmbedPolicyDocumentJob::dispatch($record->id, true);
                        PolicyRagService::invalidateVectorCache();
                        Notification::make()->title('Re-embedding job queued (database queue)')->success()->send();
                    }),
                Action::make('toggle_archive')
                    ->label(fn (PolicyDocument $record): string => $record->status === PolicyDocumentStatus::Archived ? 'Activate' : 'Archive')
                    ->color('warning')
                    ->action(function (PolicyDocument $record): void {
                        $next = $record->status === PolicyDocumentStatus::Archived ? PolicyDocumentStatus::Active : PolicyDocumentStatus::Archived;
                        $record->forceFill(['status' => $next])->save();
                        PolicyRagService::invalidateVectorCache();
                        Notification::make()->title("Document set to {$next->value}")->success()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePolicyDocuments::route('/'),
        ];
    }
}
