@extends('layouts.app')

@section('title', 'Pendaftaran Seminar Proposal — LARAS')

@section('content')
    <x-pembimbing-shell step="sempro" active="Pendaftaran" title="Pendaftaran Seminar Proposal" subtitle="Periksa persyaratan dan data pengajuan sebelum mendaftar.">
        <p class="my-4">{{ $jumlahKonsultasi }} / {{ $minimalKonsultasi }} konsultasi disetujui.</p>
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @foreach ($errors->all() as $error)
            <p role="alert">{{ $error }}</p>
        @endforeach
        @if ($jumlahKonsultasi >= $minimalKonsultasi)
            <form class="space-y-4" method="POST" enctype="multipart/form-data" action="{{ route('mahasiswa.pendaftaran.sempro.store') }}">
                @csrf
                <label class="block">Judul proposal
                    <input class="block w-full" name="judul_penelitian" value="{{ old('judul_penelitian', $judul) }}" maxlength="255" required>
                </label>
                <label class="block">Versi dokumen
                    <input class="block" name="versi_dokumen" value="{{ old('versi_dokumen', '1') }}" maxlength="30" required>
                </label>
                <label class="block">Berkas proposal (PDF atau Word, maks. 10 MB)
                    <input class="block" type="file" name="file" accept=".pdf,.doc,.docx" required>
                </label>
                <x-primary-button>Daftar Sempro</x-primary-button>
            </form>
        @else
            <p>Lengkapi konsultasi sebelum mendaftar seminar proposal.</p>
            <a class="underline" href="{{ route('mahasiswa.bimbingan') }}">Buka logbook bimbingan</a>
        @endif
    </x-pembimbing-shell>

    <x-notif-dialog id="notif-perbaikan-sempro" title="Pendaftaran perlu diperbaiki" tone="line" :actions="[
        ['label' => 'Perbaiki data'],
    ]">
        <p class="m-0">Baca catatan pemeriksa sebelum mengirim ulang.</p>
        <p class="m-0">Catatan pemeriksa: proposal belum memuat daftar pustaka terbaru.</p>
    </x-notif-dialog>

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
