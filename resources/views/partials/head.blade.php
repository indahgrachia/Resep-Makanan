<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
{{-- Token CSRF untuk request fetch() dari JavaScript (mis. tombol favorit) --}}
<meta name="csrf-token" content="{{ csrf_token() }}" />
<meta name="theme-color" content="#C2410C" />

<title>
    {{ filled($title ?? null) ? $title.' · Resep Masakan' : 'Resep Masakan · Dapur Hangat' }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
