<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'EduStock') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900">
        <main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-6 py-10">
            <div class="max-w-3xl">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-emerald-700 font-bold text-white">ES</span>
                    <div>
                        <p class="text-sm font-semibold uppercase text-emerald-700">EduStock</p>
                        <h1 class="text-3xl font-bold text-slate-950">School inventory and equipment borrowing management</h1>
                    </div>
                </div>

                <p class="mt-6 text-base leading-7 text-slate-600">
                    Foundation setup is ready for authentication, role-based dashboards, inventory tracking, borrowing workflows, reports, audit logs, notifications, and backups.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Open dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Log in</a>
                        <a href="{{ route('register') }}" class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Register</a>
                    @endauth
                </div>
            </div>
        </main>
    </body>
</html>
