<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Core Details')
                ->columns(2)
                ->schema([
                    TextInput::make('title')->required()->maxLength(255),
                    TextInput::make('slug')->required()->unique(ignoreRecord: true),
                    TextInput::make('sku')->required(),
                    Select::make('fit')->options(['Oversized' => 'Oversized', 'Regular Fit' => 'Regular Fit', 'Polo' => 'Polo', 'Hoodie' => 'Hoodie'])->required(),
                    TextInput::make('regular_price')->label('MRP (INR)')->numeric()->required(),
                    TextInput::make('sale_price')->label('Sale Price (INR)')->numeric()->required(),
                    TextInput::make('discount_percent')->numeric()->default(0),
                    Select::make('badge')->options(['NEW' => 'NEW', 'Bestseller' => 'Bestseller', 'Limited' => 'Limited'])->nullable(),
                    Select::make('categories')->relationship('categories', 'name')->multiple()->preload(),
                    Select::make('collections')->relationship('collections', 'name')->multiple()->preload(),
                    TextInput::make('sort_order')->numeric()->default(100)->helperText('Lower number appears earlier in New Arrivals & Shop'),
                    Toggle::make('is_published')->default(true),
                ]),

            Section::make('Fabric, Story & Specifications')
                ->columns(2)
                ->schema([
                    TextInput::make('fabric')->default('100% Pure Combed Cotton'),
                    TextInput::make('gsm')->default('220 GSM'),
                    TextInput::make('neck')->default('Classic Round Neck'),
                    TextInput::make('hsn_code')->default('6109'),
                    Textarea::make('story')->label('Design Story')->rows(2)->columnSpanFull(),
                    Textarea::make('short_description')->rows(2)->columnSpanFull(),
                    RichEditor::make('description_html')->label('Full Description')->columnSpanFull(),
                ]),

            Section::make('Hanging Rack Display')
                ->description('Toggle ON to display this tee on the Dark Studio Hanging Rack. Saving automatically adds it to the Hanging Rack admin menu.')
                ->columns(1)
                ->schema([
                    Toggle::make('is_hanging_rack')
                        ->label('Show on Hanging Rack')
                        ->helperText('Turn ON to upload a custom transparent hanger photo. Turning OFF removes it from the Hanging Rack list.')
                        ->live(),
                    FileUpload::make('rack_image_webp')
                        ->label('Transparent Hanger Photo (Recommended Size: 600 × 800 px)')
                        ->helperText('Recommended Size: 600 × 800 px (3:4 Portrait) • Transparent PNG or WebP only. Original transparency is preserved with zero auto background-cropping.')
                        ->disk('public_root')
                        ->directory('media/uploads/temp')
                        ->acceptedFileTypes(['image/png', 'image/webp'])
                        ->imagePreviewHeight('180')
                        ->visible(fn (Get $get): bool => (bool) $get('is_hanging_rack'))
                        ->required(fn (Get $get): bool => (bool) $get('is_hanging_rack')),
                ]),

            Section::make('Product Video')
                ->schema([
                    TextInput::make('video_mp4')->label('Product Video Path (MP4)'),
                ]),

            Section::make('SEO Meta')
                ->columns(2)
                ->schema([
                    TextInput::make('meta_title')->maxLength(255),
                    Textarea::make('meta_description')->rows(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('images'))
            ->columns([
                ImageColumn::make('primary_thumb')
                    ->label('Photo')
                    ->getStateUsing(fn (Product $record): ?string => $record->primaryImage()?->webp_320)
                    ->disk('public_root')
                    ->square(),
                TextColumn::make('title')->searchable()->limit(40)->sortable(),
                TextColumn::make('fit')->badge(),
                TextColumn::make('sale_price')->money('INR')->sortable(),
                TextColumn::make('regular_price')->label('MRP')->money('INR'),
                IconColumn::make('is_hanging_rack')->boolean()->label('On Rack'),
                IconColumn::make('is_published')->boolean()->label('Live'),
                TextColumn::make('variants_count')->counts('variants')->label('Sizes'),
            ])
            ->filters([
                TernaryFilter::make('is_hanging_rack')->label('On Hanging Rack'),
                TernaryFilter::make('is_published')->label('Published'),
            ])
            ->actions([EditAction::make()])
            ->bulkActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\VariantsRelationManager::class,
            RelationManagers\ImagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
