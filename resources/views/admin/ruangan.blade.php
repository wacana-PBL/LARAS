@extends('layouts.app')

@section('title', 'Manajemen Ruangan — LARAS')

@section('content')
    @php
        $field = 'mt-1 block w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[14px] text-ink';
        $label = 'block text-[12px] leading-[1.4] text-ink';
    @endphp

    <x-flash-toast validation-message="Data ruangan belum tersimpan." />

    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[29px] py-5 max-[761px]:p-[16px_18px]"
                 aria-label="Manajemen ruangan">
            <div class="min-w-0 flex-[1_1_12rem]">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px]">Manajemen Ruangan</h1>
                <p class="mt-2 text-[16px] leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px]">Tambah, ubah, dan hapus ruangan sidang yang dipakai saat penjadwalan.</p>
            </div>

            <span class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg bg-sand px-3 text-[16px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:text-[14px]">{{ $ruangan->count() }} Ruangan</span>
        </section>

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-4 text-[14px] leading-[1.45] text-red-800" role="alert">
                <p class="m-0 font-semibold">Data ruangan belum tersimpan.</p>
                <ul class="mt-1 mb-0 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="ruangan-baru">
            <h2 class="m-0 text-[18px] font-semibold leading-[1.5] text-ink" id="ruangan-baru">Tambah Ruangan</h2>

            <form class="mt-5 grid gap-4 md:grid-cols-[1fr_1fr_auto]" method="POST" action="{{ route('admin.store.ruangan') }}">
                @csrf

                <div>
                    <label class="{{ $label }}" for="ruangan-kode">Kode ruangan</label>
                    <input class="{{ $field }}" id="ruangan-kode" name="kode_ruangan" type="text" value="{{ is_string($kodeLama = old('kode_ruangan')) ? $kodeLama : '' }}" required maxlength="255">
                </div>

                <div>
                    <label class="{{ $label }}" for="ruangan-gedung">Nama gedung</label>
                    <input class="{{ $field }}" id="ruangan-gedung" name="nama_gedung" type="text" value="{{ is_string($gedungLama = old('nama_gedung')) ? $gedungLama : '' }}" required maxlength="255">
                </div>

                <div class="flex items-end">
                    <button class="h-[44px] cursor-pointer rounded-lg border-0 btn-primary bg-brand px-6 text-[14px] font-semibold text-ink" type="submit">Tambah Ruangan</button>
                </div>
            </form>
        </section>

        <section class="mt-6" aria-labelledby="ruangan-daftar">
            <h2 class="m-0 text-[20px] font-medium leading-[1.5] text-ink" id="ruangan-daftar">Daftar Ruangan ({{ $ruangan->count() }})</h2>
            <p class="mt-1 text-[14px] leading-[1.45] text-muted">Ruangan yang sudah dipakai jadwal tidak dapat dihapus.</p>

            <div class="mt-4 space-y-4 md:hidden">
                @forelse ($ruangan as $item)
                    <article class="rounded-lg bg-white p-5 shadow-[inset_0_0_0_1px_#b8b8b8]">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-[1_1_11rem]">
                                <p class="m-0 text-[16px] font-medium leading-[1.5] text-ink break-words">{{ $item->kode_ruangan }}</p>
                                <p class="mt-1 m-0 text-[14px] leading-[1.45] text-muted break-words">{{ $item->nama_gedung ?: '—' }}</p>
                            </div>

                            <span class="inline-flex h-[30px] shrink-0 items-center rounded-full bg-sand px-3 text-[12px] font-semibold leading-none text-ink">Dipakai {{ $item->jadwals_count }} jadwal</span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <a class="inline-flex h-[38px] items-center rounded-lg border border-[#b8b8b8] bg-white px-4 text-[13px] font-medium text-ink"
                               href="{{ route('admin.edit.ruangan', $item) }}">Edit</a>

                            @if ($item->jadwals_count === 0)
                                <form method="POST" action="{{ route('admin.delete.ruangan', $item) }}" onsubmit="return confirm('Hapus ruangan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="h-[38px] cursor-pointer rounded-lg border-0 bg-danger px-4 text-[13px] font-semibold text-white" type="submit">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="rounded-lg bg-line p-6 text-center text-[14px] text-muted">Belum ada ruangan.</p>
                @endforelse
            </div>

            <div class="mt-4 hidden overflow-x-auto rounded-lg shadow-[inset_0_0_0_1px_#b8b8b8] md:block">
                <table class="w-full table-fixed border-collapse bg-white text-left">
                    <thead class="bg-line text-sm font-semibold text-muted">
                        <tr>
                            <th class="p-4">KODE RUANGAN</th>
                            <th class="p-4">NAMA GEDUNG</th>
                            <th class="w-36 p-4">DIPAKAI JADWAL</th>
                            <th class="w-[190px] p-4">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ruangan as $item)
                            <tr class="border-t border-line align-top">
                                <td class="p-4 font-medium text-ink break-words">{{ $item->kode_ruangan }}</td>
                                <td class="p-4 break-words">{{ $item->nama_gedung ?: '—' }}</td>
                                <td class="p-4">{{ $item->jadwals_count }}</td>
                                <td class="p-4">
                                    <div class="flex flex-wrap gap-3">
                                        <a class="inline-flex h-[38px] items-center rounded-lg border border-[#b8b8b8] bg-white px-4 text-[13px] font-medium text-ink"
                                           href="{{ route('admin.edit.ruangan', $item) }}">Edit</a>

                                        @if ($item->jadwals_count === 0)
                                            <form method="POST" action="{{ route('admin.delete.ruangan', $item) }}" onsubmit="return confirm('Hapus ruangan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="h-[38px] cursor-pointer rounded-lg border-0 bg-danger px-4 text-[13px] font-semibold text-white" type="submit">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="p-8 text-center text-muted" colspan="4">Belum ada ruangan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </x-admin-shell>
@endsection
