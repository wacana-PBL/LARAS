@extends('layouts.app')

@section('title', 'Profil — LARAS')

@php
    $inisial = \Illuminate\Support\Str::of($mahasiswa->nama_mahasiswa)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_substr($kata, 0, 1))
        ->implode('');

    $plotting = $pengajuan?->assignedRoles() ?? collect();
    $pembimbing = $plotting->where('role', 'pembimbing')->pluck('dosen')->filter();
    $penguji = $plotting
        ->filter(fn ($plot) => str_starts_with($plot->role, 'penguji'))
        ->sortBy('role');

    $tahap = match ($pengajuan?->jenis_pengajuan) {
        'seminar proposal' => 'Tahap Sempro',
        'sidang skripsi' => 'Tahap Skripsi',
        'bimbingan' => 'Tahap Bimbingan',
        'pembimbing' => 'Tahap Pengajuan Pembimbing',
        default => 'Belum Ada Pengajuan',
    };
@endphp

@section('content')
    <main class="flex min-h-screen bg-white px-[53px] pt-[25px] pb-[54px] pl-[60px] font-sans text-ink-panel max-[901px]:px-7 max-[901px]:pt-5 max-[901px]:pb-10 max-[421px]:p-4">
        <div class="mx-auto flex w-full max-w-[1327px] flex-1 flex-col">

            <x-navbar variant="orange" />

            <section class="mt-[55px] flex min-h-[123px] items-center gap-6 rounded-[15px] bg-line py-4 pr-10 pl-6 max-[901px]:mt-8 max-[901px]:flex-wrap max-[901px]:gap-4 max-[901px]:p-[18px_20px] max-[421px]:mt-6 max-[421px]:p-4">
                <span class="flex h-[91px] w-[96px] shrink-0 items-center justify-center rounded-[12px] bg-brand text-[40px] font-bold leading-none text-white max-[901px]:size-16 max-[901px]:rounded-[10px] max-[901px]:text-[26px]" aria-hidden="true">{{ $inisial }}</span>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-5">
                        <h1 class="m-0 text-[30px] font-medium leading-[1.1] text-black max-[901px]:text-[24px] max-[421px]:text-[21px]">{{ $mahasiswa->nama_mahasiswa }}</h1>
                        <span class="inline-flex h-7 items-center rounded-[57px] bg-[#5af4a5] px-3 text-[13px] font-bold leading-none whitespace-nowrap text-[#0a4619]">Mahasiswa Aktif</span>
                    </div>
                    <p class="mt-4 text-base font-light leading-[1.3] text-black max-[901px]:mt-2 max-[901px]:text-[14px] max-[421px]:text-[13px]">NIM: {{ $mahasiswa->nim }} &ndash; {{ $mahasiswa->program_studi }}</p>
                </div>

                <a class="ml-auto inline-flex h-[53px] w-[181px] shrink-0 items-center justify-center rounded-[40px] btn-primary bg-brand text-[14px] font-semibold text-black max-[901px]:h-11 max-[901px]:text-[13px] max-[421px]:ml-0 max-[421px]:w-full"
                   href="#biodata">Edit Biodata</a>
            </section>

            <section id="biodata" class="mt-[34px] rounded-[15px] bg-line p-[17px_24px_29px_21px] max-[901px]:p-[18px_20px_24px] max-[421px]:mt-5 max-[421px]:p-[16px_14px_22px]">
                <h2 class="m-0 text-[24px] font-semibold leading-none text-ink-panel max-[901px]:text-[20px] max-[421px]:text-[18px]">Data Diri &amp; Kontak Mahasiswa</h2>
                <p class="mt-4 text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]">Informasi utama identitas dan kontak aktif untuk keperluan akademik</p>
                <hr class="mt-[25px] border-0 border-t border-[#a8aaaf]">

                <form method="POST" action="{{ route('profile.update') }}" class="mt-[50px]">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-[repeat(3,minmax(0,1fr))] gap-[77px_71px] max-[1101px]:gap-6 max-[901px]:grid-cols-[repeat(2,minmax(0,1fr))] max-[901px]:gap-5 max-[761px]:grid-cols-1 max-[761px]:gap-4">
                        <div class="flex min-h-[96px] flex-col rounded-[15px] bg-white p-[15px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                            <label class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]" for="nama_mahasiswa">Nama lengkap</label>
                            <input class="mt-[13px] w-full border-0 bg-transparent p-0 text-[20px] font-normal leading-none text-black focus:ring-0 max-[901px]:text-[17px] max-[421px]:text-[16px]"
                                   id="nama_mahasiswa" name="nama_mahasiswa" type="text" value="{{ old('nama_mahasiswa', $mahasiswa->nama_mahasiswa) }}" required>
                            @error('nama_mahasiswa')
                                <span class="mt-2 text-[13px] text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex min-h-[96px] flex-col rounded-[15px] bg-white p-[15px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                            <span class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]">NIM</span>
                            <span class="mt-[13px] text-[20px] font-normal leading-none text-black max-[901px]:text-[17px] max-[421px]:text-[16px]">{{ $mahasiswa->nim }}</span>
                        </div>

                        <div class="flex min-h-[96px] flex-col rounded-[15px] bg-white p-[15px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                            <label class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]" for="program_studi">Program studi / Jurusan</label>
                            @php
                                $prodiDipilih = old('program_studi', $mahasiswa->program_studi);
                                $prodiLama = \App\Models\Mahasiswa::programStudiLama($mahasiswa->program_studi);
                            @endphp
                            <div class="relative mt-[13px]">
                                <select class="w-full cursor-pointer appearance-none border-0 bg-transparent py-0 pr-8 pl-0 text-[20px] font-normal leading-none text-black focus:ring-0 max-[901px]:text-[17px] max-[421px]:text-[16px]"
                                        id="program_studi" name="program_studi" required>
                                    <option value="" disabled @selected(blank($prodiDipilih))>Pilih program studi</option>
                                    @foreach (\App\Models\Mahasiswa::pilihanProgramStudi($mahasiswa->program_studi) as $text)
                                        <option value="{{ $text }}" @selected($prodiDipilih === $text)>{{ $text }}{{ $prodiLama && $text === $mahasiswa->program_studi ? ' (prodi lama)' : '' }}</option>
                                    @endforeach
                                </select>
                                <svg class="pointer-events-none absolute top-1/2 right-1 h-[7px] w-[14px] -translate-y-1/2 text-ink" viewBox="0 0 14 7" fill="none" aria-hidden="true">
                                    <path d="M1 1l6 5 6-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                            @error('program_studi')
                                <span class="mt-2 text-[13px] text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex min-h-[96px] flex-col rounded-[15px] bg-white p-[15px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                            <label class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]" for="email">Email mahasiswa</label>
                            <input class="mt-[13px] w-full border-0 bg-transparent p-0 text-[20px] font-normal leading-none text-black underline underline-offset-[3px] focus:ring-0 max-[901px]:text-[17px] max-[421px]:text-[16px]"
                                   id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <span class="mt-2 text-[13px] text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex min-h-[96px] flex-col rounded-[15px] bg-white p-[15px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                            <label class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]" for="no_hp">Nomor Whatsapp / HP</label>
                            <input class="mt-[13px] w-full border-0 bg-transparent p-0 text-[20px] font-normal leading-none text-black focus:ring-0 max-[901px]:text-[17px] max-[421px]:text-[16px]"
                                   id="no_hp" name="no_hp" type="text" value="{{ old('no_hp', $mahasiswa->no_hp) }}" placeholder="Belum diisi">
                            @error('no_hp')
                                <span class="mt-2 text-[13px] text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex min-h-[96px] flex-col rounded-[15px] bg-white p-[15px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                            <label class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]" for="kontak_darurat">Kontak darurat (orang tua / wali)</label>
                            <input class="mt-[13px] w-full border-0 bg-transparent p-0 text-[20px] font-normal leading-none text-black focus:ring-0 max-[901px]:text-[17px] max-[421px]:text-[16px]"
                                   id="kontak_darurat" name="kontak_darurat" type="text" value="{{ old('kontak_darurat', $mahasiswa->kontak_darurat) }}" placeholder="Belum diisi">
                            @error('kontak_darurat')
                                <span class="mt-2 text-[13px] text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="col-span-full flex min-h-[96px] flex-col rounded-[15px] bg-white p-[15px_19px] min-[1101px]:-mt-[23px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                            <label class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]" for="alamat">Alamat domisili lengkap</label>
                            <input class="mt-[13px] w-full border-0 bg-transparent p-0 text-[20px] font-normal leading-none text-black focus:ring-0 max-[901px]:text-[17px] max-[421px]:text-[16px]"
                                   id="alamat" name="alamat" type="text" value="{{ old('alamat', $mahasiswa->alamat) }}" placeholder="Belum diisi">
                            @error('alamat')
                                <span class="mt-2 text-[13px] text-red-600">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end">
                        <button class="inline-flex h-[48px] items-center justify-center rounded-[40px] bg-brand px-8 text-[14px] font-semibold text-black" type="submit">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </section>

            <section class="mt-[33px] rounded-[15px] bg-line p-[15px_24px_27px_21px] max-[901px]:p-[18px_20px_24px] max-[421px]:mt-5 max-[421px]:p-[16px_14px_22px]">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="m-0 text-[24px] font-semibold leading-none text-ink-panel max-[901px]:text-[20px] max-[421px]:text-[18px]">Detail Tugas Akhir / Proposal</h2>
                    <span class="inline-flex h-[27px] items-center rounded-[10px] bg-sand px-3 text-[16px] font-bold leading-none whitespace-nowrap text-brand max-[421px]:text-[13px]">{{ $tahap }}</span>
                </div>
                <hr class="mt-[25px] border-0 border-t border-[#a8aaaf]">

                <p class="mt-[27px] text-base leading-none text-[#555b65] max-[901px]:text-[14px]">Judul Proposal Terdaftar:</p>
                <p class="mt-[14px] text-[20px] font-normal leading-[1.5] text-black max-[901px]:text-[17px] max-[421px]:text-[15px]">
                    {{ $pengajuan?->judul_penelitian ?? 'Belum ada judul yang terdaftar.' }}
                </p>

                <div class="mt-10 grid grid-cols-[618fr_640fr] gap-[27px] max-[901px]:mt-[26px] max-[901px]:gap-4 max-[761px]:grid-cols-1">
                    <div class="flex min-h-[127px] flex-col rounded-[15px] bg-white p-[14px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                        <span class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]">Dosen Pembimbing</span>
                        @forelse ($pembimbing as $dosen)
                            <span class="mt-[18px] text-[20px] font-normal leading-[1.3] text-black max-[901px]:text-[17px] max-[421px]:text-[16px]">{{ $dosen->nama_dosen }}</span>
                            <span class="mt-3 text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]">NIDN: {{ $dosen->nidn ?? '-' }}</span>
                        @empty
                            <span class="mt-[18px] text-[20px] font-normal leading-none text-[#555b65] max-[901px]:text-[17px] max-[421px]:text-[16px]">Belum ditetapkan</span>
                        @endforelse
                    </div>

                    <div class="flex min-h-[127px] flex-col rounded-[15px] bg-white p-[14px_19px] max-[761px]:min-h-0 max-[421px]:p-[14px_16px]">
                        <span class="text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]">Dosen Penguji</span>
                        @forelse ($penguji as $plot)
                            <span class="mt-[18px] text-[20px] font-normal leading-[1.3] text-black max-[901px]:text-[17px] max-[421px]:text-[16px]">{{ $plot->dosen?->nama_dosen ?? '-' }}</span>
                            <span class="mt-3 text-base font-normal leading-none text-[#555b65] max-[901px]:text-[14px]">{{ ucfirst($plot->role) }}{{ $plot->dosen?->nidn ? ' • NIDN: '.$plot->dosen->nidn : '' }}</span>
                        @empty
                            <span class="mt-[18px] text-[20px] font-normal leading-none text-[#555b65] max-[901px]:text-[17px] max-[421px]:text-[16px]">Belum ditetapkan</span>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="mt-[33px] rounded-[15px] bg-line p-[15px_24px_27px_21px] max-[901px]:p-[18px_20px_24px] max-[421px]:mt-5 max-[421px]:p-[16px_14px_22px]">
                <h2 class="m-0 text-[24px] font-semibold leading-none text-ink-panel max-[901px]:text-[20px] max-[421px]:text-[18px]">Preferensi Tampilan</h2>
                <p class="mt-4 text-base font-normal leading-[1.4] text-[#555b65] max-[901px]:text-[14px]">
                    Pilih warna aksen yang dipakai tombol, tautan aktif, dan sorotan di seluruh halaman LARAS.
                </p>
                <hr class="mt-[25px] border-0 border-t border-[#a8aaaf]">

                <div class="mt-[26px] flex flex-wrap items-center justify-between gap-5 rounded-[15px] bg-white p-[18px_19px] max-[761px]:p-4">
                    <div class="min-w-0">
                        <p class="m-0 text-[16px] font-semibold leading-none text-ink-panel max-[421px]:text-[15px]">Warna aksen</p>
                        <p class="mt-2 mb-0 text-[13px] leading-[1.4] text-[#555b65]">Pilihan disimpan di perangkat ini dan langsung berlaku tanpa memuat ulang.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Pilihan warna aksen">
                        @foreach ([['oren', 'Oren', '#ed7a1c'], ['biru', 'Biru', '#2563eb'], ['hijau', 'Hijau', '#16a34a'], ['ungu', 'Ungu', '#7c3aed']] as [$value, $label, $swatch])
                            <button class="flex items-center gap-2 rounded-full border border-line px-3.5 py-2 text-[13px] font-medium leading-none text-ink-panel hover:border-[#a8aaaf]"
                                    type="button"
                                    data-accent-option="{{ $value }}"
                                    aria-pressed="{{ $value === 'oren' ? 'true' : 'false' }}">
                                <span class="block size-3.5 rounded-full" style="background-color: {{ $swatch }}" aria-hidden="true"></span>
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="mt-[33px] rounded-[15px] bg-line p-[15px_24px_27px_21px] max-[901px]:p-[18px_20px_24px] max-[421px]:mt-5 max-[421px]:p-[16px_14px_22px]">
                <h2 class="m-0 text-[24px] font-semibold leading-none text-ink-panel max-[901px]:text-[20px] max-[421px]:text-[18px]">Keamanan Akun</h2>
                <hr class="mt-[25px] border-0 border-t border-[#a8aaaf]">

                <div class="mt-6 rounded-[15px] bg-white p-6">
                    @include('profile.partials.update-password-form')
                </div>

                <div class="mt-6 rounded-[15px] bg-white p-6">
                    @include('profile.partials.delete-user-form')
                </div>
            </section>

        </div>
    </main>
@endsection
