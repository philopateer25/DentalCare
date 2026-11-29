<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_marketing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome/Welcome', false)
                ->has('contact')
                ->where('auth.user', null));
    }

    public function test_home_sends_strict_security_headers(): void
    {
        $response = $this->get('/');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'/", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);

        $response->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_other_web_routes_get_baseline_headers(): void
    {
        $this->get('/admin/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_valid_contact_details_are_passed_through(): void
    {
        config()->set('doxamigo.contact', [
            'whatsapp' => '+20 100 123 4567',
            'phone' => '+20 100 123 4567',
            'email' => 'hello@example.com',
            'hours' => 'Sun–Thu 10:00–18:00',
        ]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('contact.whatsapp', '201001234567')
            ->where('contact.phoneHref', 'tel:+201001234567')
            ->where('contact.email', 'hello@example.com')
            ->where('contact.hours', 'Sun–Thu 10:00–18:00'));
    }

    public function test_default_contact_details_are_published(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('contact.email', 'doxamigo1@gmail.com')
            ->where('contact.phone', '+20 122 827 7562')
            ->where('contact.whatsapp', '201228277562'));
    }

    public function test_invisible_bidi_marks_are_stripped_from_phone(): void
    {
        config()->set('doxamigo.contact.phone', "\u{202D}+20 122 8277562\u{202C}");

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('contact.phone', '+20 122 8277562')
            ->where('contact.phoneHref', 'tel:+201228277562'));
    }

    public function test_malicious_contact_values_are_dropped(): void
    {
        config()->set('doxamigo.contact', [
            'whatsapp' => 'javascript:alert(1)',
            'phone' => '"><script>alert(1)</script>',
            'email' => 'x@y.com" onmouseover="alert(1)',
            'hours' => '<img src=x onerror=alert(1)>Mon',
        ]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('contact.whatsapp', null)
            ->where('contact.phone', null)
            ->where('contact.phoneHref', null)
            ->where('contact.email', null)
            ->where('contact.hours', 'Mon'));
    }

    public function test_home_ignores_query_input(): void
    {
        $this->get('/?contact[email]=evil@example.com&dark=1"><script>')
            ->assertOk()
            ->assertDontSee('<script>alert', false)
            ->assertInertia(fn (Assert $page) => $page->where('contact.email', config('doxamigo.contact.email')));
    }
}
