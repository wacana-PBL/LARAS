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
        $pengajuanSemproTerakhir = $riwayatPendaftaran->first();
        $sudahTerdaftarSempro = $riwayatPendaftaran->contains(fn ($pendaftaran) => $pendaftaran->is_active
            && in_array($pendaftaran->status_pengajuan, ['pending', 'approved'], true));
        [$labelStatusSempro, $badgeStatusSempro] = match ($pengajuanSemproTerakhir?->status_pengajuan) {
            'pending' => [
                match (true) {
                    $pengajuanSemproTerakhir?->id_pembimbing && $pengajuanSemproTerakhir?->status_pembimbing === 'pending' => 'Menunggu ACC Pembimbing',
                    $pengajuanSemproTerakhir?->status_pembimbing === 'diterima' => 'Menunggu Verifikasi Admin',
                    default => 'Menunggu Pemeriksaan',
                },
                'bg-sand text-ink',
            ],
            'approved' => ['Disetujui', 'bg-[#daffe0] text-[#067400]'],
            'rejected' => ['Ditolak', 'bg-red-50 text-red-700'],
            default => [ucfirst($pengajuanSemproTerakhir?->status_pengajuan ?? ''), 'bg-line text-ink'],
        };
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

        @if ($pengajuanSemproTerakhir)
            <section class="mt-6 rounded-[12px] border border-line bg-white p-5" aria-labelledby="sempro-status-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="m-0 text-[16px] font-semibold text-ink" id="sempro-status-title">Status Pengajuan Sempro</h2>
                    <span class="inline-flex items-center rounded-lg px-3 py-1 text-xs font-semibold {{ $badgeStatusSempro }}">{{ $labelStatusSempro }}</span>
                </div>

                <div class="mt-3 space-y-1.5 text-[14px] leading-[1.45] text-ink">
                    <p class="m-0"><strong>Judul:</strong> {{ $pengajuanSemproTerakhir->judul_penelitian }}</p>
                    @if ($pengajuanSemproTerakhir->created_at)
                        <p class="m-0 text-[13px] text-muted">Dikirim pada {{ $pengajuanSemproTerakhir->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                    @endif
                </div>

                @if ($pengajuanSemproTerakhir->status_pengajuan === 'rejected' && filled($pengajuanSemproTerakhir->alasan_penolakan))
                    <div class="mt-3 rounded-lg bg-red-50 p-3 text-[13px] leading-[1.45] text-red-800">
                        <p class="m-0 font-semibold">Alasan penolakan</p>
                        <p class="mt-1 m-0 break-words whitespace-pre-line">{{ $pengajuanSemproTerakhir->alasan_penolakan }}</p>
                    </div>
                @endif

                <p class="mt-3 m-0 text-[13px] leading-[1.45] text-muted">
                    {{ $sudahTerdaftarSempro
                        ? 'Pendaftaran seminar proposal kamu sedang aktif.'
                        : ($pengajuanSemproTerakhir->status_pengajuan === 'rejected'
                            ? 'Pengajuan sebelumnya ditolak. Kamu bisa mendaftar ulang melalui formulir di bawah.'
                            : 'Cek riwayat pendaftaran di bawah untuk detailnya.') }}
                </p>
            </section>
        @endif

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

        @if ($siapMendaftar && ! $sudahTerdaftarSempro)
            <section class="mt-6 rounded-[12px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="sempro-unggah">
                <h2 class="text-lg font-semibold" id="sempro-unggah">Pendaftaran Seminar Proposal</h2>
                <form class="mt-4 space-y-4" method="POST"
                      action="{{ route('mahasiswa.pendaftaran.sempro.store') }}">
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
                    <button class="btn-primary cursor-pointer rounded-lg bg-brand px-5 py-2.5 font-semibold text-white disabled:cursor-wait disabled:opacity-70"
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
                        @if ($pendaftaran->dokumen->isNotEmpty())
                            <ul class="mt-3 divide-y divide-muted border-t border-muted">
                                @foreach ($pendaftaran->dokumen as $dokumen)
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
                                @endforeach
                            </ul>
                        @endif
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
