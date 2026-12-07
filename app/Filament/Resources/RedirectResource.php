<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RedirectResource\Pages;
use App\Models\Redirect;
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

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-top-right-on-square';

    protected static ?string $navigationGroup = 'System & Modules';

    protected static ?string $navigationLabel = '301 SEO Redirects';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('from_path')->required()->unique(ignoreRecord: true),
            TextInput::make('to_path')->required(),
            Select::make('status_code')->options([301 => '301 Permanent', 302 => '302 Temporary'])->default(301),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->searchable()->limit(42),
                TextColumn::make('to_path')->searchable()->limit(42),
                TextColumn::make('status_code')->badge(),
                TextColumn::make('hits')->sortable(),
                ToggleColumn::make('is_active'),
            ])
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRedirects::route('/')];
    }
}
