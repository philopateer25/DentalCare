<?php

namespace App\Filament\Widgets;

use App\Services\CurrencyHelper;
use App\Services\Widgets\FinanceWidgetService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return false; // Replaced by AdminExecutiveSummaryWidget
    }

    protected function getStats(): array
    {
        $practiceId = Filament::getTenant()?->id ?? auth()->user()?->practice_id ?? 1;
        $service = app(FinanceWidgetService::class);

        $grossProduction = $service->getGrossProduction($practiceId);
        $collections = $service->getCollectionsThisMonth($practiceId);
        $outstanding = $service->getOutstandingBalance($practiceId);

        return [
            Stat::make(__('Gross Production'), CurrencyHelper::format($grossProduction))
                ->description(__('Sum of all issued procedure invoices'))
                ->icon('heroicon-o-document-chart-bar')
                ->color('primary')
                ->url(\App\Filament\Resources\InvoiceResource::getUrl('index')),

            Stat::make(__('Collections This Month'), CurrencyHelper::format($collections))
                ->description(__('Collected revenue in current month'))
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->url(\App\Filament\Resources\PaymentResource::getUrl('index', ['tableFilters[mtd][isActive]' => 1])),

            Stat::make(__('Outstanding AR Balance'), CurrencyHelper::format($outstanding))
                ->description(__('Unpaid balance due on active invoices'))
                ->icon('heroicon-o-exclamation-circle')
                ->color($outstanding > 0 ? 'warning' : 'success')
                ->url(\App\Filament\Resources\InvoiceResource::getUrl('index', ['tableFilters[unsettled][isActive]' => 1])),
        ];
    }
}
