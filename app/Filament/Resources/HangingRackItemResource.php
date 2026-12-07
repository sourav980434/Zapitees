<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HangingRackItemResource\Pages;
use App\Models\HangingRackItem;
use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class HangingRackItemResource extends Resource
{
    protected static ?string $model = HangingRackItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Storefront CMS';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Hanging Rack';

    protected static ?string $pluralModelLabel = 'Hanging Rack Items';

    protected static ?string $modelLabel = 'Hanging Rack Item';

    protected static ?string $slug = 'hanging-rack';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('product_id')
                ->label('Connected Product (Optional)')
                ->relationship('product', 'title')
                ->searchable()
                ->preload()
                ->nullable()
                ->live()
                ->helperText('Leave blank to keep unlinked, or connect to a Zapitees product.'),

            TextInput::make('title')
                ->label('Display Title')
                ->placeholder('Auto-filled from selected product if left empty')
                ->required(fn (Get $get): bool => ! (bool) $get('product_id'))
                ->maxLength(180),

            FileUpload::make('rack_image_webp')
                ->label('Transparent Hanger Photo (600 × 800 px Recommended)')
                ->helperText('Recommended Size: 600 × 800 px (3:4 Portrait) • Transparent PNG or WebP only. Original transparency is preserved with zero auto background-cropping.')
                ->disk('public_root')
                ->directory('media/uploads/temp')
                ->acceptedFileTypes(['image/png', 'image/webp'])
                ->imagePreviewHeight('180')
                ->required()
                ->columnSpanFull(),

            TextInput::make('sort_order')
                ->label('Display Order')
                ->numeric()
                ->default(100),

            Toggle::make('is_active')
                ->label('Active on Homepage Hanging Rack')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('rack_image_webp')
                    ->label('Hanger Photo')
                    ->disk('public_root')
                    ->square(),

                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->limit(38)
                    ->sortable(),

                TextColumn::make('connection_status')
                    ->label('Connected Product')
                    ->getStateUsing(fn (HangingRackItem $record): string => $record->product?->title ?? 'Unlinked (Old Cutout)')
                    ->badge()
                    ->color(fn (HangingRackItem $record): string => $record->product_id ? 'success' : 'warning')
                    ->limit(32),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->filters([
                TernaryFilter::make('product_id')
                    ->label('Product Connection')
                    ->nullable()
                    ->trueLabel('Connected to Product')
                    ->falseLabel('Unlinked Old Cutouts'),

                TernaryFilter::make('is_active')
                    ->label('Active on Homepage'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add Hanger Item'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Removing this item deletes only its Hanging Rack entry (Catalog products are never deleted).'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('Removing selected items deletes only their Hanging Rack entries (Catalog products remain untouched).'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageHangingRackItems::route('/')];
    }
}
