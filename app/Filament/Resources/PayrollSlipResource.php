<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PayrollSlipResource\Pages;
use App\Models\PayrollSlip;
use App\Models\Practice;
use App\Models\StaffMember;
use App\Services\CurrencyHelper;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PayrollSlipResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = PayrollSlip::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'Finance & Treasury';

    protected static ?string $navigationLabel = 'Staff & Doctor Payroll';

    protected static ?string $modelLabel = 'Payslip';

    protected static ?string $pluralModelLabel = 'Monthly Payroll Slips (Staff & Doctors)';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && !\App\Services\FeatureManager::isEnabled('payroll', $tenant) && !\App\Services\FeatureManager::isEnabled('staff', $tenant)) {
            return false;
        }

        return parent::canAccess();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Pay Period & Employee'))
                    ->schema([
                        Forms\Components\TextInput::make('payslip_number')
                            ->label('Payslip Voucher #')
                            ->default(fn () => 'PAY-' . date('Y') . '-' . date('m') . '-' . str_pad((string) (PayrollSlip::max('id') + 1), 4, '0', STR_PAD_LEFT))
                            ->disabled()
                            ->dehydrated()
                            ->placeholder(__('Auto-generated (e.g. PAY-2026-08-0001)')),
                        Forms\Components\Select::make('staff_member_id')
                            ->label('Staff Member / Doctor')
                            ->relationship('staffMember', 'first_name', function ($query) {
                                $practiceId = \Filament\Facades\Filament::getTenant()?->id;
                                StaffMember::syncDoctorsForPractice($practiceId);
                                if ($practiceId) {
                                    $query->where('practice_id', $practiceId);
                                }
                                return $query->orderBy('first_name');
                            })
                            ->getOptionLabelFromRecordUsing(fn (StaffMember $record) => "{$record->first_name} {$record->last_name} ({$record->role})")
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if ($staff = StaffMember::find($state)) {
                                    $base = (float)$staff->base_salary;
                                    $set('base_salary', $base);

                                    $bonus = (float)$get('bonus_amount');
                                    // If employee is linked to a doctor user, automatically pull accrued doctor commissions
                                    if ($staff->user_id) {
                                        $accruedCommissions = (float)\App\Models\DoctorCommission::where('doctor_id', $staff->user_id)
                                            ->where('status', 'accrued')
                                            ->whereNull('payroll_slip_id')
                                            ->sum('commission_amount');
                                        if ($accruedCommissions > 0) {
                                            $bonus = $accruedCommissions;
                                            $set('bonus_amount', $bonus);
                                        }
                                    }

                                    $set('net_salary', PayrollSlip::calculateNet(
                                        $base,
                                        (float)$get('overtime_amount'),
                                        $bonus,
                                        (float)$get('allowance_amount'),
                                        (float)$get('tax_deduction'),
                                        (float)$get('insurance_deduction'),
                                        (float)$get('other_deductions')
                                    ));
                                }
                            }),
                        Forms\Components\Select::make('pay_period_month')
                            ->label('Pay Month')
                            ->options([
                                1 => __('January'), 2 => __('February'), 3 => __('March'), 4 => __('April'),
                                5 => __('May'), 6 => __('June'), 7 => __('July'), 8 => __('August'),
                                9 => __('September'), 10 => __('October'), 11 => __('November'), 12 => __('December'),
                            ])
                            ->default((int) date('m'))
                            ->required(),
                        Forms\Components\TextInput::make('pay_period_year')
                            ->label('Pay Year')
                            ->numeric()
                            ->default((int) date('Y'))
                            ->required(),
                        Forms\Components\Select::make('practice_id')->hidden()
                            ->relationship('practice', 'name')
                            ->default(fn () => \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id)
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make(__('Earnings & Allowances'))
                    ->schema([
                        Forms\Components\TextInput::make('base_salary')
                            ->label('Base Contract Salary')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('net_salary', PayrollSlip::calculateNet(
                                    (float)$state, (float)$get('overtime_amount'), (float)$get('bonus_amount'), (float)$get('allowance_amount'),
                                    (float)$get('tax_deduction'), (float)$get('insurance_deduction'), (float)$get('other_deductions')
                                ))
                            ),
                        Forms\Components\TextInput::make('overtime_amount')
                            ->label('Overtime & Weekend Pay')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('net_salary', PayrollSlip::calculateNet(
                                    (float)$get('base_salary'), (float)$state, (float)$get('bonus_amount'), (float)$get('allowance_amount'),
                                    (float)$get('tax_deduction'), (float)$get('insurance_deduction'), (float)$get('other_deductions')
                                ))
                            ),
                        Forms\Components\TextInput::make('bonus_amount')
                            ->label('Commissions & Performance Bonus')
                            ->helperText(__('Auto-loads doctor procedure commissions or custom bonuses.'))
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('net_salary', PayrollSlip::calculateNet(
                                    (float)$get('base_salary'), (float)$get('overtime_amount'), (float)$state, (float)$get('allowance_amount'),
                                    (float)$get('tax_deduction'), (float)$get('insurance_deduction'), (float)$get('other_deductions')
                                ))
                            ),
                        Forms\Components\TextInput::make('allowance_amount')
                            ->label('Transport / Healthcare Allowance')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('net_salary', PayrollSlip::calculateNet(
                                    (float)$get('base_salary'), (float)$get('overtime_amount'), (float)$get('bonus_amount'), (float)$state,
                                    (float)$get('tax_deduction'), (float)$get('insurance_deduction'), (float)$get('other_deductions')
                                ))
                            ),
                    ])->columns(4),

                Forms\Components\Section::make(__('Statutory Deductions & Net Take-Home'))
                    ->schema([
                        Forms\Components\TextInput::make('tax_deduction')
                            ->label('Tax Withholding')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('net_salary', PayrollSlip::calculateNet(
                                    (float)$get('base_salary'), (float)$get('overtime_amount'), (float)$get('bonus_amount'), (float)$get('allowance_amount'),
                                    (float)$state, (float)$get('insurance_deduction'), (float)$get('other_deductions')
                                ))
                            ),
                        Forms\Components\TextInput::make('insurance_deduction')
                            ->label('Health & Social Insurance')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('net_salary', PayrollSlip::calculateNet(
                                    (float)$get('base_salary'), (float)$get('overtime_amount'), (float)$get('bonus_amount'), (float)$get('allowance_amount'),
                                    (float)$get('tax_deduction'), (float)$state, (float)$get('other_deductions')
                                ))
                            ),
                        Forms\Components\TextInput::make('other_deductions')
                            ->label('Other Deductions / Advances')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('net_salary', PayrollSlip::calculateNet(
                                    (float)$get('base_salary'), (float)$get('overtime_amount'), (float)$get('bonus_amount'), (float)$get('allowance_amount'),
                                    (float)$get('tax_deduction'), (float)$get('insurance_deduction'), (float)$state
                                ))
                            ),
                        Forms\Components\TextInput::make('net_salary')
                            ->label('Net Payable Salary')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->required(),
                    ])->columns(4),

                Forms\Components\Section::make(__('Disbursement & Authorization'))
                    ->schema([
                        Forms\Components\Select::make('payment_method')
                            ->options([
                                'bank_direct_deposit' => __('Bank Direct Deposit (ACH / IBAN)'),
                                'cheque' => __('Corporate Bank Cheque'),
                                'instapay' => __('InstaPay / Instant Wire'),
                                'cash' => __('Direct Cash Payment'),
                            ])
                            ->default('bank_direct_deposit')
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => __('Draft Calculation'),
                                'approved' => __('Approved by Management'),
                                'disbursed' => __('Disbursed / Paid to Bank'),
                            ])
                            ->default('approved')
                            ->required(),
                        Forms\Components\DateTimePicker::make('disbursed_at')
                            ->label('Bank Disbursement Timestamp'),
                        Forms\Components\Textarea::make('notes')
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('payslip_number')
                    ->label('Voucher #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('staffMember.full_name')
                    ->label('Employee')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('staffMember.role')
                    ->label('Role')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('pay_period_month')
                    ->label('Period')
                    ->formatStateUsing(fn ($record) => date('M', mktime(0, 0, 0, $record->pay_period_month, 1)) . " {$record->pay_period_year}")
                    ->sortable(),
                Tables\Columns\TextColumn::make('base_salary')
                    ->label('Base')
                    ->money(fn () => CurrencyHelper::currentCurrency()),
                Tables\Columns\TextColumn::make('net_salary')
                    ->label('Net Take-Home')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'approved' => 'warning',
                        'disbursed' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('disbursed_at')
                    ->label('Paid Date')
                    ->date()
                    ->placeholder(__('Pending'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => __('Draft'),
                        'approved' => __('Approved'),
                        'disbursed' => __('Disbursed'),
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('markDisbursed')
                    ->label('Disburse Salary')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (PayrollSlip $record) => $record->status !== 'disbursed')
                    ->action(fn (PayrollSlip $record) => $record->update([
                        'status' => 'disbursed',
                        'disbursed_at' => now(),
                    ])),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulkDisburse')
                        ->label('Disburse Selected Payslips')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update([
                            'status' => 'disbursed',
                            'disbursed_at' => now(),
                        ])),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayrollSlips::route('/'),
            'create' => Pages\CreatePayrollSlip::route('/create'),
            'edit' => Pages\EditPayrollSlip::route('/{record}/edit'),
        ];
    }
}
