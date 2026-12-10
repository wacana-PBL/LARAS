@extends('layouts.app')

@section('title', 'Pengajuan — LARAS')

@section('content')
    @php
        $daftarDosen = collect($daftarDosen ?? []);
        $statusPengajuan = $pengajuanAktif->status_pengajuan ?? null;
        $labelStatus = match ($statusPengajuan) {
            'pending' => 'Menunggu pemeriksaan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => null,
        };
        $bisaKirim = $daftarDosen->isNotEmpty();
    @endphp

    <x-pembimbing-shell step="pembimbing" title="Pengajuan Pembimbing" subtitle="Isi topik dan usulan dosen, lalu periksa data sebelum mengirim.">
        @if (session('success'))
            <p class="mt-5 rounded-lg bg-green-50 p-4 text-green-800" role="status">{{ session('success') }}</p>
        @endif

        @if (session('error'))
            <p class="mt-5 rounded-lg bg-red-50 p-4 text-red-800" role="alert">{{ session('error') }}</p>
        @endif

        @error('jenis')
            <p class="mt-5 rounded-lg bg-red-50 p-4 text-red-800" role="alert">{{ $message }}</p>
        @enderror

        @error('status_pengajuan')
            <p class="mt-5 rounded-lg bg-red-50 p-4 text-red-800" role="alert">{{ $message }}</p>
        @enderror

        @if ($labelStatus)
            <section class="mt-5 rounded-[12px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="pgj-status">
                <h2 id="pgj-status" class="m-0 text-[18px] font-semibold">Status Pengajuan</h2>
                <p class="mt-2 font-medium">{{ $labelStatus }}</p>

                @if ($statusPengajuan === 'rejected' && filled($pengajuanAktif->alasan_penolakan ?? null))
                    <p class="mt-2 break-words whitespace-pre-line text-sm">{{ $pengajuanAktif->alasan_penolakan }}</p>
                @endif
            </section>
        @else
            <p class="mt-4 text-sm text-[#3f4652]">Belum ada status pengajuan untuk ditampilkan.</p>
        @endif

        <form id="pengajuan-pembimbing-form" method="POST" action="{{ route('mahasiswa.create.pengajuan.pembimbing') }}">
            @csrf
            <input type="hidden" name="jenis" value="pembimbing">

            <section class="mt-[18px] min-h-[136px] rounded-[12px] bg-line p-[24px_24px_3px] max-[1101px]:mt-[22px] max-[761px]:p-[20px_18px]" aria-labelledby="pgj-type">
                <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="pgj-type">Jenis Pengajuan</h2>
                <p class="mt-[25px] flex min-h-[57px] items-center text-base leading-[1.2] max-[761px]:mt-3 max-[761px]:min-h-11">
                    Dosen Pembimbing
                </p>
            </section>

            <section class="mt-6 min-h-[376px] rounded-[12px] bg-line p-6 max-[1101px]:mt-[22px] max-[761px]:p-[20px_18px]" aria-labelledby="pgj-topic">
                <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="pgj-topic">Data Topik</h2>

                <div class="mt-[25px] flex items-start gap-4 max-[1101px]:flex-col max-[1101px]:items-stretch max-[1101px]:gap-1.5">
                    <label class="flex-[0_0_184px] pt-3 text-base font-normal leading-[1.5] max-[1101px]:flex-none max-[1101px]:text-[15px]" for="pgj-judul">Judul Proposal</label>
                    <div class="min-w-0 flex-1">
                        <input class="block h-12 w-full rounded-lg border border-muted bg-white px-[15px] text-[14px] text-ink outline-offset-2 placeholder:text-ink"
                               id="pgj-judul" name="judul" type="text" value="{{ old('judul') }}" placeholder="Masukkan judul proposal" required
                               @error('judul') aria-invalid="true" aria-describedby="pgj-judul-error" @enderror>
                        @error('judul')
                            <p class="mt-1 text-sm text-red-800" id="pgj-judul-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-4 flex items-start gap-4 max-[1101px]:flex-col max-[1101px]:items-stretch max-[1101px]:gap-1.5">
                    <label class="flex-[0_0_184px] pt-3 text-base font-normal leading-[1.5] max-[1101px]:flex-none max-[1101px]:text-[15px]" for="pgj-abstrak">Abstrak</label>
                    <div class="min-w-0 flex-1">
                        <textarea class="block h-24 w-full resize-none rounded-lg border border-muted bg-white px-[15px] py-3 text-[14px] leading-[1.45] text-ink outline-offset-2 placeholder:text-ink"
                                  id="pgj-abstrak" name="abstrak" placeholder="Tuliskan ringkasan topik yang diajukan" required
                                  @error('abstrak') aria-invalid="true" aria-describedby="pgj-abstrak-error" @enderror>{{ old('abstrak') }}</textarea>
                        @error('abstrak')
                            <p class="mt-1 text-sm text-red-800" id="pgj-abstrak-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-4 flex items-start gap-4 max-[1101px]:flex-col max-[1101px]:items-stretch max-[1101px]:gap-1.5">
                    <label class="flex-[0_0_184px] pt-3 text-base font-normal leading-[1.5] max-[1101px]:flex-none max-[1101px]:text-[15px]" for="pgj-referensi">Referensi</label>
                    <div class="min-w-0 flex-1">
                        <textarea class="block h-24 w-full resize-none rounded-lg border border-muted bg-white px-[15px] py-3 text-[14px] leading-[1.45] text-ink outline-offset-2 placeholder:text-ink"
                                  id="pgj-referensi" name="referensi" placeholder="Tuliskan referensi pendukung"
                                  @error('referensi') aria-invalid="true" aria-describedby="pgj-referensi-error" @enderror>{{ old('referensi') }}</textarea>
                        @error('referensi')
                            <p class="mt-1 text-sm text-red-800" id="pgj-referensi-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="mt-6 min-h-[224px] rounded-[12px] bg-line p-6 max-[1101px]:mt-[22px] max-[761px]:p-[20px_18px]" aria-labelledby="pgj-lecturers">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="pgj-lecturers">Usulan Dosen Pembimbing</h2>
                    <button class="cursor-pointer border-0 bg-transparent p-0 text-[14px] font-semibold text-brand underline decoration-transparent underline-offset-4 transition-colors hover:text-brand-dark hover:decoration-current"
                            type="button" data-notif-open="notif-petunjuk-pengajuan">Petunjuk</button>
                </div>
                <p class="mt-[5px] text-[14px] leading-[1.45]">Urutkan hingga 3 usulan dosen. Pembimbing ditetapkan setelah proses persetujuan.</p>

                @if ($daftarDosen->isEmpty())
                    <p class="mt-2 text-sm text-[#3f4652]">Daftar dosen belum tersedia. Pengajuan belum bisa dikirim.</p>
                @endif

                <div class="mt-5 grid grid-cols-[repeat(3,minmax(0,1fr))] gap-5 max-[1101px]:grid-cols-1 max-[1101px]:gap-3.5">
                    @foreach ([0, 1, 2] as $index)
                        @php
                            $field = 'usulan_dosen_ids.'.$index;
                            $id = 'pgj-dosen-'.($index + 1);
                        @endphp

                        <div>
                            <label class="block text-base leading-6" for="{{ $id }}">Dosen {{ $index + 1 }}</label>
                            <select class="mt-[7px] block h-[39px] w-full rounded-lg border border-muted bg-white pr-9 pl-[15px] text-base text-[#555b65] disabled:cursor-not-allowed disabled:bg-stage"
                                    id="{{ $id }}" name="usulan_dosen_ids[{{ $index }}]" @required($index === 0) @disabled($daftarDosen->isEmpty())
                                    @error($field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
                                <option value="">Pilih dosen</option>
                                @foreach ($daftarDosen as $dosen)
                                    <option value="{{ $dosen->id }}" @selected((string) old($field) === (string) $dosen->id)>{{ $dosen->nama_dosen }}</option>
                                @endforeach
                            </select>
                            @error($field)
                                <p class="mt-1 text-sm text-red-800" id="{{ $id }}-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                @error('usulan_dosen_ids')
                    <p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </section>

            <div class="mt-[67px] flex justify-end gap-[42px] max-[1101px]:mt-7 max-[1101px]:gap-4">
                <button class="h-[53px] w-[181px] rounded-lg border border-muted bg-white text-[14px] font-bold text-ink disabled:cursor-not-allowed disabled:opacity-60 max-[761px]:h-12 max-[761px]:w-auto max-[761px]:flex-1"
                        type="button" title="Penyimpanan draf belum tersedia" disabled>Simpan Draf</button>
                <button class="h-[53px] w-[181px] cursor-pointer rounded-lg border-0 btn-primary bg-brand text-base font-semibold text-ink disabled:cursor-not-allowed disabled:opacity-60 max-[761px]:h-12 max-[761px]:w-auto max-[761px]:flex-1"
                        type="submit" @disabled(! $bisaKirim)>Kirim Pengajuan</button>
            </div>
        </form>
    </x-pembimbing-shell>

    @if ($bisaKirim)
        <x-notif-dialog id="notif-konfirmasi-pengajuan" title="Kirim pengajuan pembimbing?" :actions="[
            ['label' => 'Periksa kembali', 'variant' => 'secondary'],
            ['label' => 'Ya, kirim pengajuan', 'form' => 'pengajuan-pembimbing-form'],
        ]">
            <p class="m-0">Pastikan judul, abstrak, dan referensi sudah sesuai.</p>
            <p class="m-0">Periksa kembali urutan dosen yang kamu usulkan.</p>
        </x-notif-dialog>
    @endif

    <x-notif-dialog id="notif-petunjuk-pengajuan" title="Petunjuk pengajuan pembimbing" tone="line" :actions="[
        ['label' => 'Mengerti'],
    ]">
        <p class="m-0">Isi data topik, lalu pilih minimal satu dosen.</p>
        <p class="m-0">Urutkan pilihan mulai dari dosen yang paling kamu inginkan.</p>
    </x-notif-dialog>
@endsection
