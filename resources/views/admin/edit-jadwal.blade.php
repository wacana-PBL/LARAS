@extends('layouts.app')

@section('title', 'Ubah Jadwal Sidang — LARAS')

@section('content')
    <x-admin-shell active="Jadwal" padding-bottom="pb-[73px]">
        {{-- Header Banner --}}
        <section class="mt-[92px] flex min-h-[120px] flex-wrap items-center justify-between gap-4 rounded-[15px] bg-line px-7 py-6 max-[1101px]:mt-8 max-[1101px]:p-[18px_22px]">
            <div class="space-y-1">
                <h1 class="m-0 text-[22px] font-semibold leading-[1.4] text-ink max-[761px]:text-[19px]">
                    Ubah Jadwal Sidang &amp; Sempro
                </h1>
                <p class="m-0 text-[15px] text-ink/75 max-[761px]:text-[13px]">
                    Perbarui waktu, ruangan, atau penguji utama untuk {{ $jadwal->pengajuan->mahasiswa->nama_mahasiswa ?? 'Mahasiswa' }}
                </p>
            </div>

            <a href="{{ route('admin.jadwal') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:border-ink">
                &larr; Kembali ke Daftar Jadwal
            </a>
        </section>

        {{-- Validasi Error --}}
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                <p class="font-semibold">Gagal memperbarui jadwal. Periksa kembali isian berikut:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form Edit Jadwal --}}
        <section class="mt-6 rounded-2xl border border-line bg-white p-6 sm:p-8">
            <form action="{{ route('admin.update.jadwal', $jadwal) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Pengajuan Mahasiswa --}}
                <div>
                    <label for="id_pengajuan" class="block text-sm font-semibold text-ink">
                        Pengajuan Mahasiswa <span class="text-rose-600">*</span>
                    </label>
                    <select id="id_pengajuan" name="id_pengajuan" required
                            class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                        @foreach ($pengajuans as $pengajuan)
                            <option value="{{ $pengajuan->id }}" @selected(old('id_pengajuan', $jadwal->id_pengajuan) == $pengajuan->id)>
                                [{{ ucwords($pengajuan->jenis_pengajuan) }}] {{ $pengajuan->mahasiswa->nama_mahasiswa ?? 'Mahasiswa' }} ({{ $pengajuan->mahasiswa->nim ?? '-' }}) — {{ \Illuminate\Support\Str::limit($pengajuan->judul_penelitian, 60) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tanggal, Jam Mulai, Jam Selesai --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="tanggal_jadwal" class="block text-sm font-semibold text-ink">
                            Tanggal Pelaksanaan <span class="text-rose-600">*</span>
                        </label>
                        <input type="date" id="tanggal_jadwal" name="tanggal_jadwal"
                               value="{{ old('tanggal_jadwal', optional($jadwal->tanggal_jadwal)->format('Y-m-d')) }}"
                               required
                               class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                    </div>

                    <div>
                        <label for="waktu_mulai" class="block text-sm font-semibold text-ink">
                            Waktu Mulai <span class="text-rose-600">*</span>
                        </label>
                        <input type="time" id="waktu_mulai" name="waktu_mulai"
                               value="{{ old('waktu_mulai', substr($jadwal->waktu_mulai ?? '', 0, 5)) }}"
                               required
                               class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                    </div>

                    <div>
                        <label for="waktu_selesai" class="block text-sm font-semibold text-ink">
                            Waktu Selesai <span class="text-rose-600">*</span>
                        </label>
                        <input type="time" id="waktu_selesai" name="waktu_selesai"
                               value="{{ old('waktu_selesai', substr($jadwal->waktu_selesai ?? '', 0, 5)) }}"
                               required
                               class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                    </div>
                </div>

                {{-- Ruangan & Penguji Utama --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="id_ruangan" class="block text-sm font-semibold text-ink">
                            Ruangan Sidang <span class="text-rose-600">*</span>
                        </label>
                        <select id="id_ruangan" name="id_ruangan" required
                                class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                            <option value="">-- Pilih Ruangan --</option>
                            @foreach ($ruangans as $ruangan)
                                <option value="{{ $ruangan->id }}" @selected(old('id_ruangan', $jadwal->id_ruangan) == $ruangan->id)>
                                    {{ $ruangan->kode_ruangan }}{{ $ruangan->nama_gedung ? ' — ' . $ruangan->nama_gedung : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="id_dosen" class="block text-sm font-semibold text-ink">
                            Dosen Penguji Utama <span class="text-rose-600">*</span>
                        </label>
                        <select id="id_dosen" name="id_dosen" required
                                class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                            <option value="">-- Pilih Dosen Penguji Utama --</option>
                            @foreach ($dosens as $dosen)
                                <option value="{{ $dosen->id }}" @selected(old('id_dosen', $jadwal->id_dosen) == $dosen->id)>
                                    {{ $dosen->nama_dosen }} ({{ $dosen->nip ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Konfirmasi Kehadiran Pembimbing --}}
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="hidden" name="pembimbing_hadir" value="0">
                        <input type="checkbox" name="pembimbing_hadir" value="1"
                               @checked(old('pembimbing_hadir', $jadwal->pembimbing_hadir ? '1' : '0') == '1')
                               class="mt-1 size-4 rounded border-gray-300 text-[#EE7816] focus:ring-[#EE7816]">
                        <span class="text-sm text-ink">
                            <span class="font-semibold">Konfirmasi Kehadiran Dosen Pembimbing</span>
                            <span class="block text-xs text-ink/70 mt-0.5">
                                Wajib dicentang untuk Seminar Proposal (membutuhkan dosen pembimbing yang sudah ter-plotting).
                            </span>
                        </span>
                    </label>
                </div>

                {{-- Tombol Simpan Perubahan --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                    <button type="submit" form="delete-jadwal-form"
                            onclick="return confirm('Yakin ingin menghapus jadwal sidang ini?')"
                            class="cursor-pointer rounded-xl border border-rose-300 bg-rose-50 px-5 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                        Hapus Jadwal
                    </button>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.jadwal') }}"
                           class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-gray-50">
                            Batal
                        </a>
                        <button type="submit"
                                class="cursor-pointer rounded-xl bg-[#EE7816] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#d8690f]">
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>

            {{-- Form Terpisah untuk Hapus Jadwal --}}
            <form id="delete-jadwal-form" action="{{ route('admin.delete.jadwal', $jadwal) }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </section>
    </x-admin-shell>
@endsection