<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Practice;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Production-safe first-install seed: roles, reference catalogs, one empty
 * practice and a single clinic admin. No account is ever created with a
 * password that appears in source.
 */
class ProductionBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['developer', 'super_admin', 'clinic_admin', 'doctor', 'secretary'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $this->call([
            DentalCatalogSeeder::class,
            EyeCatalogSeeder::class,
        ]);

        if (User::query()->exists()) {
            $this->command?->info('Users already exist; no initial admin created.');

            return;
        }

        $practice = Practice::firstOrCreate(
            ['name' => 'My Clinic'],
            [
                'currency' => 'EGP',
                'locale' => 'en',
                'timezone' => 'Africa/Cairo',
                'is_active' => true,
            ]
        );

        $email = (string) env('INITIAL_ADMIN_EMAIL', 'admin@clinic.local');
        $suppliedPassword = (string) env('INITIAL_ADMIN_PASSWORD', '');
        $password = $suppliedPassword !== '' ? $suppliedPassword : Str::password(20, symbols: false);

        $admin = User::create([
            'name' => 'Clinic Administrator',
            'email' => $email,
            'password' => Hash::make($password),
            'practice_id' => $practice->id,
        ]);
        $admin->assignRole('clinic_admin');

        $this->command?->warn('INITIAL ADMIN EMAIL: '.$email);
        if ($suppliedPassword === '') {
            $this->command?->warn('INITIAL ADMIN PASSWORD: '.$password.'  (shown once - store it and change it after first login)');
        }
    }
}
