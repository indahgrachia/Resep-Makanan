@props([
    'href' => route('home'),
])

<a href="{{ $href }}" {{ $attributes->class('inline-flex items-center gap-2 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-terakota') }}>
    <span class="flex size-9 items-center justify-center rounded-xl bg-terakota text-white shadow-card">
        <x-app-logo-icon class="size-5" />
    </span>
    <span class="font-display text-xl font-semibold leading-none tracking-tight">
        Resep<span class="text-terakota dark:text-terakota-400">Masakan</span>
    </span>
</a>
