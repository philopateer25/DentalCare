<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AppointmentResource\Pages;
use App\Models\Appointment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AppointmentResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = Appointment::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Clinical Management';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Layout follows design/stitch/03-appointment-form: four numbered steps.
                Forms\Components\Section::make(__('Patient details'))
                    ->extraAttributes(['class' => 'dx-step dx-step-first'])
                    ->schema([
                        Forms\Components\Select::make('patient_id')
                            ->label('Patient')
                            ->relationship('patient', 'first_name', function (\Illuminate\Database\Eloquent\Builder $query) {
                                $tenantId = \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id;
                                $query->when($tenantId, fn ($q) => $q->where('practice_id', $tenantId));
                            })
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->first_name} {$record->last_name} ({$record->file_number})")
                            ->searchable(['first_name', 'last_name', 'file_number'])
                            ->preload()
                            ->live()
                            ->prefixIcon('heroicon-o-user')
                            ->required(),
                        Forms\Components\Placeholder::make('patient_snapshot')
                            ->hiddenLabel()
                            ->visible(fn (Forms\Get $get) => filled($get('patient_id')))
                            ->content(fn (Forms\Get $get) => \App\Filament\Support\PatientSnapshot::render($get('patient_id'))),
                    ]),

                Forms\Components\Section::make(__('Schedule & duration'))
                    ->extraAttributes(['class' => 'dx-step'])
                    ->schema([
                        Forms\Components\DateTimePicker::make('start_time')
                            ->label('Start Date & Time')
                            ->native(false)
                            ->seconds(false)
                            ->minutesStep(15)
                            ->default(now())
                            ->prefixIcon('heroicon-o-calendar-days')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if (!$state) return;
                                try {
                                    $duration = (int) ($get('duration_minutes') ?? 30);
                                    $set('end_time', \Carbon\Carbon::parse($state)->addMinutes($duration)->format('Y-m-d H:i:s'));
                                } catch (\Throwable $e) {}
                            })
                            ->required(),

                        Forms\Components\ToggleButtons::make('duration_minutes')
                            ->label('Visit Duration')
                            ->options([
                                '15' => '15m',
                                '30' => '30m',
                                '45' => '45m',
                                '60' => '60m',
                                '90' => '90m',
                                '120' => '2h',
                            ])
                            ->inline()
                            ->grouped()
                            ->default('30')
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                $start = $get('start_time');
                                if (!$start) return;
                                try {
                                    $set('end_time', \Carbon\Carbon::parse($start)->addMinutes((int)$state)->format('Y-m-d H:i:s'));
                                } catch (\Throwable $e) {}
                            }),

                        Forms\Components\DateTimePicker::make('end_time')
                            ->label('End Date & Time')
                            ->native(false)
                            ->seconds(false)
                            ->minutesStep(15)
                            ->default(now()->addMinutes(30))
                            ->prefixIcon('heroicon-o-clock')
                            ->after('start_time')
                            ->live(onBlur: true)
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make(__('Doctor & room assignment'))
                    ->extraAttributes(['class' => 'dx-step'])
                    ->schema([
                        Forms\Components\Select::make('doctor_id')
                            ->label('Doctor')
                            ->relationship('doctor', 'name', function (\Illuminate\Database\Eloquent\Builder $query) {
                                $tenantId = \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id;
                                $query->when($tenantId, fn ($q) => $q->where('practice_id', $tenantId))
                                    ->whereHas('roles', fn ($q) => $q->where('name', 'doctor'));
                            })
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-user-circle')
                            ->required(),
                        Forms\Components\Select::make('operatory_id')
                            ->label('Room (Operatory)')
                            ->relationship('operatory', 'name', function (\Illuminate\Database\Eloquent\Builder $query) {
                                $tenantId = \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id;
                                $query->when($tenantId, fn ($q) => $q->whereHas('branch', fn ($bq) => $bq->where('practice_id', $tenantId)));
                            })
                            ->preload()
                            ->live()
                            ->prefixIcon('heroicon-o-building-office')
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'booked' => __('Booked'),
                                'arrived' => __('Arrived'),
                                'in_chair' => __('In Chair'),
                                'completed' => __('Completed'),
                                'no_show' => __('No Show'),
                                'cancelled' => __('Cancelled'),
                            ])
                            ->default('booked')
                            ->required(),

                        // Live preview of room maintenance; the save itself is guarded by a pop-up / closure error.
                        \App\Filament\Support\MaintenanceBookingFields::notice(),
                    ])->columns(3),

                Forms\Components\Section::make(__('Clinical procedure & notes'))
                    ->extraAttributes(['class' => 'dx-step'])
                    ->schema([
                        Forms\Components\TextInput::make('procedure_name')
                            ->label('Primary procedure')
                            ->placeholder(__('e.g. Crown preparation - tooth #14'))
                            ->prefixIcon('heroicon-o-wrench')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('chief_complaint')
                            ->label('Chief Complaint')
                            ->placeholder(__('e.g. Tooth sensitivity to cold, routine checkup...'))
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Clinical Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchDebounce('750ms')
            ->modifyQueryUsing(function (\Illuminate\Database\Eloquent\Builder $query) {
                if (auth()->user()->isDoctor() || auth()->user()->hasRole('doctor')) {
                    $query->where('doctor_id', auth()->id());
                }
            })
            ->columns([
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Date & Time')
                    ->dateTime('D, d M Y h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('patient.first_name')
                    ->label('Patient')
                    ->formatStateUsing(fn ($state, \App\Models\Appointment $record): string => "{$record->patient?->first_name} {$record->patient?->last_name}")
                    ->description(fn (\App\Models\Appointment $record): ?string => $record->patient?->file_number ? "File #{$record->patient->file_number}" : null)
                    ->searchable(query: function (\Illuminate\Database\Eloquent\Builder $query, string $search): \Illuminate\Database\Eloquent\Builder {
                        return $query->whereHas('patient', function ($q) use ($search) {
                            $q->where('first_name', 'like', "%{$search}%")
                              ->orWhere('last_name', 'like', "%{$search}%")
                              ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])
                              ->orWhere('file_number', 'like', "%{$search}%")
                              ->orWhere('phone', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(query: fn ($query, $direction) => $query->orderBy(
                        \App\Models\Patient::select('first_name')->whereColumn('patients.id', 'appointments.patient_id'),
                        $direction
                    )),
                Tables\Columns\TextColumn::make('doctor.name')
                    ->label('Doctor')
                    ->sortable(),
                Tables\Columns\TextColumn::make('operatory.name')
                    ->label('Operatory / Room')
                    ->placeholder(__('None')),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'booked' => 'gray',
                        'arrived' => 'info',
                        'in_chair' => 'warning',
                        'completed' => 'success',
                        'cancelled', 'no_show' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\Filter::make('appointment_date')
                    ->form([
                        Forms\Components\DatePicker::make('date')
                            ->label('Filter by Day')
                            ->native(false),
                    ])
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        return $query->when(
                            $data['date'] ?? null,
                            function (\Illuminate\Database\Eloquent\Builder $q, $date) {
                                $start = \Illuminate\Support\Carbon::parse($date, 'Africa/Cairo')->startOfDay()->utc();
                                $end = \Illuminate\Support\Carbon::parse($date, 'Africa/Cairo')->endOfDay()->utc();
                                return $q->whereBetween('start_time', [$start, $end]);
                            }
                        );
                    }),
                Tables\Filters\SelectFilter::make('doctor_id')
                    ->label('Filter by Doctor')
                    ->relationship('doctor', 'name', fn (\Illuminate\Database\Eloquent\Builder $query) => 
                        $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id)
                              ->whereHas('roles', fn ($sq) => $sq->where('name', 'doctor'))
                    )
                    ->preload(),
                Tables\Filters\SelectFilter::make('operatory_id')
                    ->label('Filter by Room (Operatory)')
                    ->relationship('operatory', 'name', fn (\Illuminate\Database\Eloquent\Builder $query) => 
                        $query->whereHas('branch', fn ($bq) => $bq->where('practice_id', \Filament\Facades\Filament::getTenant()?->id))
                    )
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'booked' => __('Booked'),
                        'arrived' => __('Arrived'),
                        'in_chair' => __('In Chair'),
                        'completed' => __('Completed'),
                        'no_show' => __('No Show'),
                        'cancelled' => __('Cancelled'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                // WhatsApp opens with a ready message; staff press send (nothing is sent by the server).
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('wa_confirm')
                        ->label('Send confirmation')
                        ->url(fn (\App\Models\Appointment $record) => \App\Services\WhatsAppLink::forAppointment($record, 'appointment_confirmation'))
                        ->openUrlInNewTab(),
                    Tables\Actions\Action::make('wa_remind')
                        ->label('Send reminder')
                        ->url(fn (\App\Models\Appointment $record) => \App\Services\WhatsAppLink::forAppointment($record, 'appointment_reminder'))
                        ->openUrlInNewTab(),
                ])
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->visible(fn () => \Filament\Facades\Filament::getTenant()?->hasFeature('whatsapp') ?? false),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppointments::route('/'),
            'create' => Pages\CreateAppointment::route('/create'),
            'edit' => Pages\EditAppointment::route('/{record}/edit'),
        ];
    }
}
