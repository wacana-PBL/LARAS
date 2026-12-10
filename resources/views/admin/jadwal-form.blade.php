@extends('layouts.app')

@section('title', ($jadwal ? 'Edit Jadwal' : 'Buat Jadwal').' — LARAS')

@section('content')
    @php
        $isEdit = $jadwal !== null;
        $selectedPengajuan = old('id_pengajuan', $jadwal?->id_pengajuan ?? request('pengajuan'));

        $pengajuanOptions = $pengajuans;
        if ($isEdit && $jadwal->pengajuan && ! $pengajuanOptions->contains('id', $jadwal->pengajuan->id)) {
            $pengajuanOptions = $pengajuanOptions->prepend($jadwal->pengajuan);
        }

        $tanggal = old('tanggal_jadwal', $jadwal?->tanggal_jadwal?->format('Y-m-d'));
        $mulai = old('waktu_mulai', $jadwal?->waktu_mulai ? substr($jadwal->waktu_mulai, 0, 5) : '');
        $selesai = old('waktu_selesai', $jadwal?->waktu_selesai ? substr($jadwal->waktu_selesai, 0, 5) : '');
    @endphp

    <x-admin-shell active="Jadwal" padding-bottom="pb-[73px]">
        <section class="mt-[92px] flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[29px] py-5 max-[1101px]:mt-8 max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="{{ $isEdit ? 'Edit jadwal' : 'Buat jadwal' }}">
            <div class="min-w-0 flex-1">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">{{ $isEdit ? 'Edit Jadwal Sidang' : 'Buat Jadwal Sidang' }}</h1>
                <p class="mt-2 text-[20px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px] max-[421px]:text-[13px]">Isi tanggal, waktu, ruangan, dan dosen penguji untuk pendaftaran yang telah disetujui.</p>
            </div>

            <a class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-base font-medium leading-[1.5] text-ink max-[421px]:w-full"
               href="{{ route('admin.jadwal') }}">Kembali</a>
        </section>

        @if ($errors->any())
            <div class="mt-6 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                <p class="font-semibold">Jadwal belum tersimpan.</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="mt-8 rounded-lg bg-white p-6 shadow-[inset_0_0_0_1px_#b8b8b8] max-[761px]:p-4"
              method="POST"
              action="{{ $isEdit ? route('admin.update.jadwal', $jadwal) : route('admin.store.jadwal') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid gap-6 max-[761px]:gap-4">
                <label class="block text-sm font-medium text-ink">Pengajuan
                    <select class="mt-1 w-full rounded-lg border border-[#b8b8b8] bg-white p-2.5 text-sm text-ink" name="id_pengajuan" required>
                        <option value="">Pilih pengajuan</option>
                        @foreach ($pengajuanOptions as $pengajuan)
                            <option value="{{ $pengajuan->id }}" @selected((string) $selectedPengajuan === (string) $pengajuan->id)>
                                {{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }} &middot; {{ ucfirst($pengajuan->jenis_pengajuan ?? 'pengajuan') }} &middot; {{ $pengajuan->judul_penelitian ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_pengajuan')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    @if ($pengajuanOptions->isEmpty())
                        <span class="mt-1 block text-xs text-muted">Belum ada pengajuan disetujui yang bisa dijadwalkan.</span>
                    @endif
                </label>

                <div class="grid grid-cols-3 gap-4 max-[761px]:grid-cols-1">
                    <label class="block text-sm font-medium text-ink">Tanggal
                        <input class="mt-1 w-full rounded-lg border border-[#b8b8b8] bg-white p-2.5 text-sm text-ink"
                               type="date" name="tanggal_jadwal" value="{{ $tanggal }}" required>
                        @error('tanggal_jadwal')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-medium text-ink">Waktu mulai
                        <input class="mt-1 w-full rounded-lg border border-[#b8b8b8] bg-white p-2.5 text-sm text-ink"
                               type="time" name="waktu_mulai" value="{{ $mulai }}" required>
                        @error('waktu_mulai')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-medium text-ink">Waktu selesai
                        <input class="mt-1 w-full rounded-lg border border-[#b8b8b8] bg-white p-2.5 text-sm text-ink"
                               type="time" name="waktu_selesai" value="{{ $selesai }}" required>
                        @error('waktu_selesai')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                </div>

                <label class="block text-sm font-medium text-ink">Ruangan / lokasi
                    <input class="mt-1 w-full rounded-lg border border-[#b8b8b8] bg-white p-2.5 text-sm text-ink"
                           type="text" name="lokasi_jadwal" value="{{ old('lokasi_jadwal', $jadwal?->lokasi_jadwal) }}"
                           placeholder="Contoh: Ruang 3.2" maxlength="255" required>
                    @error('lokasi_jadwal')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <label class="block text-sm font-medium text-ink">Dosen penguji
                    <select class="mt-1 w-full rounded-lg border border-[#b8b8b8] bg-white p-2.5 text-sm text-ink" name="id_dosen" required>
                        <option value="">Pilih dosen</option>
                        @foreach ($dosens as $dosen)
                            <option value="{{ $dosen->id }}" @selected((string) old('id_dosen', $jadwal?->id_dosen) === (string) $dosen->id)>
                                {{ $dosen->nama_dosen }}{{ $dosen->nidn ? ' · NIDN '.$dosen->nidn : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_dosen')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
            </div>

            <div class="mt-8 flex items-center justify-end gap-4 border-t border-line pt-6 max-[421px]:flex-col-reverse max-[421px]:items-stretch">
                <a class="inline-flex h-10 items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-base font-medium text-muted"
                   href="{{ route('admin.jadwal') }}">Batal</a>
                <button class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg border-0 btn-primary bg-brand px-5 text-base font-semibold text-ink"
                        type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jadwal' }}</button>
            </div>
        </form>
    </x-admin-shell>
@endsection
