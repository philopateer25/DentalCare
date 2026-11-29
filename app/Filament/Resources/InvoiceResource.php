<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Resources\InvoiceResource\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\InvoiceResource\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\PatientResource;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Practice;
use App\Services\CurrencyHelper;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoiceResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = Invoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationGroup = 'Finance & Treasury';

    protected static ?string $navigationLabel = 'Invoices & Billing';

    protected static ?string $modelLabel = 'Invoice';

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && !\App\Services\FeatureManager::isEnabled('finance', $tenant)) {
            return false;
        }

        return parent::canAccess();
    }

    protected static ?string $pluralModelLabel = 'Invoices & Billing Hub';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Invoice Header & Patient Account'))
                    ->schema([
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Invoice #')
                            ->default(fn () => 'INV-' . date('Y') . '-' . str_pad((string) (Invoice::max('id') + 1), 5, '0', STR_PAD_LEFT))
                            ->disabled()
                            ->dehydrated()
                            ->placeholder(__('Auto-generated (e.g. INV-2026-00001)')),
                        Forms\Components\Select::make('patient_id')
                            ->label('Patient')
                            ->relationship('patient', 'first_name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->getOptionLabelFromRecordUsing(fn (Patient $record) => "{$record->first_name} {$record->last_name} ({$record->file_number})")
                            ->searchable(['first_name', 'last_name', 'file_number'])
                            ->preload()
                            ->required(),
                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Issue Date')
                            ->default(now())
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->default(now()->addDays(30)),
                        Forms\Components\Select::make('practice_id')->hidden()
                            ->label('Practice')
                            ->relationship('practice', 'name')
                            ->default(fn () => \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id)
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Payment Status')
                            ->options([
                                'unpaid' => __('Unpaid'),
                                'partially_paid' => __('Partially Paid'),
                                'paid' => __('Fully Paid (Settled)'),
                                'overdue' => __('Overdue (Past Due)'),
                                'cancelled' => __('Cancelled / Void'),
                            ])
                            ->default('unpaid')
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make(__('Financial Ledger & Cost Breakdown'))
                    ->schema([
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('total_amount', max(0, (float)$state - (float)$get('discount_amount') + (float)$get('tax_amount')))
                            ),
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('Courtesy / Discount')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('total_amount', max(0, (float)$get('subtotal') - (float)$state + (float)$get('tax_amount')))
                            ),
                        Forms\Components\TextInput::make('tax_amount')
                            ->label('Sales / Service Tax')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('total_amount', max(0, (float)$get('subtotal') - (float)$get('discount_amount') + (float)$state))
                            ),
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Total Invoiced Amount')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                $total = (float)$state;
                                $paid = (float)$get('paid_amount');
                                $set('balance_due', max(0, $total - $paid));
                                if ($get('status') !== 'cancelled') {
                                    if ($paid >= $total && $total > 0) {
                                        $set('status', 'paid');
                                    } elseif ($paid > 0 && $paid < $total) {
                                        $set('status', 'partially_paid');
                                    } elseif ($paid == 0) {
                                        $set('status', 'unpaid');
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('paid_amount')
                            ->label('Total Paid / Collected')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                $total = (float)$get('total_amount');
                                $paid = (float)$state;
                                $set('balance_due', max(0, $total - $paid));
                                if ($get('status') !== 'cancelled') {
                                    if ($paid >= $total && $total > 0) {
                                        $set('status', 'paid');
                                    } elseif ($paid > 0 && $paid < $total) {
                                        $set('status', 'partially_paid');
                                    } elseif ($paid == 0) {
                                        $set('status', 'unpaid');
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('balance_due')
                            ->label('Remaining Balance Due')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->disabled()
                            ->dehydrated()
                            ->required(),
                        Forms\Components\TextInput::make('insurance_covered_amount')
                            ->label('Insurance / TPA Portion')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00),
                        Forms\Components\TextInput::make('patient_copay_amount')
                            ->label('Patient Co-Pay')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00),
                    ])->columns(3),

                Forms\Components\Section::make(__('Terms, Conditions & Internal Notes'))
                    ->schema([
                        Forms\Components\Textarea::make('terms_and_conditions')
                            ->label('Payment Terms & Policy')
                            ->default('Payment is due upon receipt of service unless an installment contract is executed.')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Billing & Insurance Notes')
                            ->columnSpanFull(),
                    ])->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('patient.first_name')
                    ->label('Patient Name')
                    ->formatStateUsing(fn (Invoice $record) => "{$record->patient?->first_name} {$record->patient?->last_name}")
                    ->description(fn (Invoice $record) => "File: {$record->patient?->file_number}")
                    ->url(fn (Invoice $record) => $record->patient_id ? PatientResource::getUrl('view', ['record' => $record->patient_id]) : null)
                    ->color('primary')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Issue Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total Invoiced')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label('Collected')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance_due')
                    ->label('Balance Due')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->color(fn ($state) => (float)$state > 0 ? 'danger' : 'gray')
                    ->weight('bold')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partially_paid' => 'warning',
                        'unpaid' => 'info',
                        'overdue' => 'danger',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'unpaid' => __('Unpaid'),
                        'partially_paid' => __('Partially Paid'),
                        'paid' => __('Fully Paid'),
                        'overdue' => __('Overdue'),
                        'cancelled' => __('Cancelled'),
                    ]),
                Tables\Filters\Filter::make('unsettled')
                    ->label('Outstanding Balances (A/R > $0)')
                    ->query(fn (Builder $query): Builder => $query->where('balance_due', '>', 0)),
                Tables\Filters\Filter::make('overdue')
                    ->label('Past Due Overdue Invoices')
                    ->query(fn (Builder $query): Builder => $query->where('balance_due', '>', 0)->where('due_date', '<', now())),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('wa_balance')
                    ->label('WhatsApp reminder')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (\App\Models\Invoice $record) => (float) $record->balance_due > 0
                        && (\Filament\Facades\Filament::getTenant()?->hasFeature('whatsapp') ?? false))
                    ->url(fn (\App\Models\Invoice $record) => $record->patient
                        ? \App\Services\WhatsAppLink::forPatient($record->patient, 'balance_reminder', [
                            'balance' => \App\Services\CurrencyHelper::format((float) $record->balance_due),
                        ])
                        : null)
                    ->openUrlInNewTab(),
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
            ItemsRelationManager::class,
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
