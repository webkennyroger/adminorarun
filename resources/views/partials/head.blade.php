<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ $title ?? 'Home' }} | {{ config('app.name') }}</title>

<script>
    // Theme initialization to prevent flash
    (function () {
        const theme = localStorage.getItem('theme') || 'system';
        if (theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();
</script>

<!-- Leaflet CSS (Free maps - OpenStreetMap) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<!-- Leaflet JS loaded BEFORE Alpine/Livewire to avoid race condition -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

@vite(['resources/css/app.css', 'resources/js/app.js'])


@livewireStyles
@stack('styles')
