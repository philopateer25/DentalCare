@php
    $doxLocale = \App\Services\LanguageHelper::currentLocale();
    $doxI18n = [
        'locale' => $doxLocale,
        'dir' => \App\Services\LanguageHelper::direction($doxLocale),
        'messages' => \App\Services\LanguageHelper::getFrontendTranslations($doxLocale),
    ];
@endphp
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">window.__DOX_I18N__ = {!! json_encode($doxI18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
