<x-guest-layout title="Registration Disabled">
    <div class="text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
        </div>
        <h1 class="mt-4 text-xl font-semibold text-slate-900">Account Provisioning Required</h1>
        <p class="mt-2 text-sm text-slate-600">
            Public self-registration is currently disabled. Customer accounts are created and provisioned by the <strong>GSM DIGITAL SOLUTIONS AI</strong> administrator.
        </p>
        <div class="mt-6">
            <a href="{{ route('login') }}"
               class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                Sign in to Existing Account
            </a>
        </div>
    </div>
</x-guest-layout>

