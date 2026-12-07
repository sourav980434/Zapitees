<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'Marketing';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('product_id')->relationship('product', 'title')->searchable()->required(),
            TextInput::make('author_name')->required(),
            Select::make('rating')->options([5 => '5 Stars', 4 => '4 Stars', 3 => '3 Stars', 2 => '2 Stars', 1 => '1 Star'])->default(5)->required(),
            Textarea::make('quote')->required()->columnSpanFull(),
            Textarea::make('admin_reply')->columnSpanFull(),
            Toggle::make('is_verified_buyer')->default(true),
            Toggle::make('is_approved')->default(true),
            Toggle::make('featured_on_home'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.title')->limit(28)->searchable(),
                TextColumn::make('author_name')->searchable(),
                TextColumn::make('rating')->badge(),
                ToggleColumn::make('is_approved')->label('Approved'),
                ToggleColumn::make('featured_on_home')->label('Home'),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageReviews::route('/')];
    }
}
