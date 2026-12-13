@extends('layouts.app')

@section('title', 'Manajemen Akun — LARAS')

@section('content')
    @php
        $field = 'mt-1 block w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[14px] text-ink';
        $label = 'block text-[12px] leading-[1.4] text-ink';
        $roles = ['admin' => 'Admin', 'dosen' => 'Dosen', 'mahasiswa' => 'Mahasiswa'];
        $passwordField = 'block w-full rounded-lg border border-[#b8b8b8] bg-white py-2 pr-11 pl-3 text-[14px] text-ink';
        $prodi = \App\Models\Mahasiswa::PROGRAM_STUDI;
    @endphp

    <x-flash-toast validation-message="Data akun belum tersimpan." />

    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[29px] py-5 max-[761px]:p-[16px_18px]"
                 aria-label="Manajemen akun">
            <div class="min-w-0 flex-1">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px]">Manajemen Akun</h1>
                <p class="mt-2 text-[16px] leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px]">Tambah, ubah, dan hapus akun admin, dosen, dan mahasiswa.</p>
            </div>

            <span class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg bg-sand px-3 text-[16px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:text-[14px]">{{ $user->count() }} Akun</span>

            <a class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-[15px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:text-[14px]"
               href="{{ route('admin.plotting') }}">Kembali ke Manajemen Data</a>
        </section>

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-4 text-[14px] leading-[1.45] text-red-800" role="alert">
                <p class="m-0 font-semibold">Data akun belum tersimpan.</p>
                <ul class="mt-1 mb-0 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="mt-6 rounded-[15px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="akun-baru">
            <h2 class="m-0 text-[18px] font-semibold leading-[1.5] text-ink" id="akun-baru">Tambah Akun</h2>
            <p class="mt-1 text-[14px] leading-[1.45] text-ink">Isi data akun. Nama wajib untuk semua peran.</p>

            <form class="mt-5 grid gap-4 md:grid-cols-2" method="POST" action="{{ route('admin.store.account') }}">
                @csrf

                <div>
                    <label class="{{ $label }}" for="akun-email">Email</label>
                    <input class="{{ $field }}" id="akun-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="off">
                </div>

                <div>
                    <label class="{{ $label }}" for="akun-role">Peran</label>
                    <select class="{{ $field }}" id="akun-role" name="role" required>
                        @foreach ($roles as $value => $text)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $label }}" for="akun-nama">Nama lengkap</label>
                    <input class="{{ $field }}" id="akun-nama" name="name" type="text" value="{{ old('name') }}" required>
                </div>

                <div>
                    <label class="{{ $label }}" for="akun-nim">NIM (untuk mahasiswa)</label>
                    <input class="{{ $field }}" id="akun-nim" name="nim" type="text" value="{{ old('nim') }}">
                </div>

                <div>
                    <label class="{{ $label }}" for="akun-prodi">Program studi (untuk mahasiswa)</label>
                    <select class="{{ $field }}" id="akun-prodi" name="program_studi">
                        <option value="">—</option>
                        @foreach ($prodi as $text)
                            <option value="{{ $text }}" @selected(old('program_studi') === $text)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $label }}" for="akun-sandi">Kata sandi</label>
                    <div class="relative mt-1">
                        <input class="{{ $passwordField }}" id="akun-sandi" name="password" type="password" required autocomplete="new-password">
                        <x-password-toggle for="akun-sandi" />
                    </div>
                </div>

                <div>
                    <label class="{{ $label }}" for="akun-sandi-ulang">Ulangi kata sandi</label>
                    <div class="relative mt-1">
                        <input class="{{ $passwordField }}" id="akun-sandi-ulang" name="password_confirmation" type="password" required autocomplete="new-password">
                        <x-password-toggle for="akun-sandi-ulang" />
                    </div>
                </div>

                <div class="flex items-end justify-end">
                    <button class="h-[44px] cursor-pointer rounded-lg border-0 btn-primary bg-brand px-6 text-[14px] font-semibold text-ink" type="submit">Tambah Akun</button>
                </div>
            </form>
        </section>

        <section class="mt-6" aria-labelledby="akun-daftar">
            <h2 class="m-0 text-[20px] font-medium leading-[1.5] text-ink" id="akun-daftar">Daftar Akun ({{ $user->count() }})</h2>
            <p class="mt-1 text-[14px] leading-[1.45] text-muted">Buka "Edit" untuk mengubah data, atau "Hapus" untuk menghapus akun.</p>

            <nav id="account-pagination" hidden class="mt-4 flex-col items-center justify-between gap-4 rounded-lg border border-line bg-white px-5 py-4 sm:flex-row" aria-label="Navigasi halaman"></nav>

            <div class="scroll-fade mt-4 space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain [contain:paint] px-1 pt-1 pb-1 sm:pb-12 sm:max-h-[calc(100vh_-_320px)]"
                 data-client-paginate data-per-page="5" data-label="akun" data-paginate-nav="#account-pagination">
                @forelse ($user as $akun)
                    @php
                        $nama = $akun->dosen?->nama_dosen ?? $akun->mahasiswa?->nama_mahasiswa ?? ucfirst($akun->role);
                    @endphp

                    <article class="rounded-lg bg-white p-5 shadow-[inset_0_0_0_1px_#b8b8b8]" data-paginate-item>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="m-0 text-[16px] font-medium leading-[1.5] text-ink break-words">{{ $nama }}</p>
                                <p class="m-0 text-[14px] leading-[1.45] text-muted break-words">{{ $akun->email }}</p>
                                <p class="mt-2 m-0 text-[13px] leading-[1.45] text-muted">
                                    {{ $roles[$akun->role] ?? ucfirst($akun->role) }}
                                    @if ($akun->mahasiswa)
                                        · NIM {{ $akun->mahasiswa->nim ?: '—' }} · {{ $akun->mahasiswa->program_studi ?: '—' }}
                                    @endif
                                </p>
                            </div>

                            <span class="inline-flex h-[30px] shrink-0 items-center rounded-full bg-sand px-3 text-[12px] font-semibold leading-none text-brand">{{ $roles[$akun->role] ?? ucfirst($akun->role) }}</span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <details class="min-w-0 flex-1 basis-[280px]">
                                <summary class="inline-flex h-[38px] cursor-pointer items-center rounded-lg border border-[#b8b8b8] bg-white px-4 text-[13px] font-medium text-ink">Edit</summary>

                                <form class="mt-3 grid gap-3 rounded-[10px] bg-line p-4 md:grid-cols-2" method="POST" action="{{ route('admin.update.account', $akun) }}">
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label class="{{ $label }}" for="edit-email-{{ $akun->id }}">Email</label>
                                        <input class="{{ $field }}" id="edit-email-{{ $akun->id }}" name="email" type="email" value="{{ $akun->email }}" required>
                                    </div>

                                    <div>
                                        <label class="{{ $label }}" for="edit-role-{{ $akun->id }}">Peran</label>
                                        <select class="{{ $field }}" id="edit-role-{{ $akun->id }}" name="role" required>
                                            @foreach ($roles as $value => $text)
                                                <option value="{{ $value }}" @selected($akun->role === $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="{{ $label }}" for="edit-nama-{{ $akun->id }}">Nama lengkap</label>
                                        <input class="{{ $field }}" id="edit-nama-{{ $akun->id }}" name="name" type="text" value="{{ $nama }}" required>
                                    </div>

                                    <div>
                                        <label class="{{ $label }}" for="edit-nim-{{ $akun->id }}">NIM (untuk mahasiswa)</label>
                                        <input class="{{ $field }}" id="edit-nim-{{ $akun->id }}" name="nim" type="text" value="{{ $akun->mahasiswa?->nim }}">
                                    </div>

                                    @php
                                        $prodiTersimpan = $akun->mahasiswa?->program_studi;
                                        $prodiLama = \App\Models\Mahasiswa::programStudiLama($prodiTersimpan);
                                    @endphp
                                    <div>
                                        <label class="{{ $label }}" for="edit-prodi-{{ $akun->id }}">Program studi (untuk mahasiswa)</label>
                                        <select class="{{ $field }}" id="edit-prodi-{{ $akun->id }}" name="program_studi"
                                                @if ($prodiLama) aria-describedby="edit-prodi-lama-{{ $akun->id }}" @endif>
                                            <option value="">—</option>
                                            @foreach (\App\Models\Mahasiswa::pilihanProgramStudi($prodiTersimpan) as $text)
                                                <option value="{{ $text }}" @selected($prodiTersimpan === $text)>{{ $text }}{{ $prodiLama && $text === $prodiTersimpan ? ' (prodi lama)' : '' }}</option>
                                            @endforeach
                                        </select>
                                        @if ($prodiLama)
                                            <p class="mt-1 text-[12px] leading-[1.4] text-muted" id="edit-prodi-lama-{{ $akun->id }}">Prodi lama tidak ada di daftar baru. Boleh dibiarkan, atau pilih prodi baru.</p>
                                        @endif
                                    </div>

                                    <div>
                                        <label class="{{ $label }}" for="edit-sandi-{{ $akun->id }}">Kata sandi baru (kosongkan bila tetap)</label>
                                        <div class="relative mt-1">
                                            <input class="{{ $passwordField }}" id="edit-sandi-{{ $akun->id }}" name="password" type="password" autocomplete="new-password">
                                            <x-password-toggle for="edit-sandi-{{ $akun->id }}" />
                                        </div>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label class="{{ $label }}" for="edit-sandi-ulang-{{ $akun->id }}">Ulangi kata sandi baru</label>
                                        <div class="relative mt-1">
                                            <input class="{{ $passwordField }}" id="edit-sandi-ulang-{{ $akun->id }}" name="password_confirmation" type="password" autocomplete="new-password">
                                            <x-password-toggle for="edit-sandi-ulang-{{ $akun->id }}" />
                                        </div>
                                    </div>

                                    <div class="flex justify-end md:col-span-2">
                                        <button class="h-[40px] cursor-pointer rounded-lg border-0 btn-primary bg-brand px-5 text-[13px] font-semibold text-ink" type="submit">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </details>

                            <details class="shrink-0">
                                <summary class="inline-flex h-[38px] cursor-pointer items-center rounded-lg bg-danger px-4 text-[13px] font-semibold text-white">Hapus</summary>

                                <form class="mt-3 grid max-w-[320px] gap-3 rounded-[10px] bg-red-50 p-4" method="POST" action="{{ route('admin.delete.account', $akun) }}">
                                    @csrf
                                    @method('DELETE')

                                    <p class="m-0 text-[13px] leading-[1.45] text-red-800">Akun dan data profilnya akan dihapus permanen.</p>
                                    <button class="h-[40px] cursor-pointer rounded-lg border-0 bg-danger px-5 text-[13px] font-semibold text-white" type="submit">Hapus Akun</button>
                                </form>
                            </details>
                        </div>
                    </article>
                @empty
                    <p class="rounded-lg bg-line p-6 text-center text-[14px] text-muted">Belum ada akun.</p>
                @endforelse
            </div>
        </section>
    </x-admin-shell>
@endsection
