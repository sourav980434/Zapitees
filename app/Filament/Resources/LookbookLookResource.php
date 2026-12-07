<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LookbookLookResource\Pages;
use App\Models\LookbookLook;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class LookbookLookResource extends Resource
{
    protected static ?string $model = LookbookLook::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'Storefront CMS';

    protected static ?string $navigationLabel = 'Try the Look';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('title')->required(),
            Select::make('product_id')->relationship('product', 'title')->searchable()->required(),
            FileUpload::make('image_path')->disk('public_root')->directory('media/lookbook')->image()->required(),
            TextInput::make('hotspot_x')->label('Hotspot X (%)')->numeric()->default(50),
            TextInput::make('hotspot_y')->label('Hotspot Y (%)')->numeric()->default(45),
            TextInput::make('sort_order')->numeric()->default(1),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_path')->disk('public_root')->square(),
                TextColumn::make('title'),
                TextColumn::make('product.title')->limit(28),
                TextColumn::make('sort_order'),
                ToggleColumn::make('is_active'),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageLookbookLooks::route('/')];
    }
}
