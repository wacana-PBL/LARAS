@extends('layouts.app')

@section('title', 'Edit Ruangan — LARAS')

@section('content')
    @php
        $field = 'mt-1 block w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[14px] text-ink';
        $label = 'block text-[12px] leading-[1.4] text-ink';
    @endphp

    <x-flash-toast validation-message="Data ruangan belum tersimpan." />

    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[29px] py-5 max-[761px]:p-[16px_18px]">
            <h1 class="m-0 min-w-0 flex-[1_1_12rem] text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px]">Edit Ruangan</h1>

            <a class="inline-flex h-11 max-w-full shrink-0 items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-[15px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:text-[14px]"
               href="{{ route('admin.ruangan') }}">Kembali ke Daftar Ruangan</a>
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
            <form class="grid gap-4 md:grid-cols-2" method="POST" action="{{ route('admin.update.ruangan', $ruangan) }}">
                @csrf
                @method('PUT')

                <div>
                    <label class="{{ $label }}" for="ruangan-kode">Kode ruangan</label>
                    <input class="{{ $field }}" id="ruangan-kode" name="kode_ruangan" type="text" value="{{ is_string($kodeLama = old('kode_ruangan', $ruangan->kode_ruangan)) ? $kodeLama : $ruangan->kode_ruangan }}" required maxlength="255">
                </div>

                <div>
                    <label class="{{ $label }}" for="ruangan-gedung">Nama gedung</label>
                    <input class="{{ $field }}" id="ruangan-gedung" name="nama_gedung" type="text" value="{{ is_string($gedungLama = old('nama_gedung', $ruangan->nama_gedung)) ? $gedungLama : $ruangan->nama_gedung }}" required maxlength="255">
                </div>

                <div class="flex justify-end md:col-span-2">
                    <button class="h-[44px] cursor-pointer rounded-lg border-0 btn-primary bg-brand px-6 text-[14px] font-semibold text-ink" type="submit">Simpan Perubahan</button>
                </div>
            </form>
        </section>
    </x-admin-shell>
@endsection
