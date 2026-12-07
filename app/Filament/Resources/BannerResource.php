<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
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

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Storefront CMS';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('slot')->options(['hero' => 'Hero Slider', 'announcement' => 'Announcement Bar', 'collection_promo' => 'Collection Promo'])->required(),
            TextInput::make('eyebrow')
                ->label('Eyebrow / Announcement Icon')
                ->helperText('For Announcement Bar: optional Material icon name (e.g. local_shipping, bolt, verified, local_offer). Leave blank for smart auto-icon.'),
            TextInput::make('title_main')->label('Main Headline / Announcement Text')->required(),
            TextInput::make('title_script'),
            TextInput::make('subtitle'),
            TextInput::make('cta_text'),
            TextInput::make('cta_url'),
            FileUpload::make('desktop_image')
                ->label('Desktop Banner Image')
                ->disk('public_root')
                ->directory('media/banners')
                ->image()
                ->imageEditor(),
            FileUpload::make('mobile_image')
                ->label('Mobile Banner Image (Optional)')
                ->disk('public_root')
                ->directory('media/banners')
                ->image(),
            TextInput::make('sort_order')->numeric()->default(1),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('slot')
            ->columns([
                ImageColumn::make('desktop_image')->disk('public_root')->square(),
                TextColumn::make('slot')->badge(),
                TextColumn::make('title_main')->limit(36),
                TextColumn::make('sort_order')->sortable(),
                ToggleColumn::make('is_active'),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBanners::route('/')];
    }
}
