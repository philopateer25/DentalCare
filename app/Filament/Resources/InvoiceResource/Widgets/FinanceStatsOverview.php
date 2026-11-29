<?php

namespace App\Filament\Resources\InvoiceResource\Widgets;

use App\Models\ClinicExpense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Widgets\FinanceWidgetService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $tenantId = Filament::getTenant()?->id;
        $service = app(FinanceWidgetService::class);

        if ($tenantId) {
            $totalProduction = $service->getGrossProduction($tenantId);
            $totalCollections = $service->getTotalCollections($tenantId);
            $totalOutstandingAR = $service->getOutstandingBalance($tenantId);
            $clinicExpenses = $service->getTotalClinicExpenses($tenantId);
            $payrollExpenses = $service->getTotalPayrollExpenses($tenantId);
            $commissionExpenses = $service->getTotalCommissionExpenses($tenantId);
            $totalExpenses = $service->getTotalExpenses($tenantId);
        } else {
            $totalProduction = (float) Invoice::where('status', '!=', 'cancelled')->sum('total_amount');
            $totalCollections = (float) Payment::sum('amount');
            $totalOutstandingAR = (float) Invoice::where('status', '!=', 'cancelled')->sum('balance_due');
            $clinicExpenses = (float) ClinicExpense::sum('amount');
            $payrollExpenses = 0.00;
            $commissionExpenses = 0.00;
            $totalExpenses = $clinicExpenses;
        }
        
        $netProfit = $totalCollections - $totalExpenses;
        $collectionRate = $totalProduction > 0 ? round(($totalCollections / $totalProduction) * 100, 1) : 0;

        return [
            Stat::make(__('Gross Invoiced (Production)'), \App\Services\CurrencyHelper::format($totalProduction))
                ->description(__('Total clinical procedure billing'))
                ->icon('heroicon-o-document-text')
                ->color('primary'),

            Stat::make(__('Net Cash Collections'), \App\Services\CurrencyHelper::format($totalCollections))
                ->description(__('Collection Efficiency: :rate%', ['rate' => $collectionRate]))
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make(__('Outstanding Accounts Receivable (A/R)'), \App\Services\CurrencyHelper::format($totalOutstandingAR))
                ->description($totalOutstandingAR > 0 ? 'Pending patient & insurance balances' : 'Zero outstanding balance')
                ->icon('heroicon-o-clock')
                ->color($totalOutstandingAR > 0 ? 'warning' : 'success'),

            Stat::make(__('Total Operating Expenses'), \App\Services\CurrencyHelper::format($totalExpenses))
                ->description(__('Overhead') . ': ' . \App\Services\CurrencyHelper::format($clinicExpenses) . ' | ' . __('Payroll') . ': ' . \App\Services\CurrencyHelper::format($payrollExpenses) . ' | ' . __('Splits') . ': ' . \App\Services\CurrencyHelper::format($commissionExpenses))
                ->icon('heroicon-o-receipt-percent')
                ->color('danger'),

            Stat::make(__('Net Operating Cash Profit'), \App\Services\CurrencyHelper::format($netProfit))
                ->description(__('Collections minus expenses (including payroll & doctor splits)'))
                ->icon('heroicon-o-chart-bar')
                ->color($netProfit >= 0 ? 'success' : 'danger'),
        ];
    }
}
