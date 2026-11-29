<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use Carbon\Carbon;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class LiveReceptionQueueWidget extends BaseWidget
{
    protected static ?int $sort = 2; // right after the calendar (ties sort by class name)
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Live Reception Queue';

    public static function canView(): bool
    {
        // Shown beside the WhatsApp intake queue (design/stitch/01-dashboard).
        return auth()->user()?->hasAnyRole(['clinic_admin', 'super_admin', 'developer', 'secretary']) ?? false;
    }

    public function table(Table $table): Table
    {
        $practiceId = \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id;

        return $table
            ->query(
                Appointment::query()
                    ->where('practice_id', $practiceId)
                    ->whereDate('start_time', Carbon::today())
                    ->whereIn('status', ['booked', 'arrived', 'in_chair', 'completed'])
                    ->orderBy('start_time', 'asc')
            )
            ->description(__('Real-time waiting room & chair triage for today'))
            ->emptyStateHeading(__('No patients in the queue'))
            ->emptyStateIcon('heroicon-o-user-group')
            ->paginated([5])
            ->columns([
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Time')
                    ->time('h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('patient.full_name')
                    ->label('Patient')
                    ->searchable()
                    ->url(fn (\App\Models\Appointment $record): string => \App\Filament\Resources\PatientResource::getUrl('view', ['record' => $record->patient_id])),
                Tables\Columns\TextColumn::make('doctor.name')
                    ->label('Doctor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('operatory.name')
                    ->label('Room'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'booked' => 'primary',
                        'arrived' => 'warning',
                        'in_chair' => 'danger',
                        'completed' => 'success',
                        default => 'secondary',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
            ])
            ->actions([
                Tables\Actions\Action::make('update_status')
                    ->label('Update Status')
                    ->icon('heroicon-o-arrow-path')
                    ->form([
                        \Filament\Forms\Components\Select::make('status')
                            ->options([
                                'booked' => __('Booked'),
                                'arrived' => __('Arrived (Waiting Room)'),
                                'in_chair' => __('In Chair'),
                                'completed' => __('Completed (Checkout)'),
                                'cancelled' => __('Cancelled'),
                            ])
                            ->required()
                            ->default(fn (Appointment $record) => $record->status),
                    ])
                    ->action(function (Appointment $record, array $data): void {
                        $record->update(['status' => $data['status']]);
                    }),
            ])
            ->recordUrl(
                fn (Appointment $record): string => \App\Filament\Resources\AppointmentResource::getUrl('edit', ['record' => $record])
            )
            ->headerActions([
                Tables\Actions\Action::make('view_all')
                    ->label('All Appointments')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(\App\Filament\Resources\AppointmentResource::getUrl('index')),
            ])
            ->paginated(false);
    }

    protected function getTableHeading(): string
    {
        return __(static::$heading);
    }
}
