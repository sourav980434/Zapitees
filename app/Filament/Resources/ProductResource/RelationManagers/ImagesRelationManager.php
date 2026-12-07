<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Services\MediaOptimizer;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    public function form(Form $form): Form
    {
        return $form->schema([
            FileUpload::make('upload_image')
                ->label('Upload / Replace Image (Auto-converts to WebP + AVIF)')
                ->disk('public_root')
                ->directory('media/uploads/temp')
                ->image()
                ->imageEditor()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(true)
                ->columnSpanFull(),
            TextInput::make('color')->placeholder('Match variant color name (e.g. Black, Red)'),
            Select::make('role')
                ->options(['main' => 'Main Card Photo', 'gallery' => 'Gallery Photo', 'variant' => 'Color Variant Photo'])
                ->default('gallery')
                ->required(),
            TextInput::make('sort_order')->numeric()->default(0),
            Toggle::make('is_primary')->label('Set as Primary Card Photo'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('webp_320')->disk('public_root')->label('Image')->square(),
                TextColumn::make('color')->default('All Colors'),
                TextColumn::make('role')->badge(),
                TextColumn::make('sort_order')->sortable(),
                ToggleColumn::make('is_primary')->label('Card Primary'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Upload Photo')
                    ->mutateFormDataUsing(fn (array $data): array => $this->optimizeUploadedMedia($data)),
            ])
            ->actions([
                EditAction::make()
                    ->mutateFormDataUsing(fn (array $data): array => $this->optimizeUploadedMedia($data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function optimizeUploadedMedia(array $data): array
    {
        $uploadedRel = $data['upload_image'] ?? null;
        unset($data['upload_image']);

        if (is_string($uploadedRel) && $uploadedRel !== '') {
            $owner = $this->getOwnerRecord();
            $slug = $owner->media_slug ?: $owner->slug;
            $encoded = app(MediaOptimizer::class)->processProductUpload($uploadedRel, $slug);
            if ($encoded) {
                $data = array_merge($data, $encoded);
            }
            @unlink(public_path(ltrim($uploadedRel, '/')));
        }

        return $data;
    }
}
