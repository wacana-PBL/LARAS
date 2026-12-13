@php
    $dosenActive = match (true) {
        request()->routeIs('dosen.dashboard') => 'Dashboard',
        request()->routeIs('dosen.bimbingan*') => 'Bimbingan',
        request()->routeIs('dosen.pengajuan*') => 'Pengajuan',
        request()->routeIs('dosen.judul-tawaran*') => 'Judul Tawaran',
        request()->routeIs('dosen.jadwal*') => 'Jadwal',
        request()->routeIs('dosen.detail-penilaian*', 'dosen.penilaian*') => 'Penilaian',
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LARAS — Portal Dosen')</title>

    <script>
        try {
            const accent = localStorage.getItem('laras:accent');
            if (accent && accent !== 'oren') {
                document.documentElement.dataset.accent = accent;
            }
        } catch (error) {
            // localStorage bisa diblokir; biarkan warna bawaan dipakai.
        }
    </script>

    {{ Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <script type="speculationrules">
        {
            "prefetch": [
                {
                    "where": {
                        "and": [
                            { "href_matches": "/*" },
                            { "not": { "href_matches": "/logout" } },
                            { "not": { "href_matches": "/*/unduh*" } },
                            { "not": { "href_matches": "/*/pratinjau*" } },
                            { "not": { "href_matches": "/*/draft*" } },
                            { "not": { "selector_matches": "[data-no-prefetch], [download]" } }
                        ]
                    },
                    "eagerness": "conservative"
                }
            ]
        }
    </script>
</head>
<body class="bg-white font-sans text-ink antialiased">
    <div id="laras-nav-progress" class="laras-nav-progress" aria-hidden="true"></div>
    <main class="flex min-h-screen bg-white px-[53px] pt-[25px] pb-[65px] pl-[60px] font-sans text-ink max-[1101px]:p-[26px_28px_64px] max-[761px]:p-[22px_20px_48px] max-[421px]:p-[20px_16px_40px]">
        <div class="mx-auto flex w-full min-w-0 max-w-[1327px] flex-1 flex-col">
            <x-navbar :active="$dosenActive" />

            <div class="mt-8 min-w-0 flex-1 max-[1101px]:mt-6">
                @yield('content')
            </div>
        </div>
    </main>

    <x-flash-toast />
    @stack('scripts')
</body>
</html>
