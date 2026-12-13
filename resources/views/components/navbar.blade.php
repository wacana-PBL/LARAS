@php
    $admin = $variant === 'admin';
    $orange = $variant === 'orange';
@endphp

<header class="sticky top-0 z-40 flex min-h-[92px] items-center py-3.5 font-sans max-[1340px]:min-h-0 max-[1340px]:flex-wrap max-[1340px]:gap-x-5 max-[1340px]:gap-y-4">
    <div class="navbar-fade pointer-events-none absolute inset-x-0 -top-7 -bottom-6 -z-10 bg-gradient-to-b from-white via-white/90 to-white/0 backdrop-blur-md" aria-hidden="true"></div>
    <a class="font-display text-[40px] leading-none whitespace-nowrap text-black max-[1101px]:text-[32px] max-[901px]:text-[28px] max-[421px]:text-[22px]"
       href="{{ route('dashboard') }}">LARAS</a>

    <nav @class([
        'flex min-w-0 shrink-0',
        $admin
            ? 'ml-[106px] gap-[36px] max-[1340px]:order-3 max-[1340px]:ml-0 max-[1340px]:flex-[1_0_100%] max-[1340px]:flex-wrap max-[1340px]:gap-x-6 max-[1340px]:gap-y-3 max-[421px]:gap-x-3.5 max-[421px]:gap-y-2.5'
            : 'ml-[72px] gap-[38px] max-[1340px]:order-3 max-[1340px]:ml-0 max-[1340px]:flex-[1_0_100%] max-[1340px]:flex-wrap max-[1340px]:gap-6 max-[421px]:gap-4',
    ])" aria-label="Navigasi utama">
        @foreach ($items as $item)
            @if (count($item['children']) > 0)
                {{-- Menu dropdown: tombol induk hanya membuka daftar, tidak berpindah halaman. --}}
                <div class="relative shrink-0" data-nav-dropdown>
                    <button @class([
                        'inline-flex cursor-pointer items-center gap-1.5 text-[20px] leading-normal whitespace-nowrap transition-colors max-[1101px]:text-[17px] max-[901px]:text-[15px] max-[421px]:text-[13px]',
                        'font-semibold text-brand' => $item['active'],
                        'text-ink hover:text-brand' => ! $item['active'],
                    ])
                            type="button"
                            data-nav-dropdown-toggle
                            aria-expanded="false"
                            aria-haspopup="true">
                        {{ $item['label'] }}
                        <svg class="size-4 shrink-0 max-[901px]:size-[13px]" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" data-nav-dropdown-icon>
                            <path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div class="absolute top-[calc(100%+12px)] left-0 z-50 w-[248px] overflow-hidden rounded-xl border border-line bg-white p-2 shadow-[0_18px_40px_-14px_rgba(2,1,0,0.35)]"
                         data-nav-dropdown-panel
                         role="menu">
                        @foreach ($item['children'] as $child)
                            <a @class([
                                'block rounded-lg px-3.5 py-2.5 text-[15px] leading-snug transition-colors max-[901px]:text-[14px]',
                                'bg-brand-soft font-semibold text-brand' => $child['active'],
                                'text-ink hover:bg-brand-soft' => ! $child['active'],
                            ])
                               href="{{ $child['href'] }}"
                               role="menuitem"
                               @if ($child['active']) aria-current="page" @endif>{{ $child['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            @else
                <a @class([
                    'text-[20px] leading-normal whitespace-nowrap transition-colors max-[1101px]:text-[17px] max-[901px]:text-[15px] max-[421px]:text-[13px]',
                    'font-semibold text-brand' => $item['active'],
                    'text-ink hover:text-brand' => ! $item['active'],
                ])
                   href="{{ $item['href'] }}"
                   @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endif
        @endforeach
    </nav>

    <div @class([
        'relative ml-auto flex h-[92px] items-center gap-[29px] rounded-full pr-[21px] pl-[31px] transition-colors duration-200 max-[1101px]:h-[72px] max-[1101px]:gap-5 max-[1101px]:pr-4 max-[1101px]:pl-[22px] max-[421px]:h-[38px] max-[421px]:gap-2.5 max-[421px]:pr-1 max-[421px]:pl-2',
        'bg-brand hover:bg-brand-dark' => $orange,
        'bg-stage hover:bg-brand' => ! $orange,
    ])>
        <x-notification-menu :items="$notifications" :unread="count(array_filter($notifications, fn ($notification) => $notification['unread']))" />

        <button class="flex size-12 items-center justify-center rounded-lg bg-danger text-white transition-colors hover:bg-danger-dark max-[1101px]:size-10 max-[1101px]:rounded-[7px] max-[421px]:size-7 max-[421px]:rounded-md"
                type="button" aria-label="Keluar" data-notif-open="logout-confirm">
            <svg class="size-[35px] max-[1101px]:size-[27px] max-[421px]:size-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M9.4 3.9H6.2a1.9 1.9 0 0 0-1.9 1.9v12.4a1.9 1.9 0 0 0 1.9 1.9h3.2" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                <path d="M11.4 12h8.4M16.2 8.4 19.8 12l-3.6 3.6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>
        <a class="flex size-[71px] shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted text-white/90 transition-colors hover:bg-ink-panel hover:text-white max-[1101px]:size-[54px] max-[421px]:size-[30px]"
           href="{{ route('profile.edit') }}" aria-label="{{ $admin ? 'Buka profil admin' : 'Buka profil' }}" title="Profil">
            <svg class="size-[42px] translate-y-[4px] max-[1101px]:size-[32px] max-[1101px]:translate-y-[3px] max-[421px]:size-[18px] max-[421px]:translate-y-[2px]"
                 viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <circle cx="12" cy="8.5" r="4" />
                <path d="M4.5 20.5a7.5 7.5 0 0 1 15 0" />
            </svg>
        </a>
    </div>
</header>

{{-- Dialog di luar <header>: backdrop-blur di header membuat elemen fixed terkurung di dalamnya. --}}
<x-notif-dialog id="logout-confirm" title="Keluar" tone="stage" :actions="[
    ['label' => 'Batal', 'variant' => 'secondary', 'act' => 'close'],
    ['label' => 'Keluar', 'act' => 'submit:#logout-form'],
]">
    Yakin ingin keluar dari akun ini?
</x-notif-dialog>
