<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Services\LanguageHelper::direction() }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('403 - Forbidden |') }} {{ config('app.name', 'DOXamigo') }}</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full font-sans antialiased text-slate-100 bg-slate-950 flex flex-col items-center justify-center p-6 relative overflow-hidden">
    <div className="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[500px] bg-teal-500/10 blur-[140px] rounded-full pointer-events-none"></div>

    <div class="max-w-md w-full bg-slate-900/90 border border-slate-800 backdrop-blur-2xl rounded-3xl p-8 sm:p-10 shadow-2xl relative z-10 text-center space-y-6">
        <div class="mx-auto w-16 h-16 rounded-2xl bg-teal-500/10 border border-teal-500/20 flex items-center justify-center text-teal-400 font-extrabold text-2xl">
            403
        </div>

        <div class="space-y-2">
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">{{ __('Access Forbidden') }}</h1>
            <p class="text-sm text-slate-400 leading-relaxed">{{ __('You do not have permission to access this page or resource.') }}</p>
        </div>

        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="/admin" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-sm shadow-lg transition-all w-full sm:w-auto">
                {{ __('Return to Dashboard') }}
            </a>
            
            <form method="POST" action="/admin/logout" class="w-full sm:w-auto">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-sm shadow-lg transition-all border border-slate-700 w-full sm:w-auto">
                    {{ __('Sign Out') }}
                </button>
            </form>
        </div>
    </div>
</body>
</html>
