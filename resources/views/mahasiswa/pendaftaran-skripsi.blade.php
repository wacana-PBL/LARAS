@extends('layouts.app')

@section('title', 'Pendaftaran Sidang Skripsi — LARAS')

@section('content')
    @php
        $syaratWajib = [
            'sempro' => 'Lulus Seminar Proposal',
            'konsultasi' => 'Logbook Bimbingan',
            'acc_pembimbing' => 'ACC Pembimbing',
        ];
        $checklist = collect($syaratWajib)->map(fn ($label, $kode) => [
            'label' => $label,
            'terpenuhi' => data_get($syarat ?? [], $kode.'.terpenuhi'),
            'catatan' => data_get($syarat ?? [], $kode.'.catatan'),
        ]);

        $riwayatTersedia = isset($riwayatPendaftaran);
        $riwayatPendaftaran = collect($riwayatPendaftaran ?? []);
        $sudahTerdaftar = $riwayatPendaftaran->contains(fn ($pendaftaran) => $pendaftaran->is_active
            && in_array($pendaftaran->status_pengajuan, ['pending', 'approved'], true));

        $endpointPendaftaran = Route::has('mahasiswa.pendaftaran.skripsi.store')
            ? route('mahasiswa.pendaftaran.skripsi.store')
            : null;
        $bisaDaftar = $endpointPendaftaran && ! $sudahTerdaftar
            && $checklist->every(fn ($item) => $item['terpenuhi'] === true);
    @endphp

    <x-pembimbing-shell step="skripsi" title="Pendaftaran Sidang Skripsi" subtitle="Periksa persyaratan dan data pengajuan sebelum mendaftar.">
        @if (session('success'))
            <p class="mt-2 text-sm text-green-800" role="status">{{ session('success') }}</p>
        @endif
        @foreach ($errors->all() as $error)
            <p class="mt-2 text-sm text-red-800" role="alert">{{ $error }}</p>
        @endforeach

        <x-daftar-pendaftaran
            :syarat="$checklist"
            :mahasiswa="$mahasiswa ?? null"
            :judul="$judul ?? null"
            :pembimbing="$pembimbing ?? null"
            :jadwal="$jadwal ?? null"
            :bisa-daftar="$bisaDaftar"
        />

        @if ($bisaDaftar)
            <form id="form-pendaftaran-skripsi" method="POST" action="{{ $endpointPendaftaran }}">
                @csrf
            </form>
        @elseif ($sudahTerdaftar)
            <p class="mt-3 text-right text-sm">Pendaftaran sidang skripsi masih aktif. Cek statusnya di riwayat.</p>
        @elseif (! $endpointPendaftaran)
            <p class="mt-3 text-right text-sm">Pendaftaran sidang belum bisa dikirim.</p>
        @endif

        <section class="mt-6 rounded-[12px] bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="skripsi-riwayat">
            <h2 class="text-lg font-semibold" id="skripsi-riwayat">Riwayat Pendaftaran</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($riwayatPendaftaran as $pendaftaran)
                    <li class="rounded-lg border border-muted bg-white p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="min-w-0 wrap-anywhere font-semibold">{{ $pendaftaran->judul_penelitian }}</p>
                            <p class="text-sm font-medium">{{ match ($pendaftaran->status_pengajuan) {
                                'pending' => 'Menunggu pemeriksaan',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                default => ucfirst($pendaftaran->status_pengajuan),
                            } }}</p>
                        </div>
                        @if ($pendaftaran->created_at)
                            <time class="text-sm" datetime="{{ $pendaftaran->created_at->toDateString() }}">{{ $pendaftaran->created_at->format('d/m/Y') }}</time>
                        @endif
                        @if ($pendaftaran->status_pengajuan === 'rejected' && filled($pendaftaran->alasan_penolakan))
                            <p class="mt-2 wrap-anywhere whitespace-pre-line text-sm text-red-800">{{ $pendaftaran->alasan_penolakan }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-sm">{{ $riwayatTersedia ? 'Kamu belum pernah mendaftar sidang skripsi.' : 'Data riwayat pendaftaran belum tersedia.' }}</li>
                @endforelse
            </ul>
        </section>
    </x-pembimbing-shell>

    @if ($bisaDaftar)
        <x-notif-dialog id="notif-konfirmasi-sidang" title="Daftar sidang skripsi?" :actions="[
            ['label' => 'Periksa kembali', 'variant' => 'secondary'],
            ['label' => 'Ya, daftar sidang', 'act' => 'submit:#form-pendaftaran-skripsi'],
        ]">
            <p class="m-0">Pastikan data skripsi sudah sesuai sebelum mengirim pendaftaran.</p>
            <p class="mt-3">Nama mahasiswa: {{ $mahasiswa?->nama_mahasiswa ?? 'Belum tersedia' }}</p>
            <p class="mt-1">NIM: {{ $mahasiswa?->nim ?? 'Belum tersedia' }}</p>
        </x-notif-dialog>
    @endif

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
