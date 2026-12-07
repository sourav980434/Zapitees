<?php

namespace App\Filament\Widgets;

use App\Models\HangingRackItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $publishedProducts = Product::query()->where('is_published', true)->count();
        $rackReady = HangingRackItem::query()->where('is_active', true)->count();
        $lowStock = ProductVariant::query()->where('stock_qty', '<=', 5)->count();
        $revenue = (float) Order::query()->whereNotIn('status', ['cancelled', 'rto', 'refunded'])->sum('grand_total');
        $ordersCount = Order::query()->count();
        $pendingReturns = ReturnRequest::query()->where('status', 'requested')->count();

        return [
            Stat::make('Published Products', (string) $publishedProducts)
                ->description("{$rackReady} with Studio Rack cutouts")
                ->color('success'),
            Stat::make('Orders & Revenue', "Rs. ".number_format($revenue, 0))
                ->description("{$ordersCount} total orders placed")
                ->color('primary'),
            Stat::make('Low Stock Alerts', (string) $lowStock)
                ->description($pendingReturns > 0 ? "{$pendingReturns} pending returns" : 'All variants healthy')
                ->color($lowStock > 0 ? 'warning' : 'success'),
        ];
    }
}
