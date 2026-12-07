<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('size')->options(['S' => 'S', 'M' => 'M', 'L' => 'L', 'XL' => 'XL', 'XXL' => 'XXL'])->required(),
            TextInput::make('color')->required()->default('Black'),
            ColorPicker::make('color_hex')->default('#111111'),
            TextInput::make('sku')->required(),
            TextInput::make('regular_price')->numeric()->required(),
            TextInput::make('sale_price')->numeric()->required(),
            TextInput::make('stock_qty')->numeric()->default(25)->required(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('size')->badge(),
                ColorColumn::make('color_hex')->label('Swatch'),
                TextColumn::make('color'),
                TextColumn::make('sku'),
                TextColumn::make('sale_price')->money('INR'),
                TextColumn::make('stock_qty')->sortable(),
                ToggleColumn::make('is_active'),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }
}
