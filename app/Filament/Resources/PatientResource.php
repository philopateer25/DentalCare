<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PatientResource\Pages;
use App\Filament\Resources\PatientResource\RelationManagers;
use App\Models\Patient;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PatientResource\Forms\PatientForm;
use App\Filament\Resources\PatientResource\Tables\PatientTable;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;

class PatientResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = Patient::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Clinical Management';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema(PatientForm::schema());
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                \Filament\Infolists\Components\Tabs::make('Patient Profile')
                    ->tabs([
                        \Filament\Infolists\Components\Tabs\Tab::make(__('General Info'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                Section::make(__('Demographics'))
                                    ->schema([
                                        TextEntry::make('file_number')->label('File #'),
                                        TextEntry::make('first_name')->label('First Name'),
                                        TextEntry::make('last_name')->label('Last Name'),
                                        TextEntry::make('national_id')->label('National ID'),
                                        TextEntry::make('gender')->badge(),
                                        TextEntry::make('dob')->label('Date of Birth')->date(),
                                        TextEntry::make('phone'),
                                        TextEntry::make('whatsapp_number'),
                                        TextEntry::make('email'),
                                        TextEntry::make('emergency_contact'),
                                        TextEntry::make('status')->badge()->color(fn (string $state): string => match ($state) {
                                            'active' => 'success',
                                            'inactive' => 'warning',
                                            'archived' => 'danger',
                                            default => 'primary',
                                        }),
                                        TextEntry::make('address')->columnSpanFull(),
                                    ])->columns(3),
                            ]),

                        \Filament\Infolists\Components\Tabs\Tab::make(__('Medical History & Alerts'))
                            ->icon('heroicon-o-heart')
                            ->visible(fn () => auth()->user()->hasAnyRole(['doctor', 'clinic_admin', 'super_admin']))
                            ->schema([
                                Section::make(__('Systemic Conditions & Vitals'))
                                    ->schema([
                                        TextEntry::make('medicalHistory.blood_type')->label('Blood Type')->badge()->color('danger'),
                                        TextEntry::make('medicalHistory.diabetic_status')
                                            ->label('Diabetic Status')
                                            ->formatStateUsing(fn ($state, $record) => $record?->medicalHistory?->diabetic_status 
                                                ? 'Yes (' . ($record?->medicalHistory?->hba1c_level ?: ($record?->medicalHistory?->diabetes_type ? 'Type ' . $record?->medicalHistory?->diabetes_type : 'Active')) . ($record?->medicalHistory?->blood_sugar_reading ? ' - ' . $record?->medicalHistory?->blood_sugar_reading . ' mg/dL' : '') . ')' 
                                                : __('No'))
                                            ->badge()
                                            ->color(fn ($state) => str_starts_with((string) $state, 'Yes') ? 'danger' : 'success'),
                                        TextEntry::make('medicalHistory.hypertension_status')
                                            ->label('Hypertension')
                                            ->formatStateUsing(fn ($state, $record) => $record?->medicalHistory?->hypertension_status 
                                                ? 'Yes (' . ($record?->medicalHistory?->typical_blood_pressure ?: ($record?->medicalHistory?->blood_pressure_stage ?: 'Diagnosed')) . ')' 
                                                : __('No'))
                                            ->badge()
                                            ->color(fn ($state) => str_starts_with((string) $state, 'Yes') ? 'warning' : 'success'),
                                        TextEntry::make('medicalHistory.bleeding_disorder')
                                            ->label('Blood Thinners / Bleeding')
                                            ->formatStateUsing(fn ($state, $record) => $record?->medicalHistory?->bleeding_disorder 
                                                ? 'Yes (' . ($record?->medicalHistory?->anticoagulant_type ?: 'Active') . ($record?->medicalHistory?->inr_level ? ' - INR ' . $record?->medicalHistory?->inr_level : '') . ')' 
                                                : __('No'))
                                            ->badge()
                                            ->color(fn ($state) => str_starts_with((string) $state, 'Yes') ? 'danger' : 'success'),
                                        TextEntry::make('medicalHistory.bisphosphonate_therapy')
                                            ->label('MRONJ Bone Risk')
                                            ->formatStateUsing(fn ($state, $record) => $record?->medicalHistory?->bisphosphonate_therapy 
                                                ? 'High Risk (' . ($record?->medicalHistory?->bisphosphonate_details ?: 'Bisphosphonates') . ')' 
                                                : __('None'))
                                            ->badge()
                                            ->color(fn ($state) => str_starts_with((string) $state, 'High') ? 'danger' : 'gray'),
                                    ])->columns(5),

                                Section::make(__('Allergies'))
                                    ->schema([
                                        \Filament\Infolists\Components\IconEntry::make('medicalHistory.latex_allergy')->label('Latex Allergy')->boolean(),
                                        \Filament\Infolists\Components\IconEntry::make('medicalHistory.penicillin_allergy')->label('Penicillin Allergy')->boolean(),
                                        \Filament\Infolists\Components\IconEntry::make('medicalHistory.local_anesthetic_allergy')->label('Local Anesthetic Allergy')->boolean(),
                                    ])->columns(3),

                                Section::make(__('Additional Information'))
                                    ->schema([
                                        TextEntry::make('medicalHistory.medical_conditions_json')->label('Other Conditions')->badge(),
                                        TextEntry::make('medicalHistory.active_medications_json')->label('Active Medications')->badge(),
                                        TextEntry::make('medicalHistory.notes')->label('Health Notes')->columnSpanFull(),
                                    ])->columns(2),
                            ]),

                        \Filament\Infolists\Components\Tabs\Tab::make(__('360° Medical History'))
                            ->icon('heroicon-o-shield-check')
                            ->visible(fn () => auth()->user()->hasAnyRole(['doctor', 'clinic_admin', 'super_admin']))
                            ->schema([
                                \Filament\Infolists\Components\View::make('filament.resources.patient-resource.tabs.history-360')
                            ]),

                        \Filament\Infolists\Components\Tabs\Tab::make(__('3D Mouth Chart'))
                            ->icon('heroicon-o-sparkles')
                            ->visible(fn () => auth()->user()->hasAnyRole(['doctor', 'clinic_admin', 'super_admin']) && \Filament\Facades\Filament::getTenant()->hasFeature('3d_model'))
                            ->schema([
                                \Filament\Infolists\Components\View::make('filament.resources.patient-resource.tabs.odontogram')
                            ]),

                        \Filament\Infolists\Components\Tabs\Tab::make(__('Finance & Billing'))
                            ->icon('heroicon-o-currency-dollar')
                            ->visible(fn () => \App\Services\FeatureManager::isEnabled('finance', \Filament\Facades\Filament::getTenant()))
                            ->schema([
                                \Filament\Infolists\Components\View::make('filament.resources.patient-resource.tabs.finance')
                            ]),
                            
                        \Filament\Infolists\Components\Tabs\Tab::make(__('Lab Orders'))
                            ->icon('heroicon-o-beaker')
                            ->visible(fn () => \App\Services\FeatureManager::isEnabled('labs', \Filament\Facades\Filament::getTenant()))
                            ->schema([
                                \Filament\Infolists\Components\View::make('filament.resources.patient-resource.tabs.lab-orders')
                            ]),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => PatientTable::query($query))
            ->columns(PatientTable::columns())
            ->filters(PatientTable::filters())
            ->actions(PatientTable::actions())
            ->striped(false)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\AppointmentsRelationManager::class,
            RelationManagers\TreatmentPlansRelationManager::class,
            RelationManagers\CommunicationsRelationManager::class,
            RelationManagers\FilesRelationManager::class,
            RelationManagers\PrescriptionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPatients::route('/'),
            'create' => Pages\CreatePatient::route('/create'),
            'view' => Pages\ViewPatient::route('/{record}'),
            'edit' => Pages\EditPatient::route('/{record}/edit'),
            'chart' => Pages\ChartWorkspace::route('/{record}/chart'),
        ];
    }
}
