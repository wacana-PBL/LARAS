@extends('layouts.app')

@section('title', '409 Konflik Data — LARAS')

@section('content')
    @php
        $dashboardUrl = \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : url('/');
        $previousUrl = url()->previous();
        $backUrl = ($previousUrl && $previousUrl !== url()->current()) ? $previousUrl : $dashboardUrl;
        $reason = (isset($exception) && filled($exception->getMessage()))
            ? $exception->getMessage()
            : 'Status data saat ini tidak mengizinkan perubahan.';
    @endphp

    <main class="flex min-h-screen flex-col items-center justify-center bg-white px-6 py-12 font-sans text-ink max-[421px]:px-4">
        <div class="w-full max-w-[640px]">
            <header class="mb-8 text-center">
                <a href="{{ $dashboardUrl }}" class="font-display text-[36px] leading-none text-ink no-underline max-[421px]:text-[28px]">LARAS</a>
            </header>

            <section class="rounded-[15px] border border-line bg-surface p-8 max-[640px]:p-6" aria-labelledby="error-409-title">
                <span class="inline-flex items-center rounded-lg bg-brand-soft px-3 py-1 text-xs font-semibold text-ink shadow-[inset_0_0_0_1px_#ed7a1c]">
                    Kode 409 · Konflik Data
                </span>

                <h1 id="error-409-title" class="mt-4 mb-0 text-[26px] font-semibold leading-[1.3] text-ink max-[640px]:text-[22px]">
                    Perubahan Tidak Dapat Diproses
                </h1>

                <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-950" role="alert">
                    {{ $reason }}
                </div>

                <p class="mt-4 mb-0 text-[15px] leading-[1.6] text-ink/80">
                    Tindakan ini ditolak karena data sedang terkunci atau sudah melewati tahap finalisasi, misalnya berita acara sidang sudah diterbitkan atau penilaian telah dikunci.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a id="error-back-link"
                       href="{{ $backUrl }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-xl btn-primary bg-brand px-5 py-2.5 text-sm font-semibold text-ink max-[480px]:w-full">
                        Kembali ke Halaman Sebelumnya
                    </a>
                    <a href="{{ $dashboardUrl }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#b8b8b8] bg-white px-5 py-2.5 text-sm font-medium text-ink transition hover:border-brand max-[480px]:w-full">
                        Ke Dashboard
                    </a>
                </div>
            </section>
        </div>
    </main>

    @push('scripts')
        <script>
            document.getElementById('error-back-link')?.addEventListener('click', (event) => {
                if (window.history.length > 1 && document.referrer) {
                    try {
                        const refUrl = new URL(document.referrer);
                        if (refUrl.origin === window.location.origin && refUrl.href !== window.location.href) {
                            event.preventDefault();
                            window.history.back();
                        }
                    } catch (error) {
                        // Biarkan navigasi href bawaan berjalan.
                    }
                }
            });
        </script>
    @endpush
@endsection
