<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\PatientResource;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Practice;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Finance & Treasury';

    protected static ?string $navigationLabel = 'Payments & Cash Register';

    protected static ?string $modelLabel = 'Payment';

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && !\App\Services\FeatureManager::isEnabled('finance', $tenant)) {
            return false;
        }

        return parent::canAccess();
    }

    protected static ?string $pluralModelLabel = 'Treasury & Collections';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Payment Collection Details'))
                    ->schema([
                        Forms\Components\Select::make('invoice_id')
                            ->label('Target Invoice')
                            ->relationship('invoice', 'invoice_number', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->getOptionLabelFromRecordUsing(fn (Invoice $record) => "{$record->invoice_number} - {$record->patient?->first_name} {$record->patient?->last_name} (Balance Due: \${$record->balance_due})")
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($invoice = Invoice::find($state)) {
                                    $set('patient_id', $invoice->patient_id);
                                    $set('practice_id', $invoice->practice_id);
                                    $set('amount', $invoice->balance_due);
                                }
                            }),
                        Forms\Components\Select::make('patient_id')
                            ->label('Patient')
                            ->relationship('patient', 'first_name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->getOptionLabelFromRecordUsing(fn (Patient $record) => "{$record->first_name} {$record->last_name} ({$record->file_number})")
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Collected Amount')
                            ->numeric()
                            ->prefix(fn () => \App\Services\CurrencyHelper::symbol())
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Payment Method')
                            ->options([
                                'cash' => __('Cash'),
                                'card_pos' => __('Credit / Debit Card (POS Machine)'),
                                'instapay' => __('InstaPay / Instant Bank Wire'),
                                'bank_transfer' => __('Bank Transfer / ACH'),
                                'insurance_tpa' => __('Insurance / TPA Direct Reimbursement'),
                            ])
                            ->default('cash')
                            ->required(),
                        Forms\Components\TextInput::make('transaction_reference')
                            ->label('POS Auth Code / Transaction Ref / Check #')
                            ->default(fn () => 'PAY-' . date('Ymd') . '-' . str_pad((string) (Payment::max('id') + 1), 4, '0', STR_PAD_LEFT))
                            ->placeholder(__('Auto-generated (e.g. PAY-20260901-0001)')),
                        Forms\Components\DateTimePicker::make('paid_at')
                            ->label('Payment Received Date & Time')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('logged_by_user_id')
                            ->label('Cashier / Staff Member')
                            ->relationship('loggedBy', 'name')
                            ->default(fn () => auth()->id() ?? User::first()?->id)
                            ->required(),
                        Forms\Components\Select::make('practice_id')->hidden()
                            ->relationship('practice', 'name')
                            ->default(fn () => \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id)
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Receipt Notes / Co-Pay Details')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Date & Time')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('patient.first_name')
                    ->label('Patient')
                    ->formatStateUsing(fn (Payment $record) => "{$record->patient?->first_name} {$record->patient?->last_name}")
                    ->description(fn (Payment $record) => "File: {$record->patient?->file_number}")
                    ->url(fn (Payment $record) => $record->patient_id ? PatientResource::getUrl('view', ['record' => $record->patient_id]) : null)
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('invoice.invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->url(fn (Payment $record) => $record->invoice_id ? InvoiceResource::getUrl('edit', ['record' => $record->invoice_id]) : null)
                    ->color('info'),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'cash' => 'success',
                        'card_pos' => 'info',
                        'instapay' => 'warning',
                        'bank_transfer' => 'primary',
                        'insurance_tpa' => 'secondary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount Collected')
                    ->money(fn () => \App\Services\CurrencyHelper::currentCurrency())
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('transaction_reference')
                    ->label('Ref / Auth Code')
                    ->searchable()
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('loggedBy.name')
                    ->label('Logged By')
                    ->searchable()
                    ->placeholder(__('System')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('payment_method')
                    ->options([
                        'cash' => __('Cash'),
                        'card_pos' => __('Credit / Debit Card (POS)'),
                        'instapay' => __('InstaPay'),
                        'bank_transfer' => __('Bank Transfer'),
                        'insurance_tpa' => __('Insurance / TPA'),
                    ]),
                Tables\Filters\Filter::make('mtd')
                    ->label('This Month (MTD)')
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder => $query->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)),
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
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
        ];
    }
}
