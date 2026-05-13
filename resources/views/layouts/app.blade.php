<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'EduStock') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900">
        <div class="min-h-screen lg:flex">
            <x-sidebar />

            <div class="min-w-0 flex-1">
                <x-topbar />

                @if (session('impersonator_id'))
                    <div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:px-6 lg:px-8">
                        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3">
                            <span>You are impersonating {{ Auth::user()->name }}. Original admin: {{ session('impersonator_name') }}.</span>
                            <form method="POST" action="{{ route('impersonation.stop') }}">
                                @csrf
                                <button type="submit" class="rounded-md bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800">Stop impersonating</button>
                            </form>
                        </div>
                    </div>
                @endif

                @isset($header)
                    <header class="border-b border-slate-200 bg-white">
                        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    @if (session('status'))
                        <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            {{ session('status') }}
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        @auth
            <div id="session-warning" data-session-timeout-minutes="{{ config('session.lifetime', 30) }}" class="fixed bottom-4 right-4 hidden max-w-sm rounded-lg border border-amber-200 bg-white p-4 text-sm shadow-lg">
                <div class="font-semibold text-slate-950">Session timeout warning</div>
                <div class="mt-1 text-slate-600">Your session will expire in <span data-session-countdown>about 5 minutes</span> if there is no activity.</div>
            </div>
        @endauth
    </body>
</html>
