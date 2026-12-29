<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Enums\EvaluationType;
use App\Filament\Admin\Resources\EvaluationRubricResource\Pages\ManageEvaluationRubrics;
use App\Models\EvaluationRubric;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EvaluationRubricResource extends Resource
{
    protected static ?string $model = EvaluationRubric::class;

    protected static ?string $navigationLabel = 'Evaluation Rubrics';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AdjustmentsVertical;

    protected static ?int $navigationSort = 13;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('eval_type')->options([EvaluationType::Eval1->value => 'EVAL_1', EvaluationType::Eval2->value => 'EVAL_2'])->required(),
            Select::make('section_code')->options(['A' => 'Section A', 'B' => 'Section B', 'C' => 'Section C'])->required(),
            TextInput::make('section_title')->required()->maxLength(120),
            TextInput::make('criterion_code')->required()->maxLength(30),
            TextInput::make('criterion_label')->required()->maxLength(160),
            TextInput::make('max_score')->numeric()->default(5)->required(),
            TextInput::make('weight_percent')->numeric()->required(),
            TextInput::make('sort_order')->numeric()->default(1)->required(),
            Toggle::make('is_active')->default(true),
            Textarea::make('description')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('eval_type')->badge(),
                TextColumn::make('section_code')->label('Sec')->badge(),
                TextColumn::make('criterion_code'),
                TextColumn::make('criterion_label')->wrap(),
                TextColumn::make('weight_percent')->suffix('%'),
                TextColumn::make('max_score'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEvaluationRubrics::route('/')];
    }
}
