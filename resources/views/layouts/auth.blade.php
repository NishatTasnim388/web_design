{{--
    Layout for Login and Register.
    On a computer: a coloured panel on the left and the form on the right.
    On a phone: only the form.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <x-head />
</head>
<body class="min-h-screen bg-white font-sans text-gray-700 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">

        {{-- 1. Left panel (only on large screens: hidden lg:flex) --}}
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-violet-700 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            {{-- Soft decorative circles --}}
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>
            <div class="absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-violet-400/20 blur-3xl"></div>

            <x-logo dark class="relative" />

            <div class="relative max-w-md">
                <h2 class="text-3xl font-bold leading-tight">Your website project, from order to delivery, in one place.</h2>
                <ul class="mt-8 space-y-4 text-brand-100">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 items-center justify-center rounded-full bg-white/15"><x-icon name="check" class="h-4 w-4 text-white" /></span>
                        Get a clear price and deadline before you pay anything.
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 items-center justify-center rounded-full bg-white/15"><x-icon name="check" class="h-4 w-4 text-white" /></span>
                        Pay only 30% to start, the rest after you approve the preview.
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 items-center justify-center rounded-full bg-white/15"><x-icon name="check" class="h-4 w-4 text-white" /></span>
                        Follow every step of your order from your dashboard.
                    </li>
                </ul>
            </div>

            <p class="relative text-sm text-brand-200">© {{ date('Y') }} {{ config('company.name') }}</p>
        </div>

        {{-- 2. The form --}}
        <div class="flex items-center justify-center px-4 py-12 sm:px-8">
            <div class="w-full max-w-md">
                <x-logo class="mb-10 lg:hidden" />
                @yield('content')
            </div>
        </div>

    </div>
</body>
</html>
