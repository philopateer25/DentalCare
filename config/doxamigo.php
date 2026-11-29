<?php

declare(strict_types=1);

/*
 * Public marketing site contact details. Values come from the environment only
 * and are validated in App\Http\Controllers\WelcomeController before they reach
 * the page, so a bad value is dropped instead of rendered.
 */
return [
    'contact' => [
        'whatsapp' => env('DOXAMIGO_WHATSAPP'),   // e.g. 201001234567 (digits, country code first)
        'phone' => env('DOXAMIGO_PHONE'),         // e.g. +20 100 123 4567
        'email' => env('DOXAMIGO_EMAIL'),         // e.g. hello@doxamigo.com
        'hours' => env('DOXAMIGO_HOURS'),         // e.g. Sun–Thu, 10:00–18:00
    ],
];
