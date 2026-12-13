@extends('layouts.app')

@section('title', 'Edit Dosen — LARAS')

@section('content')
    @php
        $field = 'mt-1 block w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[14px] text-ink';
        $label = 'block text-[12px] leading-[1.4] text-ink';
    @endphp

    <x-flash-toast validation-message="Data dosen belum tersimpan." />

    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[29px] py-5 max-[761px]:p-[16px_18px]">
            <div class="min-w-0 flex-[1_1_12rem]">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px]">Detail &amp; Edit Data Dosen</h1>
                <p class="mt-1 m-0 text-[15px] leading-[1.5] text-ink max-[1101px]:text-[14px]">Perbarui informasi nama maupun kredensial akun dosen.</p>
            </div>

            <a class="inline-flex h-11 max-w-full shrink-0 items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-[15px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:text-[14px]"
               href="{{ route('admin.daftar-dosen') }}">Kembali ke Daftar Dosen</a>
        </section>

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-4 text-[14px] leading-[1.45] text-red-800" role="alert">
                <ul class="m-0 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]">
            <form class="grid gap-4 md:grid-cols-2" method="POST" action="{{ route('admin.update.dosen', $dosen) }}">
                @csrf
                @method('PUT')

                <div class="md:col-span-2">
                    <label class="{{ $label }}" for="dosen-nama">Nama lengkap &amp; gelar dosen</label>
                    <input class="{{ $field }}" id="dosen-nama" name="nama_dosen" type="text" value="{{ is_string($namaLama = old('nama_dosen', $dosen->nama_dosen)) ? $namaLama : $dosen->nama_dosen }}" required maxlength="255">
                </div>

                <div>
                    <label class="{{ $label }}" for="dosen-email">Email akun dosen</label>
                    <input class="{{ $field }}" id="dosen-email" name="email" type="email" value="{{ is_string($emailLama = old('email', $dosen->user?->email ?? '')) ? $emailLama : ($dosen->user?->email ?? '') }}" required maxlength="255">
                </div>

                <div>
                    <label class="{{ $label }}" for="dosen-password">Password baru (kosongkan bila tetap)</label>
                    <input class="{{ $field }}" id="dosen-password" name="password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter">
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 md:col-span-2">
                    <a class="inline-flex h-[44px] items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-[14px] font-medium text-ink"
                       href="{{ route('admin.daftar-dosen') }}">Kembali</a>
                    <button class="h-[44px] cursor-pointer rounded-lg border-0 btn-primary bg-brand px-6 text-[14px] font-semibold text-ink" type="submit">Simpan Perubahan</button>
                </div>
            </form>
        </section>
    </x-admin-shell>
@endsection