@extends('layouts.app')

@section('title', 'Profil Admin — LARAS')

@section('content')
    @php
        $inisial = \Illuminate\Support\Str::of($user->email)->substr(0, 1)->upper();
        $label = 'block text-[12px] leading-[1.4] text-ink';
        $field = 'mt-1 block w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[14px] text-ink focus:border-ink focus:outline-none';
        $passwordField = 'block w-full rounded-lg border border-[#b8b8b8] bg-white py-2 pr-11 pl-3 text-[14px] text-ink focus:border-ink focus:outline-none';
    @endphp

    <x-admin-shell active="Profil">
        <div class="mt-[52px] max-[1101px]:mt-7">
            <h1 class="m-0 text-[28px] font-semibold leading-[1.5] text-ink max-[1101px]:text-[23px] max-[761px]:text-[20px] max-[421px]:text-[18px]">Profil Admin</h1>
            <p class="mt-2 text-base leading-[1.5] text-ink max-[1101px]:text-[14px]">Kelola akun, kata sandi, dan keamanan akses pengelola sistem.</p>
        </div>

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="adm-identitas">
            <div class="flex flex-wrap items-center gap-5">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-xl bg-brand text-[20px] font-semibold text-ink" aria-hidden="true">{{ $inisial }}</span>
                <div class="min-w-0">
                    <h2 class="m-0 flex flex-wrap items-center gap-2.5 text-[20px] font-medium leading-[1.5] text-ink max-[421px]:text-[17px]" id="adm-identitas">
                        {{ $user->email }}
                        <span class="rounded-full bg-sand px-3 py-0.5 text-[11px] font-semibold text-brand">Admin Aktif</span>
                    </h2>
                    <p class="mt-1 text-[14px] leading-[1.5] text-ink">Akun pengelola verifikasi pengajuan, jadwal, dan data akademik.</p>
                </div>
            </div>
        </section>

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="adm-data">
            <h2 class="m-0 text-[18px] font-semibold leading-[1.5] text-ink max-[421px]:text-[16px]" id="adm-data">Data Akun</h2>
            <p class="mt-1 text-[14px] leading-[1.45] text-ink">Email dipakai untuk masuk ke sistem.</p>

            <form class="mt-5 grid gap-4" method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')

                <div>
                    <label class="{{ $label }}" for="adm-email">Email admin</label>
                    <input class="{{ $field }}"
                           id="adm-email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username">
                    @error('email')
                        <span class="mt-1 block text-[12px] leading-[1.4] text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <span class="{{ $label }}">Peran</span>
                    <span class="mt-1 block rounded-lg border border-[#b8b8b8] bg-white/60 px-3 py-2 text-[14px] text-ink">{{ ucfirst($user->role) }}</span>
                </div>

                <div class="flex justify-end">
                    <button class="h-[44px] cursor-pointer rounded-full border-0 btn-primary bg-brand px-6 text-[14px] font-semibold text-ink" type="submit">Simpan Perubahan</button>
                </div>
            </form>
        </section>

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="adm-sandi">
            <h2 class="m-0 text-[18px] font-semibold leading-[1.5] text-ink max-[421px]:text-[16px]" id="adm-sandi">Keamanan Akun</h2>
            <p class="mt-1 text-[14px] leading-[1.45] text-ink">Ganti kata sandi secara berkala agar akun admin tetap aman.</p>

            <form class="mt-5 grid gap-4" method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')

                <div>
                    <label class="{{ $label }}" for="adm-sandi-lama">Kata sandi saat ini</label>
                    <div class="relative mt-1">
                        <input class="{{ $passwordField }}"
                               id="adm-sandi-lama" name="current_password" type="password" autocomplete="current-password" required>
                        <x-password-toggle for="adm-sandi-lama" />
                    </div>
                    @error('current_password', 'updatePassword')
                        <span class="mt-1 block text-[12px] leading-[1.4] text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="{{ $label }}" for="adm-sandi-baru">Kata sandi baru</label>
                        <div class="relative mt-1">
                            <input class="{{ $passwordField }}"
                                   id="adm-sandi-baru" name="password" type="password" autocomplete="new-password" required>
                            <x-password-toggle for="adm-sandi-baru" />
                        </div>
                        @error('password', 'updatePassword')
                            <span class="mt-1 block text-[12px] leading-[1.4] text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $label }}" for="adm-sandi-ulang">Ulangi kata sandi baru</label>
                        <div class="relative mt-1">
                            <input class="{{ $passwordField }}"
                                   id="adm-sandi-ulang" name="password_confirmation" type="password" autocomplete="new-password" required>
                            <x-password-toggle for="adm-sandi-ulang" />
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button class="h-[44px] cursor-pointer rounded-full border-0 btn-primary bg-brand px-6 text-[14px] font-semibold text-ink" type="submit">Perbarui Kata Sandi</button>
                </div>
            </form>
        </section>

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="adm-hapus">
            <h2 class="m-0 text-[18px] font-semibold leading-[1.5] text-ink max-[421px]:text-[16px]" id="adm-hapus">Hapus Akun</h2>
            <p class="mt-1 text-[14px] leading-[1.45] text-ink">Akun yang dihapus tidak bisa dipulihkan.</p>

            <details class="mt-4">
                <summary class="inline-flex h-[40px] cursor-pointer items-center rounded-full bg-danger px-5 text-[14px] font-semibold text-white">Hapus Akun</summary>

                <form class="mt-4 grid gap-4 rounded-[10px] bg-white px-5 py-4" method="POST" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('DELETE')

                    <p class="m-0 text-[14px] leading-[1.45] text-ink">Masukkan kata sandi untuk memastikan.</p>

                    <div>
                        <label class="block text-[12px] leading-[1.4] text-ink" for="adm-hapus-sandi">Kata sandi</label>
                        <input class="mt-1 block w-full rounded-lg border border-muted px-3 py-2 text-[14px] text-ink"
                               id="adm-hapus-sandi" name="password" type="password" autocomplete="current-password" required>
                        @error('password', 'userDeletion')
                            <span class="mt-1 block text-[12px] leading-[1.4] text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button class="h-[40px] cursor-pointer rounded-full border-0 bg-danger px-5 text-[14px] font-semibold text-white" type="submit">Hapus Akun Permanen</button>
                    </div>
                </form>
            </details>
        </section>
    </x-admin-shell>
@endsection
