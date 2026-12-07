<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CollectionResource\Pages;
use App\Models\Collection;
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

class CollectionResource extends Resource
{
    protected static ?string $model = Collection::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required(),
            TextInput::make('slug')->required()->unique(ignoreRecord: true),
            TextInput::make('eyebrow'),
            TextInput::make('subtitle')->columnSpanFull(),
            FileUpload::make('banner_image_path')
                ->label('3D Coverflow Slide Image')
                ->disk('public_root')
                ->directory('media/collections')
                ->image()
                ->imageEditor(),
            FileUpload::make('promo_poster_path')
                ->label('Curated Strip & Collection Poster Image')
                ->disk('public_root')
                ->directory('media/collections')
                ->image()
                ->imageEditor(),
            Select::make('products')->relationship('products', 'title')->multiple()->preload()->columnSpanFull(),
            TextInput::make('sort_order')->numeric()->default(0),
            Toggle::make('is_featured_coverflow')->label('Show in 3D Coverflow'),
            Toggle::make('is_curated_strip')->label('Show in Curated Strip'),
            Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('banner_image_path')->disk('public_root')->label('3D Card')->square(),
                ImageColumn::make('promo_poster_path')->disk('public_root')->label('Curated Strip')->square(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('products_count')->counts('products')->label('Items'),
                ToggleColumn::make('is_featured_coverflow')->label('Coverflow'),
                ToggleColumn::make('is_curated_strip')->label('Curated'),
                ToggleColumn::make('is_active'),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCollections::route('/')];
    }
}
