@extends('layouts.app')

@section('title', 'Pendaftaran Seminar Proposal — LARAS')

@section('content')
    @php
        $siapMendaftar = $jumlahKonsultasi >= $minimalKonsultasi;
        $statusPendaftaran = [
            'pending' => 'Menunggu pemeriksaan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];
    @endphp

    <x-pembimbing-shell step="sempro" active="Pendaftaran" title="Pendaftaran Seminar Proposal" subtitle="Periksa persyaratan dan data pengajuan sebelum mendaftar.">
        @if (session('success'))
            <p class="mt-5 rounded-lg bg-green-50 p-4 text-green-800" role="status">{{ session('success') }}</p>
        @endif

        @foreach ($errors->getMessages() as $field => $messages)
            @continue(in_array($field, ['judul_penelitian', 'versi_dokumen', 'file'], true))
            @foreach ($messages as $message)
                <p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>
            @endforeach
        @endforeach

        <section class="mt-6 rounded-[12px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="sempro-kesiapan">
            <h2 class="text-lg font-semibold" id="sempro-kesiapan">Kesiapan Pendaftaran</h2>
            <div class="mt-4 flex flex-wrap items-start justify-between gap-x-4 gap-y-2 py-3">
                <p class="font-medium">{{ $jumlahKonsultasi }} / {{ $minimalKonsultasi }} konsultasi disetujui.</p>
                <span @class(['text-sm font-semibold', 'text-green-800' => $siapMendaftar, 'text-red-800' => ! $siapMendaftar])>
                    {{ $siapMendaftar ? 'Terpenuhi' : 'Belum terpenuhi' }}
                </span>
            </div>
            @if (! $siapMendaftar)
                <p class="mt-3 text-sm">Lengkapi konsultasi sebelum mendaftar seminar proposal.</p>
                <a class="mt-2 inline-block font-semibold text-ink underline" href="{{ route('mahasiswa.bimbingan') }}">Buka logbook bimbingan</a>
            @endif
        </section>

        @if ($siapMendaftar)
            <section class="mt-6 rounded-[12px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="sempro-unggah">
                <h2 class="text-lg font-semibold" id="sempro-unggah">Unggah Berkas Proposal</h2>
                <form class="mt-4 space-y-4" method="POST" enctype="multipart/form-data"
                      action="{{ route('mahasiswa.pendaftaran.sempro.store') }}" data-sempro-upload>
                    @csrf
                    <div>
                        <label class="block font-medium" for="sempro-judul">Judul proposal</label>
                        <input class="mt-1 block w-full rounded-lg border border-muted bg-white px-3.5 py-2.5"
                               id="sempro-judul" name="judul_penelitian" value="{{ old('judul_penelitian', $judul) }}" maxlength="255" required
                               @error('judul_penelitian') aria-invalid="true" aria-describedby="sempro-judul-error" @enderror>
                        @error('judul_penelitian')
                            <p class="mt-1 text-sm text-red-800" id="sempro-judul-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block font-medium" for="sempro-versi">Versi dokumen</label>
                        <input class="mt-1 block w-full max-w-48 rounded-lg border border-muted bg-white px-3.5 py-2.5"
                               id="sempro-versi" name="versi_dokumen" value="{{ old('versi_dokumen', '1') }}" maxlength="30" required
                               @error('versi_dokumen') aria-invalid="true" aria-describedby="sempro-versi-error" @enderror>
                        @error('versi_dokumen')
                            <p class="mt-1 text-sm text-red-800" id="sempro-versi-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block font-medium" for="sempro-file">Berkas proposal</label>
                        <p class="mt-1 text-sm text-[#3f4652]" id="sempro-file-help">PDF, DOC, atau DOCX hingga 10 MB.</p>
                        <input class="mt-2 block w-full rounded-lg border border-muted bg-white text-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-stage file:px-3.5 file:py-2.5 file:font-medium file:text-ink"
                               id="sempro-file" type="file" name="file" accept=".pdf,.doc,.docx" required
                               data-max-bytes="{{ 10 * 1024 * 1024 }}" aria-describedby="sempro-file-help sempro-file-error"
                               @error('file') aria-invalid="true" @enderror>
                        <p class="mt-1 text-sm text-red-800 empty:hidden" id="sempro-file-error" role="alert">{{ $errors->first('file') }}</p>
                    </div>
                    <button class="btn-primary rounded-lg bg-brand px-5 py-2.5 font-semibold text-ink disabled:cursor-wait disabled:opacity-70"
                            type="submit">Daftar Sempro</button>
                </form>
            </section>
        @endif

        <section class="mt-6 rounded-[12px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="sempro-riwayat">
            <h2 class="text-lg font-semibold" id="sempro-riwayat">Riwayat Pendaftaran</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($riwayatPendaftaran as $pendaftaran)
                    <li class="rounded-lg border border-muted bg-white p-4">
                        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                            <p class="min-w-0 wrap-anywhere font-semibold">{{ $pendaftaran->judul_penelitian }}</p>
                            <div class="text-sm sm:text-right">
                                <p class="text-xs text-[#3f4652]">Status pendaftaran</p>
                                <p class="font-medium">{{ $statusPendaftaran[$pendaftaran->status_pengajuan] ?? ucfirst($pendaftaran->status_pengajuan) }}</p>
                            </div>
                        </div>
                        @if ($pendaftaran->created_at)
                            <time class="text-sm text-[#3f4652]" datetime="{{ $pendaftaran->created_at->toDateString() }}">{{ $pendaftaran->created_at->format('d/m/Y') }}</time>
                        @endif
                        <ul class="mt-3 divide-y divide-muted border-t border-muted">
                            @forelse ($pendaftaran->dokumen as $dokumen)
                                <li class="py-3 text-sm">
                                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                                        <p class="min-w-0 wrap-anywhere font-medium">{{ $dokumen->nama_file }}</p>
                                        <p @class([
                                            'font-semibold',
                                            'text-green-800' => $dokumen->status_verifikasi === 'diterima',
                                            'text-red-800' => $dokumen->status_verifikasi === 'ditolak',
                                        ])>{{ ucfirst($dokumen->status_verifikasi) }}</p>
                                    </div>
                                    @if (filled($dokumen->versi_dokumen))
                                        <p class="mt-1 text-[#3f4652]">Versi {{ $dokumen->versi_dokumen }}</p>
                                    @endif
                                    @if ($dokumen->status_verifikasi === 'ditolak' && filled($dokumen->alasan_verifikasi))
                                        <p class="mt-1 wrap-anywhere whitespace-pre-line text-red-800">{{ $dokumen->alasan_verifikasi }}</p>
                                    @endif
                                </li>
                            @empty
                                <li class="pt-3 text-sm text-[#3f4652]">Belum ada berkas untuk pendaftaran ini.</li>
                            @endforelse
                        </ul>
                    </li>
                @empty
                    <li class="text-sm text-[#3f4652]">Kamu belum pernah mendaftar Sempro.</li>
                @endforelse
            </ul>
        </section>
    </x-pembimbing-shell>

    <x-notif-dialog id="notif-periksa-data" top="48" title="Periksa data pendaftaran" :actions="[
        ['label' => 'Tutup pemeriksaan', 'variant' => 'secondary', 'size' => 'sm'],
        ['label' => 'Edit biodata', 'variant' => 'secondary', 'size' => 'sm', 'href' => route('profile.edit')],
        ['label' => 'Edit topik pengajuan', 'size' => 'lg', 'href' => route('mahasiswa.pengajuan')],
    ]">
        <p class="m-0">Perbaiki identitas melalui halaman profil.</p>
        <p class="m-0">Periksa topik dan usulan dosen melalui pengajuan.</p>
        <p class="mt-[20px]">Kembali ke pendaftaran setelah data sudah sesuai.</p>
    </x-notif-dialog>
@endsection
