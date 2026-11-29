<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\PatientResource;
use App\Filament\Resources\InstallmentPlanResource\Pages;
use App\Filament\Resources\InstallmentPlanResource\RelationManagers\SchedulesRelationManager;
use App\Models\InstallmentPlan;
use App\Models\Invoice;
use App\Services\CurrencyHelper;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InstallmentPlanResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = InstallmentPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationGroup = 'Finance & Treasury';

    protected static ?string $navigationLabel = 'Patient Financing & Credit';

    protected static ?string $modelLabel = 'Installment Plan';

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && (!\App\Services\FeatureManager::isEnabled('installments', $tenant) || !\App\Services\FeatureManager::isEnabled('finance', $tenant))) {
            return false;
        }

        return parent::canAccess();
    }

    protected static ?string $pluralModelLabel = 'Patient Financing Contracts';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Financing Terms & Contract'))
                    ->schema([
                        Forms\Components\Select::make('invoice_id')
                            ->label('Target Invoice')
                            ->relationship('invoice', 'invoice_number', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->getOptionLabelFromRecordUsing(fn (Invoice $record) => "{$record->invoice_number} - {$record->patient?->first_name} {$record->patient?->last_name} (Total: \${$record->total_amount})")
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($invoice = Invoice::find($state)) {
                                    $set('total_funded_amount', $invoice->total_amount);
                                }
                            }),
                        Forms\Components\TextInput::make('total_funded_amount')
                            ->label('Total Financed Principal')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->required(),
                        Forms\Components\TextInput::make('down_payment')
                            ->label('Upfront Down Payment')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00),
                        Forms\Components\TextInput::make('number_of_installments')
                            ->label('Tenure (# of Installments)')
                            ->numeric()
                            ->default(6)
                            ->suffix('installments')
                            ->required(),
                        Forms\Components\Select::make('frequency')
                            ->label('Repayment Frequency')
                            ->options([
                                'monthly' => __('Monthly Payments'),
                                'bi_weekly' => __('Bi-Weekly (Every 2 Weeks)'),
                                'weekly' => __('Weekly Payments'),
                                'milestone' => __('Milestone / Phase-Based'),
                            ])
                            ->default('monthly')
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Contract Status')
                            ->options([
                                'active' => __('Active (In Good Standing)'),
                                'completed' => __('Completed / Fully Settled'),
                                'defaulted' => __('Defaulted / Collections'),
                            ])
                            ->default('active')
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Financing Agreement & Guarantor Notes')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice.invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->sortable()
                    ->url(fn (InstallmentPlan $record) => $record->invoice_id ? InvoiceResource::getUrl('edit', ['record' => $record->invoice_id]) : null)
                    ->color('primary')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('invoice.patient.first_name')
                    ->label('Patient')
                    ->formatStateUsing(fn (InstallmentPlan $record) => "{$record->invoice?->patient?->first_name} {$record->invoice?->patient?->last_name}")
                    ->url(fn (InstallmentPlan $record) => $record->invoice?->patient_id ? PatientResource::getUrl('view', ['record' => $record->invoice->patient_id]) : null)
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_funded_amount')
                    ->label('Financed Amount')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->sortable(),
                Tables\Columns\TextColumn::make('down_payment')
                    ->label('Down Payment')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->color('success'),
                Tables\Columns\TextColumn::make('number_of_installments')
                    ->label('Tenure')
                    ->formatStateUsing(fn ($state, $record) => "{$state}x ({$record->frequency})"),
                Tables\Columns\TextColumn::make('progress_percentage')
                    ->label('Repayment Progress')
                    ->formatStateUsing(fn ($state) => "{$state}%")
                    ->badge()
                    ->color(fn ($state) => (float)$state >= 100 ? 'success' : ((float)$state >= 50 ? 'info' : 'warning')),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'info',
                        'completed' => 'success',
                        'defaulted' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => __('Active'),
                        'completed' => __('Completed'),
                        'defaulted' => __('Defaulted'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            SchedulesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstallmentPlans::route('/'),
            'create' => Pages\CreateInstallmentPlan::route('/create'),
            'edit' => Pages\EditInstallmentPlan::route('/{record}/edit'),
        ];
    }
}
