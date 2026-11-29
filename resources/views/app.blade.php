<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Services\LanguageHelper::direction() }}" class="h-full {{ request('dark') == '1' ? 'dark' : '' }} bg-slate-50 dark:bg-gray-950">
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="{{ request('dark') == '1' ? 'dark' : 'light' }}">
        <title inertia>DOXamigo — Dental clinic management software</title>
        @php
            $siteUrl = rtrim((string) config('app.url'), '/');
            $siteDescription = 'Dental clinic software for Egypt and the Gulf: FDI charting, appointments, auto-invoicing, labs and WhatsApp reminders in Arabic and English. Book a free demo.';
        @endphp
        <meta name="description" content="{{ $siteDescription }}">
        <meta name="application-name" content="DOXamigo">
        <meta name="theme-color" content="#3859a8">
        <link rel="canonical" href="{{ $siteUrl }}{{ request()->getPathInfo() }}">

        <!-- Icons -->
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.json">

        <!-- Social sharing -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="DOXamigo">
        <meta property="og:title" content="DOXamigo — Run your whole dental clinic from one screen">
        <meta property="og:description" content="{{ $siteDescription }}">
        <meta property="og:url" content="{{ $siteUrl }}/">
        <meta property="og:image" content="{{ $siteUrl }}/images/marketing/dashboard.jpg">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="DOXamigo — Run your whole dental clinic from one screen">
        <meta name="twitter:description" content="{{ $siteDescription }}">
        <meta name="twitter:image" content="{{ $siteUrl }}/images/marketing/dashboard.jpg">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..800;1,9..40,400..700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">

        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            try {
                var t = localStorage.getItem('theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                } else if (t === 'light') {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        </script>

        <!-- Scripts & Styles -->
        @include('partials.i18n-script')
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="h-full font-sans antialiased text-slate-900 bg-slate-50 selection:bg-teal-500 selection:text-white dark:bg-gray-950 dark:text-gray-100 transition-colors duration-200">
        @inertia
    </body>
</html>
