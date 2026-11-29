<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-krem font-sans text-arang antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-6">
                <div class="flex justify-center">
                    <x-app-logo />
                </div>

                <div class="surface flex flex-col gap-6 p-6 shadow-card sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </div>

        <x-toast />

        @fluxScripts
    </body>
</html>
