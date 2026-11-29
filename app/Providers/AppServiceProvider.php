<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One license/clock instance per request or process, so the signed
        // payload is read and verified once rather than on every feature check.
        $this->app->singleton(\App\Services\TamperProofClock::class);
        $this->app->singleton(\App\Services\LicenseManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_contains(config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        
        \App\Models\TreatmentProcedure::observe(\App\Observers\TreatmentProcedureObserver::class);
        \App\Models\Appointment::observe(\App\Observers\AppointmentObserver::class);
        \App\Models\Practice::observe(\App\Observers\PracticeObserver::class);

        // Read-only / locked license mode. Registered first: Gate::before
        // callbacks run in order and the super-admin rule below would
        // otherwise allow every write.
        \App\Services\Licensing\ReadOnlyGuard::register();

        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->hasAnyRole(['developer', 'super_admin']) ? true : null;
        });

        \Filament\Tables\Table::configureUsing(function (\Filament\Tables\Table $table): void {
            $table->searchDebounce('750ms');
        });

        // i18n: every Filament label (explicit or auto-generated from the field name) goes through __(),
        // so lang/{locale}.json covers forms, tables, filters, infolists and actions without per-call wrapping.
        \Filament\Forms\Components\Component::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Infolists\Components\Component::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Tables\Columns\Column::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Tables\Filters\BaseFilter::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Actions\StaticAction::configureUsing(fn ($c) => $c->translateLabel());
        // Raw enum states (e.g. "in_chair", "paid") render translated by default; explicit
        // formatStateUsing()/money()/date() calls on a column replace this formatter.
        $translateState = fn ($state) => is_string($state) && $state !== '' ? __($state) : $state;
        \Filament\Tables\Columns\TextColumn::configureUsing(fn ($c) => $c->formatStateUsing($translateState));
        \Filament\Infolists\Components\TextEntry::configureUsing(fn ($c) => $c->formatStateUsing($translateState));

        if (class_exists(\Illuminate\Foundation\Console\ServeCommand::class)) {
            \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables = array_merge(
                \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables,
                [
                    'SystemRoot',
                    'SystemDrive',
                    'windir',
                    'TEMP',
                    'TMP',
                    'USERPROFILE',
                    'LOCALAPPDATA',
                    'APPDATA',
                    'ProgramData',
                    'ALLUSERSPROFILE',
                    'COMPUTERNAME',
                    'ComSpec',
                ]
            );
        }
    }
}
