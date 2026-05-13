<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>EduStock Maintenance</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-slate-950 text-white">
        <main class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-6 py-16">
            <p class="text-sm font-semibold uppercase tracking-wide text-emerald-300">Maintenance Mode</p>
            <h1 class="mt-3 text-3xl font-bold">EduStock is temporarily unavailable.</h1>
            <p class="mt-4 text-base leading-7 text-slate-200">{{ $message }}</p>
            @if ($endsAt)
                <p class="mt-4 text-sm text-slate-300">Expected end: {{ $endsAt }}</p>
            @endif
        </main>
    </body>
</html>
