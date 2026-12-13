@props(['validationMessage' => null])

@php
    if (request()->attributes->get('__laras_flash_toast_rendered')) {
        return;
    }

    $statusSession = session('status');
    $statusMessage = match ($statusSession) {
        'profile-updated' => 'Data profil berhasil diperbarui.',
        'password-updated' => 'Kata sandi berhasil diperbarui.',
        'verification-link-sent' => 'Tautan verifikasi baru telah dikirim ke alamat email Anda.',
        default => is_string($statusSession) && trim($statusSession) !== '' ? $statusSession : null,
    };

    $hasValidationErrors = $validationMessage && $errors->any();
    $messages = [
        'error' => session('error'),
        'warning' => $hasValidationErrors ? $validationMessage : session('warning'),
        'success' => session('success') ?? $statusMessage ?? session('200'),
        'info' => session('info'),
    ];
@endphp

@foreach ($messages as $tone => $message)
    @continue(! is_string($message) || trim($message) === '')
    @php
        request()->attributes->set('__laras_flash_toast_rendered', true);
    @endphp

    <div class="fixed inset-x-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-[60] flex items-start gap-3 rounded-xl border border-line bg-white py-2 pr-2 pl-4 text-ink-panel shadow-lg sm:inset-x-auto sm:top-24 sm:right-6 sm:bottom-auto sm:w-96"
         data-flash-toast="{{ $tone }}">
        <span @class([
            'mt-3 flex size-5 shrink-0 items-center justify-center rounded-full text-white',
            'bg-red-700' => $tone === 'error',
            'bg-amber-800' => $tone === 'warning',
            'bg-green-700' => $tone === 'success',
            'bg-indigo-700' => $tone === 'info',
        ]) aria-hidden="true">
            <svg class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                @switch($tone)
                    @case('error')
                        <path d="m5 5 6 6m0-6-6 6" />
                        @break
                    @case('warning')
                        <path d="M8 4v4m0 3.5h.01" />
                        @break
                    @case('success')
                        <path d="m4 8 2.5 2.5L12 5" />
                        @break
                    @case('info')
                        <path d="M8 4.5h.01M8 7.5v4" />
                        @break
                @endswitch
            </svg>
        </span>

        <div class="min-w-0 flex-1 py-3 wrap-anywhere" role="{{ $tone === 'error' ? 'alert' : 'status' }}">
            <p class="text-sm font-semibold leading-5">{{ $message }}</p>
            @if ($tone === 'warning' && $hasValidationErrors)
                <p class="mt-1 text-sm leading-5 text-gray-600">Lihat rincian kesalahan di halaman ini.</p>
            @endif
        </div>

        <button class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-lg text-gray-600 hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink-panel"
                type="button" data-flash-toast-close aria-label="Tutup pemberitahuan" hidden>
            <svg class="size-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="m4 4 8 8m0-8-8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
            </svg>
        </button>
    </div>

    @break
@endforeach
