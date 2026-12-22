<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\User;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $totalOrders = Order::count();
        $totalSales = Order::sum('total_price');
        $totalUsers = User::count();
        $totalProducts = Product::count();

        return [
            Stat::make('Total Orders', $totalOrders)
                ->description('Total number of orders')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('success'),

            Stat::make('Total Sales', number_format($totalSales, 2) . ' JOD')
                ->description('Total sales revenue')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('warning'),

            Stat::make('Total Users', $totalUsers)
                ->description('Registered users')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('Total Products', $totalProducts)
                ->description('Products in the store')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary'),
        ];
    }
}