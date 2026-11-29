<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\Practice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductionBootstrapSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Regression tests for the three critical findings of the run-1 security audit.
 */
class CriticalAuthRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Practice $practice;

    protected User $clinicAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        foreach (['developer', 'super_admin', 'clinic_admin', 'doctor', 'secretary'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $this->practice = Practice::create(['name' => 'Practice Alpha', 'currency' => 'EGP']);
        $this->clinicAdmin = User::create([
            'practice_id' => $this->practice->id,
            'name' => 'Admin Alpha',
            'email' => 'admin@practice-a.test',
            'password' => bcrypt('admin-alpha-pass'),
        ]);
        $this->clinicAdmin->assignRole('clinic_admin');
    }

    private function actAsInAdminPanel(User $user): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($this->practice);
    }

    public function test_quick_login_route_no_longer_exists(): void
    {
        $this->get('/quick-login?redirect=https://attacker.example')->assertNotFound();
        $this->assertGuest();
    }

    public function test_register_and_auth_aliases_redirect_to_filament_login_without_authenticating(): void
    {
        foreach (['/register', '/auth/Register', '/auth/Login'] as $path) {
            $this->get($path)->assertRedirect(route('filament.admin.auth.login'));
        }
        $this->assertGuest();
    }

    public function test_clinic_admin_cannot_create_user_with_platform_role(): void
    {
        $this->actAsInAdminPanel($this->clinicAdmin);
        $superAdminId = Role::findByName('super_admin')->id;

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Probe',
                'email' => 'probe@practice-a.test',
                'password' => 'probe-pass-123',
                'roles' => [$superAdminId],
            ])
            ->call('create')
            ->assertHasFormErrors(['roles']);

        $this->assertDatabaseMissing('users', ['email' => 'probe@practice-a.test']);
        $this->assertSame(0, User::role('super_admin')->count());
    }

    public function test_clinic_admin_cannot_escalate_own_account_to_platform_role(): void
    {
        $this->actAsInAdminPanel($this->clinicAdmin);
        $developerId = Role::findByName('developer')->id;

        Livewire::test(EditUser::class, ['record' => $this->clinicAdmin->getRouteKey()])
            ->fillForm(['roles' => [$developerId]])
            ->call('save')
            ->assertHasFormErrors(['roles']);

        $this->assertFalse($this->clinicAdmin->fresh()->hasAnyRole(['developer', 'super_admin']));
    }

    public function test_clinic_admin_can_still_assign_clinic_roles(): void
    {
        $this->actAsInAdminPanel($this->clinicAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'New Doctor',
                'email' => 'newdoc@practice-a.test',
                'password' => 'newdoc-pass-123',
                'roles' => [Role::findByName('doctor')->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'newdoc@practice-a.test')->firstOrFail()->hasRole('doctor'));
    }

    public function test_super_admin_can_still_assign_platform_roles(): void
    {
        $super = User::create([
            'practice_id' => $this->practice->id,
            'name' => 'Super',
            'email' => 'super@practice-a.test',
            'password' => bcrypt('super-pass-123'),
        ]);
        $super->assignRole('super_admin');
        $this->actAsInAdminPanel($super);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Second Super',
                'email' => 'super2@practice-a.test',
                'password' => 'super2-pass-123',
                'roles' => [Role::findByName('super_admin')->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'super2@practice-a.test')->firstOrFail()->hasRole('super_admin'));
    }

    public function test_production_database_seed_creates_no_known_password_accounts(): void
    {
        User::query()->delete();
        $this->app['env'] = 'production';

        // Invoke the seeder class directly: `db:seed` would prompt for production confirmation.
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();

        $this->assertSame(1, User::count(), 'Only the single bootstrap admin should exist.');
        $admin = User::firstOrFail();
        $this->assertTrue($admin->hasRole('clinic_admin'));
        $this->assertFalse($admin->hasAnyRole(['developer', 'super_admin']));

        foreach (['dev@clinic.com', 'super@clinic.com', 'admin@clinic.com', 'admin@dentalcare.com'] as $demoEmail) {
            $this->assertDatabaseMissing('users', ['email' => $demoEmail]);
        }
        $this->assertFalse(Auth::validate(['email' => $admin->email, 'password' => 'password']));
    }

    public function test_bootstrap_seeder_does_not_add_admin_when_users_exist(): void
    {
        $before = User::count();

        $this->seed(ProductionBootstrapSeeder::class);

        $this->assertSame($before, User::count());
    }
}
