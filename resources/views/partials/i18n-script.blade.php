@php
    $doxLocale = \App\Services\LanguageHelper::currentLocale();
    $doxI18n = [
        'locale' => $doxLocale,
        'dir' => \App\Services\LanguageHelper::direction($doxLocale),
        'messages' => \App\Services\LanguageHelper::getFrontendTranslations($doxLocale),
    ];
@endphp
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">window.__DOX_I18N__ = {!! json_encode($doxI18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
@if ($doxI18n['dir'] === 'rtl')
    {{-- Arabic UI font (the Latin brand fonts have no Arabic glyphs) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        html[dir="rtl"] { --font-sans: 'IBM Plex Sans Arabic', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; --font-family: 'IBM Plex Sans Arabic', 'DM Sans', ui-sans-serif, system-ui, sans-serif; }
        html[dir="rtl"] body, html[dir="rtl"] .fi-body { font-family: 'IBM Plex Sans Arabic', 'DM Sans', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>
@endif
