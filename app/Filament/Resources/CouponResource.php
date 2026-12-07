<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Marketing';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('code')->required()->unique(ignoreRecord: true)->extraInputAttributes(['class' => 'uppercase']),
            Select::make('type')->options(['percent' => 'Percentage %', 'fixed' => 'Fixed INR', 'free_shipping' => 'Free Shipping'])->required(),
            TextInput::make('value')->numeric()->required(),
            TextInput::make('min_cart_total')->numeric()->default(0),
            TextInput::make('max_discount')->numeric(),
            TextInput::make('usage_limit')->numeric(),
            DateTimePicker::make('starts_at'),
            DateTimePicker::make('ends_at'),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->badge(),
                TextColumn::make('type'),
                TextColumn::make('value'),
                TextColumn::make('used_count')->label('Used'),
                ToggleColumn::make('is_active'),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCoupons::route('/')];
    }
}
