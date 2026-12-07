<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SizeChartResource\Pages;
use App\Models\SizeChart;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SizeChartResource extends Resource
{
    protected static ?string $model = SizeChart::class;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('fit_type')->options(['Oversized Unisex' => 'Oversized Unisex', 'Regular Fit' => 'Regular Fit'])->required(),
            Select::make('size')->options(['S' => 'S', 'M' => 'M', 'L' => 'L', 'XL' => 'XL', 'XXL' => 'XXL'])->required(),
            TextInput::make('chest_in')->label('Chest (Inches)')->numeric(),
            TextInput::make('length_in')->label('Length (Inches)')->numeric(),
            TextInput::make('shoulder_in')->label('Shoulder (Inches)')->numeric(),
            TextInput::make('sort_order')->numeric()->default(1),
            TextInput::make('notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fit_type')
            ->columns([
                TextColumn::make('fit_type')->badge()->sortable(),
                TextColumn::make('size')->badge(),
                TextColumn::make('chest_in')->suffix('"'),
                TextColumn::make('length_in')->suffix('"'),
                TextColumn::make('notes')->limit(40),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSizeCharts::route('/')];
    }
}
