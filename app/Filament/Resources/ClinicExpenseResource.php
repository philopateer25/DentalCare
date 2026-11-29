<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClinicExpenseResource\Pages;
use App\Models\ClinicExpense;
use App\Models\DentalLab;
use App\Models\Practice;
use App\Models\Supplier;
use App\Services\CurrencyHelper;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ClinicExpenseResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = ClinicExpense::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?string $navigationGroup = 'Finance & Treasury';

    protected static ?string $navigationLabel = 'Expenses & Overhead';

    protected static ?string $modelLabel = 'Clinic Expense';

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && !\App\Services\FeatureManager::isEnabled('finance', $tenant)) {
            return false;
        }

        return parent::canAccess();
    }

    protected static ?string $pluralModelLabel = 'Clinic Expenses & Overhead';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Expense Information & Payee'))
                    ->schema([
                        Forms\Components\TextInput::make('expense_number')
                            ->label('Expense Voucher #')
                            ->default(fn () => 'EXP-' . date('Y') . '-' . str_pad((string) (ClinicExpense::max('id') + 1), 5, '0', STR_PAD_LEFT))
                            ->disabled()
                            ->dehydrated()
                            ->placeholder(__('Auto-generated (e.g. EXP-2026-00001)')),
                        Forms\Components\Select::make('category')
                            ->label('Accounting Category')
                            ->options([
                                'Clinical Supplies & Materials' => __('Clinical Supplies & Consumables'),
                                'Dental Lab Fees' => __('Dental Lab Production Invoices'),
                                'Staff Payroll & Salaries' => __('Staff Salaries & Hygienist Payroll'),
                                'Facility Rent & Lease' => __('Clinic Facility Rent & Lease'),
                                'Utilities & Electricity' => __('Utilities (Electricity, Water, Waste Disposal)'),
                                'Equipment Lease & Maintenance' => __('Dental Equipment Maintenance & Sterilizer Service'),
                                'Marketing & Patient Acquisition' => __('Marketing, Google Ads & Social Media'),
                                'Software & Technology' => __('PMS Software, AI Diagnostics & Cloud Storage'),
                                'Insurance & Licensing' => __('Malpractice & Clinic Liability Insurance'),
                                'Taxes & Accounting' => __('Taxes, CPA & Legal Fees'),
                                'Miscellaneous' => __('General Office Supplies & Misc'),
                            ])
                            ->required()
                            ->searchable(),
                        Forms\Components\TextInput::make('payee')
                            ->label('Payee / Vendor / Landlord Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder(__('e.g. Henry Schein Dental, City Power & Water, Landlord Realty LLC')),
                        Forms\Components\Select::make('supplier_id')
                            ->label('Linked Supplier (if applicable)')
                            ->relationship('supplier', 'name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->searchable()
                            ->placeholder(__('None / Direct Vendor')),
                        Forms\Components\Select::make('dental_lab_id')
                            ->label('Linked Dental Lab (if applicable)')
                            ->relationship('dentalLab', 'name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->searchable()
                            ->placeholder(__('None / Not Lab Fee')),
                        Forms\Components\Select::make('practice_id')->hidden()
                            ->relationship('practice', 'name')
                            ->default(fn () => \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id)
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make(__('Financial Disbursement & Compliance'))
                    ->schema([
                        Forms\Components\TextInput::make('amount')
                            ->label('Expense Amount')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->required(),
                        Forms\Components\DatePicker::make('expense_date')
                            ->label('Transaction Date')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->options([
                                'bank_transfer' => __('Bank Wire / ACH Transfer'),
                                'credit_card' => __('Corporate Credit Card'),
                                'auto_debit' => __('Automated Bank Direct Debit'),
                                'cheque' => __('Corporate Bank Cheque'),
                                'cash' => __('Petty Cash'),
                            ])
                            ->default('bank_transfer')
                            ->required(),
                        Forms\Components\TextInput::make('reference_number')
                            ->label('Invoice / Voucher / Cheque Ref #')
                            ->placeholder(__('e.g. INV-88291, CHQ-00192')),
                        Forms\Components\Toggle::make('tax_deductible')
                            ->label('Tax Deductible Business Expense')
                            ->default(true),
                        Forms\Components\Toggle::make('is_recurring')
                            ->label('Recurring Fixed Overhead (e.g. Rent, Subscriptions)')
                            ->default(false),
                        Forms\Components\Select::make('recurring_frequency')
                            ->options([
                                'monthly' => __('Monthly'),
                                'quarterly' => __('Quarterly'),
                                'yearly' => __('Annual'),
                            ])
                            ->placeholder(__('Select Frequency')),
                        Forms\Components\TextInput::make('receipt_url')
                            ->label('Scanned Invoice / Receipt URL')
                            ->url()
                            ->prefix('https://')
                            ->placeholder(__('drive.google.com/receipts/...')),
                        Forms\Components\Textarea::make('notes')
                            ->label('Accounting Memo & Details')
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('expense_date')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('expense_number')
                    ->label('Voucher #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('category')
                    ->label('Category')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('payee')
                    ->label('Payee / Vendor')
                    ->searchable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Disbursed Amount')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->weight('bold')
                    ->color('danger')
                    ->sortable(),
                Tables\Columns\IconColumn::make('tax_deductible')
                    ->label('Tax Ded.')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_recurring')
                    ->label('Recurring')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'Clinical Supplies & Materials' => __('Clinical Supplies & Materials'),
                        'Dental Lab Fees' => __('Dental Lab Fees'),
                        'Staff Payroll & Salaries' => __('Staff Payroll & Salaries'),
                        'Facility Rent & Lease' => __('Facility Rent & Lease'),
                        'Utilities & Electricity' => __('Utilities & Electricity'),
                        'Equipment Lease & Maintenance' => __('Equipment Maintenance'),
                        'Marketing & Patient Acquisition' => __('Marketing & Acquisition'),
                        'Software & Technology' => __('Software & Technology'),
                        'Taxes & Accounting' => __('Taxes & Accounting'),
                    ]),
                Tables\Filters\TernaryFilter::make('tax_deductible')
                    ->label('Tax Deductible Only'),
                Tables\Filters\Filter::make('mtd')
                    ->label('This Month (MTD)')
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder => $query->whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClinicExpenses::route('/'),
            'create' => Pages\CreateClinicExpense::route('/create'),
            'edit' => Pages\EditClinicExpense::route('/{record}/edit'),
        ];
    }
}
