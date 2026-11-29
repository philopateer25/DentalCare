<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Practice;
use App\Models\User;
use App\Services\LanguageHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ArabicLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected Practice $practice;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Role::firstOrCreate(['name' => 'clinic_admin']);
        $this->practice = Practice::create(['name' => 'Arabic Clinic', 'currency' => 'EGP']);
        $this->admin = User::create([
            'practice_id' => $this->practice->id,
            'name' => 'Admin',
            'email' => 'admin@arabic-clinic.test',
            'password' => bcrypt('arabic-clinic-pass'),
        ]);
        $this->admin->assignRole('clinic_admin');
    }

    public function test_locale_switch_persists_to_session_and_user(): void
    {
        $this->actingAs($this->admin)->get('/locale/ar')->assertRedirect();

        $this->assertSame('ar', session('locale'));
        $this->assertSame('ar', $this->admin->fresh()->locale);
    }

    public function test_admin_panel_renders_arabic_rtl_with_translated_navigation(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['locale' => 'ar'])
            ->get("/admin/{$this->practice->id}/patients");

        $response->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('دليل المرضى')        // page title (Patients Directory)
            ->assertSee('الإدارة السريرية')   // navigation group (Clinical Management)
            ->assertSee('رقم الملف')          // table column (File number)
            ->assertSee('window.__DOX_I18N__', false);
    }

    public function test_admin_panel_stays_english_by_default(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['locale' => 'en'])
            ->get("/admin/{$this->practice->id}/patients")
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Patients Directory')
            ->assertDontSee('دليل المرضى');
    }

    public function test_frontend_payload_contains_arabic_messages(): void
    {
        $messages = LanguageHelper::getFrontendTranslations('ar');

        $this->assertSame('لوحة التحكم', $messages['nav_dashboard']);
        $this->assertSame('جارٍ تحميل مخطط الأسنان…', $messages['Loading dental chart…']);
    }

    public function test_arabic_json_preserves_every_placeholder(): void
    {
        $translations = json_decode((string) file_get_contents(lang_path('ar.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($translations as $key => $value) {
            preg_match_all('/:[a-z_]+\b/', (string) $key, $expected);
            foreach ($expected[0] as $placeholder) {
                if (preg_match('/[a-z]:[a-z]/i', (string) $key)) {
                    continue; // e.g. "backup:restore", URLs — not placeholders
                }
                $this->assertStringContainsString($placeholder, $value, "Missing {$placeholder} in Arabic for: {$key}");
            }
        }
    }

    public function test_laravel_core_messages_are_translated(): void
    {
        app()->setLocale('ar');

        $this->assertSame('حقل الاسم مطلوب.', __('validation.required', ['attribute' => 'الاسم']));
        $this->assertSame('بيانات الدخول هذه لا تطابق سجلاتنا.', __('auth.failed'));
        $this->assertSame('تم حجز المتابعة', Lang::get('Follow-up booked'));
    }
}
