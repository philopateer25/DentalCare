<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Public marketing landing page. Takes no user input and touches no tenant data;
 * the only dynamic values are operator-configured contact details, validated here.
 */
class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Welcome/Welcome', [
            'contact' => $this->contact(),
        ]);
    }

    /**
     * @return array{whatsapp: ?string, phone: ?string, phoneHref: ?string, email: ?string, hours: ?string}
     */
    private function contact(): array
    {
        // Strip invisible format characters (e.g. bidi marks pasted with phone numbers).
        $cfg = array_map(
            static fn (mixed $v): string => preg_replace('/\p{Cf}+/u', '', (string) $v) ?? '',
            (array) config('doxamigo.contact', []),
        );

        $whatsapp = preg_replace('/\D+/', '', (string) ($cfg['whatsapp'] ?? ''));
        $whatsapp = preg_match('/^\d{8,15}$/', $whatsapp) === 1 ? $whatsapp : null;

        $phone = trim((string) ($cfg['phone'] ?? ''));
        $phone = preg_match('/^\+?[0-9 ()\-]{6,20}$/', $phone) === 1 ? $phone : null;
        $phoneDigits = $phone !== null ? preg_replace('/[^\d+]/', '', $phone) : null;

        $email = trim((string) ($cfg['email'] ?? ''));
        $email = filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 120 ? $email : null;

        $hours = trim((string) ($cfg['hours'] ?? ''));
        $hours = $hours !== '' ? mb_substr(strip_tags($hours), 0, 60) : null;

        return [
            'whatsapp' => $whatsapp,
            'phone' => $phone,
            'phoneHref' => $phoneDigits !== null ? 'tel:'.$phoneDigits : null,
            'email' => $email,
            'hours' => $hours,
        ];
    }
}
