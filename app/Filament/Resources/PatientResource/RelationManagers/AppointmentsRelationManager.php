<?php

namespace App\Filament\Resources\PatientResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Appointment Details'))
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->options([
                                'new_visit' => __('New Visit'),
                                'follow_up' => __('Follow Up'),
                            ])
                            ->default('new_visit')
                            ->required()
                            ->live(),

                        Forms\Components\Select::make('parent_appointment_id')
                            ->relationship('parentAppointment', 'start_time', fn (Builder $query, \Filament\Resources\RelationManagers\RelationManager $livewire) => $query->where('patient_id', $livewire->ownerRecord->id))
                            ->getOptionLabelFromRecordUsing(fn (\App\Models\Appointment $record) => $record->start_time->format('d M Y') . ' - ' . $record->chief_complaint)
                            ->label('Link to Previous Appointment')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'follow_up')
                            ->required(fn (Forms\Get $get) => $get('type') === 'follow_up'),
                            
                        Forms\Components\Select::make('practice_id')->hidden()
                            ->relationship('practice', 'name')
                            ->default(fn () => \Filament\Facades\Filament::getTenant()->id)
                            ->required()
                            ->hidden(),
                            
                        // Forms\Components\Select::make('branch_id')
                        //     ->relationship('branch', 'name')
                        //     ->default(fn () => \App\Models\Branch::first()?->id)
                        //     ->required()
                        //     ->label('Branch'),

                        Forms\Components\Select::make('operatory_id')
                            // Only this clinic's rooms (the list used to include every clinic's rooms).
                            ->relationship('operatory', 'name', fn ($query) => $query->whereHas(
                                'branch',
                                fn ($b) => $b->where('practice_id', \Filament\Facades\Filament::getTenant()?->id)
                            ))
                            ->required()
                            ->live()
                            ->rules([\App\Filament\Support\MaintenanceBookingFields::closureRule()])
                            ->label('Room (Operatory)'),

                        Forms\Components\Select::make('doctor_id')
                            ->relationship('doctor', 'name', fn ($query) => 
                                $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id)
                                    ->whereHas('roles', fn ($q) => $q->where('name', 'doctor'))
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->label('Doctor'),
                            
                        Forms\Components\DateTimePicker::make('start_time')
                            ->label('Start Date & Time')
                            ->native(false)
                            ->seconds(false)
                            ->minutesStep(15)
                            ->default(now())
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if (!$state) return;
                                $duration = (int) ($get('duration_minutes') ?? 30);
                                $set('end_time', \Carbon\Carbon::parse($state)->addMinutes($duration)->format('Y-m-d H:i:s'));
                            })
                            ->required(),

                        Forms\Components\Select::make('duration_minutes')
                            ->label('Duration')
                            ->options([
                                '15' => __('15 minutes'),
                                '30' => __('30 minutes (Standard)'),
                                '45' => __('45 minutes'),
                                '60' => __('1 hour'),
                                '90' => __('1.5 hours'),
                                '120' => __('2 hours'),
                            ])
                            ->default('30')
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                $start = $get('start_time');
                                if (!$start) return;
                                $set('end_time', \Carbon\Carbon::parse($start)->addMinutes((int)$state)->format('Y-m-d H:i:s'));
                            }),
                            
                        Forms\Components\DateTimePicker::make('end_time')
                            ->label('End Date & Time')
                            ->native(false)
                            ->seconds(false)
                            ->minutesStep(15)
                            ->default(now()->addMinutes(30))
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

                        // Room maintenance: closure callout (blocked by the operatory rule) or
                        // "something will be missing" warning that must be acknowledged.
                        \App\Filament\Support\MaintenanceBookingFields::notice(),
                        \App\Filament\Support\MaintenanceBookingFields::acknowledgement(),

                        Forms\Components\TextInput::make('consultation_fee')
                            ->numeric()
                            ->default(0)
                            ->label('Consultation Fee')
                            ->required(),
                            
                        Forms\Components\TextInput::make('chief_complaint')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('notes')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('start_time')
            ->modifyQueryUsing(function (Builder $query) {
                if (auth()->user()->isDoctor() || auth()->user()->hasRole('doctor')) {
                    $query->where('doctor_id', auth()->id());
                }
            })
            ->columns([
                Tables\Columns\TextColumn::make('start_time')
                    ->dateTime('d M Y, h:i A')
                    ->sortable()
                    ->label('Date & Time'),
                Tables\Columns\TextColumn::make('doctor.name')
                    ->label('Doctor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('operatory.name')
                    ->label('Room')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'booked' => 'info',
                        'arrived' => 'warning',
                        'in_chair' => 'primary',
                        'completed' => 'success',
                        'no_show' => 'danger',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new_visit' => 'success',
                        'follow_up' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'new_visit' => __('New'),
                        'follow_up' => __('Follow Up'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('chief_complaint')
                    ->limit(30)
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        if (!isset($data['practice_id'])) {
                            $data['practice_id'] = \Filament\Facades\Filament::getTenant()->id;
                        }
                        if (!isset($data['branch_id'])) {
                            $data['branch_id'] = \App\Models\Branch::first()?->id;
                        }
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp_reminder')
                    ->label('Send Reminder')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('Send WhatsApp Reminder'))
                    ->modalDescription(__('Are you sure you want to send a reminder to the patient via WhatsApp?'))
                    ->visible(fn () => \Filament\Facades\Filament::getTenant()?->hasFeature('whatsapp') ?? false)
                    ->action(function (\App\Models\Appointment $record) {
                        $phone = $record->patient->whatsapp_number ?? $record->patient->phone;
                        
                        if (empty($phone)) {
                            \Filament\Notifications\Notification::make()->title(__('Missing Phone Number'))->danger()->send();
                            return;
                        }
                        
                        $time = $record->start_time->format('h:i A on d M Y');
                        $message = "Hello {$record->patient->first_name}, this is a friendly reminder for your dental appointment at {$time}. Reply to confirm or cancel.";
                        
                        $phoneFormat = preg_replace('/[^0-9]/', '', $phone);
                        $url = "https://wa.me/{$phoneFormat}?text=" . urlencode($message);
                        
                        return redirect()->away($url);
                    }),
                    
                Tables\Actions\Action::make('whatsapp_instructions')
                    ->label('Post-Op Instructions')
                    ->icon('heroicon-o-document-text')
                    ->color('warning')
                    ->form([
                        Forms\Components\Textarea::make('custom_message')
                            ->label('Message Content')
                            ->default("Hello, please remember to avoid eating hot foods for the next 2 hours. Rinse with warm salt water tomorrow.")
                            ->required()
                    ])
                    ->visible(fn () => \Filament\Facades\Filament::getTenant()?->hasFeature('whatsapp') ?? false)
                    ->action(function (\App\Models\Appointment $record, array $data) {
                        $phone = $record->patient->whatsapp_number ?? $record->patient->phone;
                        
                        if (empty($phone)) {
                            \Filament\Notifications\Notification::make()->title(__('Missing Phone Number'))->danger()->send();
                            return;
                        }
                        
                        $phoneFormat = preg_replace('/[^0-9]/', '', $phone);
                        $url = "https://wa.me/{$phoneFormat}?text=" . urlencode($data['custom_message']);
                        
                        return redirect()->away($url);
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_time', 'desc');
    }
}
