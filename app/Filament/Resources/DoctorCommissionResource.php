<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DoctorCommissionResource\Pages;
use App\Filament\Resources\PaymentResource;
use App\Models\DoctorCommission;
use App\Models\Payment;
use App\Models\User;
use App\Services\CurrencyHelper;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DoctorCommissionResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = DoctorCommission::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Finance & Treasury';

    protected static ?string $navigationLabel = 'Doctor Commission Ledgers';

    protected static ?string $modelLabel = 'Doctor Commission';

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && !\App\Services\FeatureManager::isEnabled('finance', $tenant)) {
            return false;
        }

        return parent::canAccess();
    }

    protected static ?string $pluralModelLabel = 'Doctor Commission Ledgers (Procedure Splits)';

    protected static ?int $navigationSort = 6;

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $tenantId = \Filament\Facades\Filament::getTenant()?->id;
        if ($tenantId) {
            $query->where(function ($q) use ($tenantId) {
                $q->where('doctor_commissions.practice_id', $tenantId)
                  ->orWhereHas('payment', fn ($p) => $p->where('practice_id', $tenantId))
                  ->orWhereHas('doctor', fn ($d) => $d->where('practice_id', $tenantId));
            });
        }
        $user = auth()->user();

        if ($user && $user->hasRole('doctor') && !$user->hasAnyRole(['clinic_admin', 'super_admin', 'developer'])) {
            $query->where('doctor_id', $user->id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Doctor & Procedure Attribution'))
                    ->schema([
                        Forms\Components\Select::make('doctor_id')
                            ->label('Doctor / Associate')
                            ->relationship('doctor', 'name', fn ($query) => 
                                $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id)
                                    ->whereHas('roles', fn ($q) => $q->where('name', 'doctor'))
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('payment_id')
                            ->label('Linked Payment Transaction (Optional)')
                            ->relationship('payment', 'id', fn ($query) => 
                                $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id)
                                    ->latest()
                            )
                            ->getOptionLabelFromRecordUsing(fn (Payment $record) => "Payment #{$record->id} - " . CurrencyHelper::format($record->amount) . " (" . ($record->patient ? "{$record->patient->first_name} {$record->patient->last_name}" : "Ref: {$record->payment_reference}") . ")")
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder(__('Standalone commission or select payment...'))
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if ($state) {
                                    $payment = Payment::find($state);
                                    if ($payment && empty($get('gross_amount'))) {
                                        $set('gross_amount', (float)$payment->amount);
                                        $pct = (float)($get('commission_percentage') ?? 40);
                                        $lab = (float)($get('lab_deduction_amount') ?? 0);
                                        $set('commission_amount', DoctorCommission::calculateCommission((float)$payment->amount, $lab, $pct));
                                    }
                                }
                            }),
                    ])->columns(2),

                Forms\Components\Section::make(__('Commission Calculations & Lab Split'))
                    ->schema([
                        Forms\Components\TextInput::make('gross_amount')
                            ->label('Gross Procedure Revenue')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('commission_amount', DoctorCommission::calculateCommission((float)$state, (float)$get('lab_deduction_amount'), (float)$get('commission_percentage')))
                            ),
                        Forms\Components\TextInput::make('lab_deduction_amount')
                            ->label('Lab Fee Deductions')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('commission_amount', DoctorCommission::calculateCommission((float)$get('gross_amount'), (float)$state, (float)$get('commission_percentage')))
                            ),
                        Forms\Components\TextInput::make('commission_percentage')
                            ->label('Doctor Split / Commission %')
                            ->numeric()
                            ->suffix('%')
                            ->default(40.00)
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => 
                                $set('commission_amount', DoctorCommission::calculateCommission((float)$get('gross_amount'), (float)$get('lab_deduction_amount'), (float)$state))
                            ),
                        Forms\Components\TextInput::make('commission_amount')
                            ->label('Net Payable Commission')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => __('Pending Clearance'),
                                'accrued' => __('Accrued (Approved for Payroll)'),
                                'settled' => __('Settled / Paid Out'),
                            ])
                            ->default('accrued')
                            ->required(),
                        Forms\Components\DateTimePicker::make('settled_at')
                            ->label('Payout Settlement Date'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('doctor.name')
                    ->label('Doctor / Associate')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('payment_id')
                    ->label('Payment #')
                    ->formatStateUsing(fn ($state) => "Payment #{$state}")
                    ->url(fn (DoctorCommission $record) => $record->payment_id ? PaymentResource::getUrl('edit', ['record' => $record->payment_id]) : null)
                    ->color('primary')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('gross_amount')
                    ->label('Gross Rev')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->sortable(),
                Tables\Columns\TextColumn::make('lab_deduction_amount')
                    ->label('Lab Cost')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->color('danger'),
                Tables\Columns\TextColumn::make('commission_percentage')
                    ->label('Split %')
                    ->formatStateUsing(fn ($state) => "{$state}%")
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('commission_amount')
                    ->label('Doctor Commission')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'accrued' => 'info',
                        'settled' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('payrollSlip.payslip_number')
                    ->label('Settled Via')
                    ->badge()
                    ->color('primary')
                    ->placeholder(__('Direct / Standalone'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('settled_at')
                    ->label('Paid On')
                    ->date()
                    ->placeholder(__('Unsettled'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('doctor_id')
                    ->label('Doctor')
                    ->relationship('doctor', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => __('Pending Clearance'),
                        'accrued' => __('Accrued (Payable)'),
                        'settled' => __('Settled (Paid)'),
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('markSettled')
                    ->label('Settle Payout')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (DoctorCommission $record) => $record->status !== 'settled')
                    ->action(fn (DoctorCommission $record) => $record->update([
                        'status' => 'settled',
                        'settled_at' => now(),
                    ])),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulkSettle')
                        ->label('Settle Selected Commissions')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update([
                            'status' => 'settled',
                            'settled_at' => now(),
                        ])),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDoctorCommissions::route('/'),
            'create' => Pages\CreateDoctorCommission::route('/create'),
            'edit' => Pages\EditDoctorCommission::route('/{record}/edit'),
        ];
    }
}
