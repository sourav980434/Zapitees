<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReturnRequestResource\Pages;
use App\Models\ReturnRequest;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReturnRequestResource extends Resource
{
    protected static ?string $model = ReturnRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?string $navigationGroup = 'Sales & Fulfilment';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('rma_number')->disabled(),
            Select::make('status')->options([
                'requested' => 'Requested',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                'picked_up' => 'Picked Up',
                'completed' => 'Completed',
            ])->required(),
            TextInput::make('reverse_fee')->numeric(),
            TextInput::make('refund_amount')->numeric(),
            Textarea::make('admin_notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('rma_number')->searchable()->weight('bold'),
                TextColumn::make('order.order_number')->label('Order')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('reason')->limit(30),
                TextColumn::make('refund_amount')->money('INR'),
                TextColumn::make('status')->badge(),
            ])
            ->actions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageReturnRequests::route('/')];
    }
}
