@extends('layouts.dosen')

@section('content')
<div class="space-y-6 mt-2">

    @php
        $inisial = \Illuminate\Support\Str::of($dosen->nama_dosen)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn ($kata) => mb_substr($kata, 0, 1))
            ->implode('');

        $penuh = $dosen->kuota_bimbingan > 0 && $bimbinganAktif >= $dosen->kuota_bimbingan;
    @endphp

    @if (session('status') === 'profile-updated')
        <div class="bg-[#5CE889] text-gray-900 text-sm font-semibold px-5 py-3 rounded-2xl" role="status">
            Data profil berhasil diperbarui.
        </div>
    @endif

    <!-- SECTION 1: Header Profil -->
    <div class="bg-[#DFE2E6] rounded-2xl p-5 sm:px-7 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <!-- Avatar Inisial -->
            <div class="w-14 h-14 rounded-xl bg-[#EE7816] flex items-center justify-center text-white font-bold text-xl shrink-0">
                {{ $inisial }}
            </div>

            <!-- Nama & NIDN -->
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-lg sm:text-xl font-semibold text-gray-900">
                        {{ $dosen->nama_dosen }}
                    </h1>
                    <span class="bg-[#5CE889] text-gray-900 text-[11px] font-semibold px-3 py-0.5 rounded-full">
                        Dosen Aktif
                    </span>
                </div>
                <p class="text-xs text-gray-600 mt-1">
                    NIDN: {{ $dosen->nidn ?? '-' }} - {{ $bimbinganAktif }} / {{ $dosen->kuota_bimbingan }} mahasiswa bimbingan
                </p>
            </div>
        </div>

        <!-- Tombol Edit Biodata -->
        <div>
            <a href="#biodata" class="inline-flex items-center space-x-2 bg-[#EE7816] hover:bg-[#d9690d] text-white text-xs font-medium px-5 py-2.5 rounded-full transition shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                <span>Edit Biodata</span>
            </a>
        </div>
    </div>

    <!-- SECTION 2: Data Diri & Kontak Dosen -->
    <div id="biodata" class="bg-[#DFE2E6] rounded-2xl p-6 sm:p-7">
        <div>
            <h2 class="text-base font-semibold text-gray-900">Data Diri & Kontak Dosen</h2>
            <p class="text-xs text-gray-600 mt-0.5">Informasi utama identitas dan kontak aktif untuk keperluan akademik</p>
        </div>

        <hr class="border-gray-500/60 my-4">

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PATCH')

            <!-- Baris 1: 3 Kolom -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                    <label for="nama_dosen" class="block text-xs text-gray-500">Nama lengkap</label>
                    <input id="nama_dosen" name="nama_dosen" type="text" value="{{ old('nama_dosen', $dosen->nama_dosen) }}" required
                           class="block w-full border-0 bg-transparent p-0 text-sm font-medium text-gray-900 focus:ring-0 mt-1">
                    @error('nama_dosen')
                        <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                    <label for="nidn" class="block text-xs text-gray-500">NIDN</label>
                    <input id="nidn" name="nidn" type="text" value="{{ old('nidn', $dosen->nidn) }}" placeholder="Belum diisi"
                           class="block w-full border-0 bg-transparent p-0 text-sm font-medium text-gray-900 focus:ring-0 mt-1">
                    @error('nidn')
                        <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                    <label for="kuota_bimbingan" class="block text-xs text-gray-500">Batas maks. bimbingan</label>
                    <input id="kuota_bimbingan" name="kuota_bimbingan" type="number" min="1" max="100" value="{{ old('kuota_bimbingan', $dosen->kuota_bimbingan) }}" required
                           class="block w-full border-0 bg-transparent p-0 text-sm font-medium text-gray-900 focus:ring-0 mt-1">
                    @error('kuota_bimbingan')
                        <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <!-- Baris 2: 2 Kolom -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                    <label for="email" class="block text-xs text-gray-500">Email dosen</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                           class="block w-full border-0 bg-transparent p-0 text-sm font-medium text-gray-900 focus:ring-0 mt-1">
                    @error('email')
                        <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                    <label for="no_hp" class="block text-xs text-gray-500">Nomor WhatsApp / HP</label>
                    <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp', $dosen->no_hp) }}" placeholder="Belum diisi"
                           class="block w-full border-0 bg-transparent p-0 text-sm font-medium text-gray-900 focus:ring-0 mt-1">
                    @error('no_hp')
                        <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                    <span class="block text-xs text-gray-500">Status Ketersediaan</span>
                    <span class="block text-sm font-medium text-gray-900 mt-1">
                        {{ $penuh ? 'Penuh' : 'Tersedia' }}
                    </span>
                </div>
            </div>

            <!-- Baris 3: Full Width -->
            <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                <label for="alamat" class="block text-xs text-gray-500">Alamat domisili lengkap</label>
                <input id="alamat" name="alamat" type="text" value="{{ old('alamat', $dosen->alamat) }}" placeholder="Belum diisi"
                       class="block w-full border-0 bg-transparent p-0 text-sm font-medium text-gray-900 focus:ring-0 mt-1">
                @error('alamat')
                    <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div class="bg-white rounded-2xl px-5 py-3.5 shadow-2xs">
                <label for="keahlian" class="block text-xs text-gray-500">Keahlian / riset</label>
                <textarea id="keahlian" name="keahlian" rows="2" placeholder="Belum diisi"
                          class="block w-full border-0 bg-transparent p-0 text-sm font-medium text-gray-900 focus:ring-0 mt-1">{{ old('keahlian', $dosen->keahlian) }}</textarea>
                @error('keahlian')
                    <span class="block text-xs text-red-600 mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-[#EE7816] hover:bg-[#d9690d] text-white text-xs font-semibold px-6 py-2.5 rounded-full transition shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <!-- SECTION 3: Keamanan Akun -->
    <div class="bg-[#DFE2E6] rounded-2xl p-6 sm:p-7">
        <h2 class="text-base font-semibold text-gray-900">Keamanan Akun</h2>

        <hr class="border-gray-500/60 my-4">

        <div class="bg-white rounded-2xl px-6 py-5 shadow-2xs">
            @include('profile.partials.update-password-form')
        </div>

        <div class="bg-white rounded-2xl px-6 py-5 shadow-2xs mt-4">
            @include('profile.partials.delete-user-form')
        </div>
    </div>

</div>
@endsection
