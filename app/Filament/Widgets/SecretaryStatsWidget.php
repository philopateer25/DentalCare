<?php

namespace App\Filament\Widgets;

use App\Models\LabOrder;
use App\Models\Payment;
use App\Services\CurrencyHelper;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SecretaryStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['secretary', 'clinic_admin', 'super_admin', 'developer']) ?? false;
    }

    protected function getStats(): array
    {
        $today = Carbon::today();
        $practiceId = \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id;

        // 1. Today's Cash Safe
        $cashCollected = Payment::where('practice_id', $practiceId)
            ->whereDate('paid_at', $today)
            ->where('payment_method', 'cash')
            ->sum('amount');

        // 2. Arriving Lab Orders
        $arrivingLabs = LabOrder::where('practice_id', $practiceId)
            ->whereDate('expected_delivery_at', $today)
            ->whereNotIn('status', ['received_at_clinic', 'seated_delivered', 'cancelled'])
            ->count();

        return [
            Stat::make(__("Today's Cash Safe"), CurrencyHelper::format($cashCollected))
                ->description(__('Total cash collected today'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->url(\App\Filament\Resources\PaymentResource::getUrl('index', ['tableFilters[payment_method][value]' => 'cash'])),

            Stat::make(__('Arriving Lab Orders'), $arrivingLabs)
                ->description(__('Prosthetics expected today'))
                ->descriptionIcon('heroicon-m-truck')
                ->color('warning')
                ->url(\App\Filament\Resources\LabOrderResource::getUrl('index', ['tableFilters[expected_delivery_at][created_from]' => $today->format('Y-m-d')])),
        ];
    }
}
