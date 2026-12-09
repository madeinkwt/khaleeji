<?php

namespace App\Filament\Widgets;

use App\Models\MosqueRequest;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $paid = Order::where('payment_status', 'paid');

        return [
            Stat::make('Orders to deliver', Order::whereIn('status', ['confirmed', 'out_for_delivery'])->count()),
            Stat::make('Sales today (KWD)', number_format((clone $paid)->whereDate('created_at', today())->sum('total'), 3)),
            Stat::make('Sales this month (KWD)', number_format((clone $paid)->where('created_at', '>=', now()->startOfMonth())->sum('total'), 3)),
            Stat::make('Active subscriptions', Subscription::where('status', 'active')->count()),
            Stat::make('Customers', User::where('is_admin', false)->count()),
            Stat::make('Mosque requests waiting', MosqueRequest::where('status', 'pending')->count()),
        ];
    }
}
