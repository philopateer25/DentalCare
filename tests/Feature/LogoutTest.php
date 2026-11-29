<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Practice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_log_out(): void
    {
        $practice = Practice::create(['name' => 'Logout Clinic', 'currency' => 'EGP', 'is_active' => true]);
        $practice->forceFill(['onboarding_completed_at' => now()])->save();
        $user = User::factory()->create(['practice_id' => $practice->id]);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('filament.admin.auth.login'));

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect();
    }

    public function test_guest_cannot_post_logout(): void
    {
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }
}
