@props(['for'])

{{-- Tombol mata untuk kolom password; perilakunya di resources/js/app.js ([data-password-toggle]). --}}
<button type="button"
        data-password-toggle="{{ $for }}"
        aria-controls="{{ $for }}"
        aria-label="Tampilkan password"
        aria-pressed="false"
        {{ $attributes->merge(['class' => 'absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-r-lg border-0 bg-transparent text-black/55 hover:text-black focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand']) }}>
    <svg data-eye-open class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M2.5 12S6 5.8 12 5.8 21.5 12 21.5 12 18 18.2 12 18.2 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
        <circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.7" />
    </svg>
    <svg data-eye-closed class="hidden size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M4 4l16 16M9.9 5.9A9.6 9.6 0 0 1 12 5.8c6 0 9.5 6.2 9.5 6.2a17 17 0 0 1-3.1 3.9M6.3 7.6A16.6 16.6 0 0 0 2.5 12S6 18.2 12 18.2a9 9 0 0 0 3.4-.65" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
</button>
