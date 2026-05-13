<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-950">Verify your sign in</h1>
        <p class="mt-1 text-sm text-slate-600">Enter the 6-digit EduStock code sent to your email address.</p>
    </div>

    <form method="POST" action="{{ route('mfa.verify.store') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="code" :value="__('Verification code')" />
            <x-text-input id="code" class="mt-1 block w-full text-center text-lg tracking-widest" name="code" inputmode="numeric" maxlength="6" required autofocus />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between">
            <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                Verify
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('mfa.resend') }}" class="mt-4">
        @csrf
        <button type="submit" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">
            Send a new code
        </button>
    </form>
</x-guest-layout>
