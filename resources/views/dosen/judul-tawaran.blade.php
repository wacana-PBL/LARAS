@extends('layouts.dosen')

@section('title', 'Judul Tawaran — LARAS')

@section('content')
    @php
        $formAction = $judulDiubah
            ? route('dosen.judul-tawaran.update', $judulDiubah)
            : route('dosen.judul-tawaran.store');
    @endphp

    <div class="mt-2 space-y-6">

        <div class="bg-[#DFE2E6] rounded-2xl px-6 py-5 shadow-sm">
            <h1 class="text-lg sm:text-xl font-bold text-gray-900">Judul Tawaran</h1>
            <p class="text-xs sm:text-sm text-gray-700 mt-1">Judul skripsi yang Anda tawarkan. Mahasiswa yang memilih judul ini mengusulkan Anda sebagai pembimbing, lalu tetap melalui persetujuan seperti biasa.</p>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $formAction }}" class="bg-[#DFE2E6] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4" aria-labelledby="judul-form-title">
            @csrf
            @if ($judulDiubah)
                @method('PUT')
            @endif

            <h2 class="text-base sm:text-lg font-bold text-gray-900" id="judul-form-title">{{ $judulDiubah ? 'Ubah Judul Tawaran' : 'Tambah Judul Tawaran' }}</h2>

            <div>
                <label class="block text-sm font-medium text-gray-800" for="judul-tawaran-judul">Judul</label>
                <input class="mt-1 block h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900"
                       id="judul-tawaran-judul" name="judul" type="text" maxlength="255" required
                       value="{{ old('judul', $judulDiubah?->judul) }}" placeholder="Masukkan judul yang ditawarkan">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-800" for="judul-tawaran-deskripsi">Deskripsi singkat <span class="font-normal text-gray-500">(opsional)</span></label>
                <textarea class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900"
                          id="judul-tawaran-deskripsi" name="deskripsi" rows="3" maxlength="2000"
                          placeholder="Ruang lingkup, metode, atau prasyarat singkat">{{ old('deskripsi', $judulDiubah?->deskripsi) }}</textarea>
            </div>

            <div class="flex justify-end gap-3">
                @if ($judulDiubah)
                    <a href="{{ route('dosen.judul-tawaran') }}" class="rounded-xl border border-gray-300 bg-white px-5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">Batal</a>
                @endif
                <button type="submit" class="cursor-pointer rounded-xl bg-[#EE7816] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#d9690d]">
                    {{ $judulDiubah ? 'Simpan Perubahan' : 'Tambah Judul' }}
                </button>
            </div>
        </form>

        <div class="bg-[#DFE2E6] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <h2 class="text-base sm:text-lg font-bold text-gray-900">Daftar Judul ({{ $juduls->count() }})</h2>

            @forelse ($juduls as $judul)
                @php($mahasiswaTerpilih = $judul->pengajuanDisetujui->first()?->mahasiswa)
                <div class="bg-white rounded-2xl p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-judul-tawaran="{{ $judul->id }}">
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($mahasiswaTerpilih)
                                <span class="bg-green-100 text-green-700 text-[11px] font-semibold px-3 py-0.5 rounded-full">Sudah diambil</span>
                            @elseif ($judul->is_active)
                                <span class="bg-[#FDE4CE] text-[#EE7816] text-[11px] font-semibold px-3 py-0.5 rounded-full">Ditawarkan</span>
                            @else
                                <span class="bg-gray-200 text-gray-600 text-[11px] font-semibold px-3 py-0.5 rounded-full">Nonaktif</span>
                            @endif
                        </div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900 break-words">{{ $judul->judul }}</h3>
                        @if (filled($judul->deskripsi))
                            <p class="text-xs text-gray-600 break-words whitespace-pre-line">{{ $judul->deskripsi }}</p>
                        @endif
                        @if ($mahasiswaTerpilih)
                            <p class="text-xs text-gray-600">Disetujui untuk <strong class="font-semibold text-gray-800">{{ $mahasiswaTerpilih->nama_mahasiswa }}</strong> ({{ $mahasiswaTerpilih->nim ?: 'NIM belum ada' }})</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <a href="{{ route('dosen.judul-tawaran.edit', $judul) }}"
                           class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-xl transition">Ubah</a>
                        <form method="POST" action="{{ route('dosen.judul-tawaran.status', $judul) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $judul->is_active ? 0 : 1 }}">
                            <button type="submit"
                                    class="cursor-pointer bg-white border text-xs font-semibold px-4 py-2 rounded-xl transition {{ $judul->is_active ? 'border-red-300 text-red-600 hover:bg-red-50' : 'border-[#EE7816] text-[#EE7816] hover:bg-[#FDF2E9]' }}">
                                {{ $judul->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-8 text-center">
                    <p class="text-sm font-medium text-gray-800">Belum ada judul yang Anda tawarkan.</p>
                    <p class="text-xs text-gray-500 mt-1">Tambahkan judul melalui form di atas agar mahasiswa dapat memilihnya saat mengajukan pembimbing.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
