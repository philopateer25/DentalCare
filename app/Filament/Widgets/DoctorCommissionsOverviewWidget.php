<?php

namespace App\Filament\Widgets;

use App\Services\CurrencyHelper;
use App\Services\Widgets\FinanceWidgetService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DoctorCommissionsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 6;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['clinic_admin', 'super_admin', 'developer']) ?? false;
    }

    protected function getStats(): array
    {
        $practiceId = Filament::getTenant()?->id ?? auth()->user()?->practice_id ?? 1;
        $service = app(FinanceWidgetService::class);

        $commissionsData = $service->getDoctorCommissions($practiceId);
        $totalCommissions = $commissionsData['total_commissions'];
        $topEarners = $commissionsData['top_earners'];

        $topDoctorName = !empty($topEarners) ? $topEarners[0]['doctor_name'] : 'N/A';
        $topDoctorAmount = !empty($topEarners) ? CurrencyHelper::format($topEarners[0]['total_earned']) : '$0.00';

        return [
            Stat::make(__('Total Doctor Commissions'), CurrencyHelper::format($totalCommissions))
                ->description(__('Accrued & settled provider splits'))
                ->icon('heroicon-o-user-group')
                ->color('info')
                ->url(\App\Filament\Resources\DoctorCommissionResource::getUrl('index')),

            Stat::make(__('Top Commission Earner'), $topDoctorName)
                ->description(__('Earned :amount', ['amount' => $topDoctorAmount]))
                ->icon('heroicon-o-trophy')
                ->color('success')
                ->url(\App\Filament\Resources\DoctorCommissionResource::getUrl('index')),
        ];
    }
}
