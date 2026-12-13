@extends('layouts.app')

@section('title', 'Login — LARAS')

@section('content')
    <main class="flex min-h-screen flex-col items-center bg-white pt-[61px] pr-[78px] pl-6 font-sans text-[#111111] max-[769px]:px-5 max-[769px]:pt-14 max-[421px]:px-4 max-[421px]:pt-10">
        <div class="w-full max-w-[650px]">
            <header class="mb-11 text-center max-[769px]:mb-8">
                <h1 class="font-display text-[64px] font-normal leading-[1.09] text-black max-[769px]:text-[38px] max-[421px]:text-[31px]">LARAS</h1>
                <p class="mx-auto mt-[17px] max-w-[520px] text-[24px] font-light leading-normal text-black max-[769px]:text-[14px] max-[769px]:leading-[1.65] max-[421px]:text-[13px]">
                    Layanan Administrasi dan Rangkaian<br>
                    Seminar Proposal &amp; Skripsi
                </p>
            </header>

            <section class="w-full rounded-[15px] bg-surface pt-[35px] pr-[35px] pb-12 pl-[47px] max-[769px]:rounded-2xl max-[769px]:p-[26px_22px_24px] max-[421px]:rounded-[14px] max-[421px]:p-[22px_18px_20px]"
                     aria-labelledby="laras-card-title">
                <h2 id="laras-card-title" class="text-[20px] font-medium leading-[1.2] text-black">Masuk ke akun anda</h2>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form class="mt-[61px]" method="POST" action="{{ route('login') }}">
                    @csrf

                    <div>
                        <label class="mb-4 block text-[18px] font-normal leading-[1.2] text-black" for="email">Email</label>
                        <input
                            class="block h-[49px] w-full rounded-[15px] border border-transparent bg-white px-[22px] text-base font-light text-black transition-shadow placeholder:text-black focus:border-brand focus:shadow-[0_0_0_3px_rgba(237,122,28,0.18)] focus:outline-none"
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="Masukkan email anda"
                            required
                            autofocus
                            autocomplete="username"
                        >
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div class="mt-[30px] max-[421px]:mt-4">
                        <label class="mb-4 block text-[18px] font-normal leading-[1.2] text-black" for="password">Password</label>
                        <div class="relative">
                            <input
                                class="block h-[49px] w-full rounded-[15px] border border-transparent bg-white py-0 pr-[52px] pl-[22px] text-base font-light text-black transition-shadow placeholder:text-black focus:border-brand focus:shadow-[0_0_0_3px_rgba(237,122,28,0.18)] focus:outline-none"
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password anda"
                                required
                                autocomplete="current-password"
                            >
                            <button
                                class="absolute inset-y-0 right-0 flex w-[49px] cursor-pointer items-center justify-center rounded-r-[15px] border-0 bg-transparent text-black/55 hover:text-black focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand"
                                type="button"
                                data-password-toggle="password"
                                aria-label="Tampilkan password"
                                aria-pressed="false"
                            >
                                <svg data-eye-open class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M2.5 12S6 5.8 12 5.8 21.5 12 21.5 12 18 18.2 12 18.2 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                                    <circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.7" />
                                </svg>
                                <svg data-eye-closed class="hidden size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 4l16 16M9.9 5.9A9.6 9.6 0 0 1 12 5.8c6 0 9.5 6.2 9.5 6.2a17 17 0 0 1-3.1 3.9M6.3 7.6A16.6 16.6 0 0 0 2.5 12S6 18.2 12 18.2a9 9 0 0 0 3.4-.65" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <label class="mt-[18px] flex cursor-pointer items-start gap-[19px] max-[421px]:mt-5" for="consent">
                        <span class="relative mt-1 inline-flex size-[25px] shrink-0">
                            <input class="peer size-full cursor-pointer appearance-none rounded-none bg-[#d9d9d9] transition-colors checked:bg-[#f58220] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f58220]"
                                   type="checkbox" id="consent" name="consent" value="1" required
                                   @checked(old('consent'))>
                            <svg class="pointer-events-none absolute inset-0 m-auto size-3 opacity-0 peer-checked:opacity-100" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                <path d="M1.5 6.2 4.4 9.1 10.5 2.9" stroke="#111111" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span class="text-[15px] font-light leading-[1.6] text-black">
                            Saya mengakui bahwa akun yang saya gunakan merupakan milik sendiri, dan bukan mengambil atau mencuri identitas dari orang lain
                        </span>
                    </label>
                    <x-input-error :messages="$errors->get('consent')" class="mt-2" />

                    @if (Route::has('password.request'))
                        <a class="mt-4 block text-[15px] text-gray-600 underline" href="{{ route('password.request') }}">
                            {{ __('Forgot your password?') }}
                        </a>
                    @endif

                    <div class="mt-[59px] flex justify-end max-[421px]:mt-5">
                        <button id="login-submit"
                                @disabled(! old('consent'))
                                class="h-8 w-[110px] cursor-pointer rounded-[15px] btn-primary bg-brand text-[20px] font-medium leading-none text-black focus-visible:outline-2 focus-visible:outline-offset-[3px] focus-visible:outline-[#111111] disabled:cursor-not-allowed disabled:opacity-45 disabled:hover:translate-y-0 disabled:hover:shadow-none max-[421px]:w-full"
                                type="submit">Login</button>
                    </div>
                </form>
            </section>
        </div>
    </main>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const consent = document.getElementById('consent');
                const submitBtn = document.getElementById('login-submit');
                if (!consent || !submitBtn) {
                    return;
                }

                const syncLoginButton = () => {
                    submitBtn.disabled = !consent.checked;
                };

                syncLoginButton();
                consent.addEventListener('change', syncLoginButton);
                window.addEventListener('pageshow', syncLoginButton);
            });
        </script>
    @endpush
@endsection
