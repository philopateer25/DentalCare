<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // The demo seeders below create accounts with a password that is in source.
        // Never run them in production; bootstrap a single admin with a generated password instead.
        if (app()->isProduction()) {
            $this->call(ProductionBootstrapSeeder::class);

            return;
        }

        // Create ClinicData first (creates Practice + roles)
        $this->call([
            ClinicDataSeeder::class,
            MultiClinicSeeder::class,
            RoleSeeder::class,
            DentalCatalogSeeder::class,
            PatientDataSeeder::class,
            DentalInventorySeeder::class,
            DentalLabSeeder::class,
            DentalFinanceSeeder::class,
            DentalStaffAndInsuranceSeeder::class,
            OperatorySeeder::class,
            EyeCatalogSeeder::class,
            EyeInventorySeeder::class,
            EyeLabSeeder::class,
        ]);

        // Create super admin after Practice exists
        $admin = User::firstOrCreate(
            ['email' => 'admin@dentalcare.com'],
            [
                'name' => 'Dr. Michael Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'practice_id' => 1,
            ]
        );
        $admin->update(['practice_id' => 1]);
        $admin->assignRole('super_admin');
    }
}
