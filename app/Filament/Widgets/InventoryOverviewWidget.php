<?php

namespace App\Filament\Widgets;

use App\Services\CurrencyHelper;
use App\Services\Widgets\InventoryWidgetService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InventoryOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['clinic_admin', 'super_admin', 'developer']) ?? false;
    }

    protected function getStats(): array
    {
        $practiceId = Filament::getTenant()?->id ?? auth()->user()?->practice_id ?? 1;
        $service = app(InventoryWidgetService::class);

        $valuation = $service->getInventoryValuation($practiceId);
        $lowStock = $service->getLowStock($practiceId);
        $expiring = $service->getExpiringSoon($practiceId, 60);
        $consumption = $service->getConsumptionRate($practiceId, 30);

        return [
            Stat::make(__('Total Inventory Valuation'), CurrencyHelper::format($valuation))
                ->description(__('Current remaining stock value (FEFO/FIFO)'))
                ->icon('heroicon-o-archive-box')
                ->color('success')
                ->url(\App\Filament\Resources\InventoryResource::getUrl('index')),

            Stat::make(__('Low Stock Items'), number_format($lowStock['count']))
                ->description($lowStock['count'] > 0 ? 'Items below reorder level' : 'Stock levels optimal')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($lowStock['count'] > 0 ? 'danger' : 'success')
                ->url(\App\Filament\Resources\InventoryResource::getUrl('index', ['tableFilters[low_stock][isActive]' => 1])),

            Stat::make(__('Expiring Soon (60 Days)'), number_format($expiring['count']))
                ->description($expiring['count'] > 0 ? 'Batches require attention' : 'All active batches valid')
                ->icon('heroicon-o-clock')
                ->color($expiring['count'] > 0 ? 'warning' : 'success')
                ->url(\App\Filament\Resources\InventoryResource::getUrl('index', ['tableFilters[expiring_soon][isActive]' => 1])),

            Stat::make(__('30-Day Stock Consumption'), number_format($consumption['total_consumed']) . ' units')
                ->description(__('Avg :rate units/day', ['rate' => $consumption['daily_consumption_rate']]))
                ->icon('heroicon-o-arrow-trending-down')
                ->color('info')
                ->url(\App\Filament\Resources\InventoryResource::getUrl('index')),
        ];
    }
}
