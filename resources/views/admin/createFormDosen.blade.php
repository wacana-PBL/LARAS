@extends('layouts.app')

@section('title', 'Tambah Dosen — LARAS')

@section('content')
    @php
        $field = 'mt-1 block w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[14px] text-ink';
        $label = 'block text-[12px] leading-[1.4] text-ink';
        $passwordField = 'block w-full rounded-lg border border-[#b8b8b8] bg-white py-2 pr-11 pl-3 text-[14px] text-ink';
    @endphp

    <x-flash-toast validation-message="Data dosen belum tersimpan." />

    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[29px] py-5 max-[761px]:p-[16px_18px]"
                 aria-label="Tambah data dosen">
            <div class="min-w-0 flex-1">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px]">Tambah Data Dosen</h1>
                <p class="mt-2 text-[16px] leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px]">Tambahkan akun dosen pembimbing atau penguji baru ke sistem LARAS.</p>
            </div>
        </section>

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-4 text-[14px] leading-[1.45] text-red-800" role="alert">
                <p class="m-0 font-semibold">Data dosen belum tersimpan.</p>
                <ul class="mt-1 mb-0 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="dosen-baru">
            <h2 class="sr-only" id="dosen-baru">Form tambah data dosen</h2>

            <form class="grid gap-4" method="POST" action="{{ route('admin.store.dosen') }}">
                @csrf

                <div>
                    <label class="{{ $label }}" for="dosen-nama">Nama Lengkap &amp; Gelar Dosen</label>
                    <input class="{{ $field }}" id="dosen-nama" name="nama_dosen" type="text" value="{{ old('nama_dosen') }}" required placeholder="Contoh: Dr. Ahmad Fauzi, M.Kom.">
                </div>

                <div>
                    <label class="{{ $label }}" for="dosen-email">Email Akun Dosen</label>
                    <input class="{{ $field }}" id="dosen-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="off" placeholder="dosen@laras.ac.id">
                </div>

                <div>
                    <label class="{{ $label }}" for="dosen-password">Password Awal</label>
                    <div class="relative mt-1">
                        <input class="{{ $passwordField }}" id="dosen-password" name="password" type="password" required autocomplete="new-password" placeholder="Minimal 8 karakter">
                        <x-password-toggle for="dosen-password" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                    <a class="inline-flex h-[44px] items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-[14px] font-medium text-ink transition hover:bg-surface"
                       href="{{ route('admin.daftar-dosen') }}">Batal</a>
                    <button class="h-[44px] cursor-pointer rounded-lg border-0 btn-primary bg-brand px-6 text-[14px] font-semibold text-ink"
                            type="submit">Simpan Dosen</button>
                </div>
            </form>
        </section>
    </x-admin-shell>
@endsection
