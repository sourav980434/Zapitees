<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Sales & Fulfilment';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('order_number')->disabled(),
            TextInput::make('customer_name')->required(),
            TextInput::make('customer_phone')->required(),
            TextInput::make('customer_email')->email(),
            Select::make('status')->options([
                'pending_payment' => 'Pending Payment',
                'paid' => 'Paid',
                'processing' => 'Processing',
                'packed' => 'Packed',
                'shipped' => 'Shipped',
                'out_for_delivery' => 'Out for Delivery',
                'delivered' => 'Delivered',
                'cancelled' => 'Cancelled',
                'rto' => 'RTO',
                'returned' => 'Returned',
                'refunded' => 'Refunded',
            ])->required(),
            Select::make('payment_status')->options(['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded']),
            TextInput::make('courier_name')->placeholder('Shiprocket / Delhivery / Bluedart'),
            TextInput::make('awb_code')->label('AWB Tracking Number'),
            TextInput::make('tracking_url')->url(),
            Textarea::make('notes')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')->searchable()->sortable()->weight('bold'),
                TextColumn::make('customer_name')->searchable(),
                TextColumn::make('customer_phone')->searchable(),
                TextColumn::make('payment_method')->badge(),
                TextColumn::make('payment_status')->badge()->color(fn (string $state): string => $state === 'paid' ? 'success' : 'warning'),
                TextColumn::make('status')->badge(),
                TextColumn::make('grand_total')->money('INR')->sortable(),
                TextColumn::make('created_at')->dateTime('d M, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending_payment' => 'Pending Payment',
                    'paid' => 'Paid',
                    'processing' => 'Processing',
                    'shipped' => 'Shipped',
                    'delivered' => 'Delivered',
                    'cancelled' => 'Cancelled',
                ]),
            ])
            ->actions([
                Action::make('invoice')
                    ->label('GST PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->url(fn (Order $record): string => route('order.invoice', $record->order_number), shouldOpenInNewTab: true),
                Action::make('markShipped')
                    ->label('Ship')
                    ->icon('heroicon-o-truck')
                    ->visible(fn (Order $record): bool => in_array($record->status, ['paid', 'processing', 'packed'], true))
                    ->form([
                        TextInput::make('courier_name')->required()->default('Shiprocket'),
                        TextInput::make('awb_code')->required(),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $record->update(['courier_name' => $data['courier_name'], 'awb_code' => $data['awb_code']]);
                        app(OrderService::class)->transitionStatus($record, 'shipped', "Dispatched via {$data['courier_name']} ({$data['awb_code']})", auth()->id());
                        Notification::make()->title("Order {$record->order_number} marked Shipped")->success()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageOrders::route('/'),
        ];
    }
}
