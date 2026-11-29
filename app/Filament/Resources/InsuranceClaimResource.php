<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InsuranceClaimResource\Pages;
use App\Models\InsuranceClaim;
use App\Models\InsuranceProvider;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\PatientInsurancePolicy;
use App\Models\Practice;
use App\Models\User;
use App\Services\CurrencyHelper;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InsuranceClaimResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = InsuranceClaim::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Insurance & Claims';

    protected static ?string $navigationLabel = 'Claims & Pre-Authorizations';

    protected static ?string $modelLabel = 'Insurance Claim';

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && !\App\Services\FeatureManager::isEnabled('insurance', $tenant)) {
            return false;
        }

        return parent::canAccess();
    }

    protected static ?string $pluralModelLabel = 'Insurance Claims & EOBs';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Claim Identification & Provider Links'))
                    ->schema([
                        Forms\Components\TextInput::make('claim_number')
                            ->label('Claim #')
                            ->default(fn () => 'CLM-' . date('Y') . '-' . str_pad((string) (InsuranceClaim::max('id') + 1), 5, '0', STR_PAD_LEFT))
                            ->disabled()
                            ->dehydrated()
                            ->placeholder(__('Auto-generated (e.g. CLM-2026-00001)')),
                        Forms\Components\Select::make('patient_id')
                            ->label('Patient')
                            ->relationship('patient', 'first_name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->getOptionLabelFromRecordUsing(fn (Patient $record) => "{$record->first_name} {$record->last_name} ({$record->file_number})")
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($policy = PatientInsurancePolicy::where('patient_id', $state)->where('is_active', true)->first()) {
                                    $set('insurance_provider_id', $policy->insurance_provider_id);
                                    $set('patient_insurance_policy_id', $policy->id);
                                }
                            }),
                        Forms\Components\Select::make('insurance_provider_id')
                            ->label('Insurance Carrier / Payer')
                            ->relationship('insuranceProvider', 'name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('patient_insurance_policy_id')
                            ->label('Active Patient Policy')
                            ->relationship('policy', 'policy_number', fn ($query) => $query->whereHas('patient', fn ($q) => $q->where('practice_id', \Filament\Facades\Filament::getTenant()?->id)))
                            ->searchable()
                            ->placeholder(__('Select Policy')),
                        Forms\Components\Select::make('doctor_id')
                            ->label('Treating Dentist (NPI / Provider)')
                            ->relationship('doctor', 'name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                            ->default(fn () => User::first()?->id)
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('claim_type')
                            ->options([
                                'standard_claim' => __('Standard Post-Treatment Claim'),
                                'pre_authorization' => __('Pre-Authorization / Treatment Estimate'),
                            ])
                            ->default('standard_claim')
                            ->required(),
                        Forms\Components\Select::make('practice_id')->hidden()
                            ->relationship('practice', 'name')
                            ->default(fn () => \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id)
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make(__('Adjudication, Benefits & EOB Breakdown'))
                    ->schema([
                        Forms\Components\TextInput::make('total_claimed_amount')
                            ->label('Total Billed / Claimed')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->required(),
                        Forms\Components\TextInput::make('estimated_insurance_amount')
                            ->label('Estimated Insurance Benefit')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00),
                        Forms\Components\TextInput::make('patient_copay_amount')
                            ->label('Patient Co-Pay / Out-of-Pocket')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00),
                        Forms\Components\TextInput::make('actual_paid_amount')
                            ->label('Actual Paid by Insurance')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->default(0.00),
                        Forms\Components\TextInput::make('eob_reference_number')
                            ->label('EOB (Explanation of Benefits) Ref #')
                            ->placeholder(__('e.g. EOB-99381204')),
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => __('Draft Claim'),
                                'submitted_edi' => __('Submitted via Electronic EDI'),
                                'under_review' => __('Under Carrier Review / In Adjudication'),
                                'approved_paid' => __('Approved & Paid in Full'),
                                'partially_approved' => __('Partially Approved (Adjusted)'),
                                'denied' => __('Denied / Rejected'),
                                'appealed' => __('Claim Under Appeal'),
                            ])
                            ->default('submitted_edi')
                            ->required(),
                        Forms\Components\DateTimePicker::make('submitted_at')
                            ->label('EDI Submission Date & Time')
                            ->default(now()),
                        Forms\Components\DateTimePicker::make('adjudicated_at')
                            ->label('Payment / Settlement Date'),
                    ])->columns(4),

                Forms\Components\Section::make(__('Clinical Narrative & Denial Management'))
                    ->schema([
                        Forms\Components\Textarea::make('treatment_summary')
                            ->label('Treatment Description & CDT Procedure Codes')
                            ->placeholder(__('e.g. D2740 Porcelain/Ceramic Crown (#16), D0150 Comprehensive Oral Exam, D0210 Full Mouth X-Rays.'))
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('denial_reason')
                            ->label('Carrier Denial / Reduction Reason (if applicable)')
                            ->placeholder(__('e.g. Frequency limitation exceeded (cleaning within 6 months), Pre-op X-rays missing.'))
                            ->columnSpanFull(),
                    ])->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('claim_number')
                    ->label('Claim #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('patient.first_name')
                    ->label('Patient')
                    ->formatStateUsing(fn (InsuranceClaim $record) => "{$record->patient?->first_name} {$record->patient?->last_name}")
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('insuranceProvider.name')
                    ->label('Insurance Payer')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('claim_type')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state) => $state === 'pre_authorization' ? __('Pre-Auth') : __('Claim')),
                Tables\Columns\TextColumn::make('total_claimed_amount')
                    ->label('Claimed')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->sortable(),
                Tables\Columns\TextColumn::make('actual_paid_amount')
                    ->label('Paid by Carrier')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted_edi' => 'info',
                        'under_review' => 'warning',
                        'approved_paid' => 'success',
                        'partially_approved' => 'primary',
                        'denied' => 'danger',
                        'appealed' => 'secondary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'submitted_edi' => __('Submitted EDI'),
                        'under_review' => __('Under Review'),
                        'approved_paid' => __('Approved & Paid'),
                        'denied' => __('Denied'),
                    ]),
                Tables\Filters\SelectFilter::make('insurance_provider_id')
                    ->label('Carrier')
                    ->relationship('insuranceProvider', 'name'),
                Tables\Filters\SelectFilter::make('claim_type')
                    ->options([
                        'standard_claim' => __('Standard Claim'),
                        'pre_authorization' => __('Pre-Authorization'),
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('markPaid')
                    ->label('Record EOB Payment')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (InsuranceClaim $record) => $record->status !== 'approved_paid')
                    ->action(fn (InsuranceClaim $record) => $record->update([
                        'status' => 'approved_paid',
                        'actual_paid_amount' => $record->estimated_insurance_amount > 0 ? $record->estimated_insurance_amount : $record->total_claimed_amount,
                        'adjudicated_at' => now(),
                    ])),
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
            'index' => Pages\ListInsuranceClaims::route('/'),
            'create' => Pages\CreateInsuranceClaim::route('/create'),
            'edit' => Pages\EditInsuranceClaim::route('/{record}/edit'),
        ];
    }
}
