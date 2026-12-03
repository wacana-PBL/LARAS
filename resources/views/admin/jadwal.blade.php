@extends('layouts.app')

@section('title', 'Penjadwalan Sidang — LARAS')

@section('content')


    <x-admin-shell active="Jadwal" padding-bottom="pb-[73px]">
        <section class="mt-[92px] flex h-[137px] flex-wrap content-start items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[10px] pt-4 max-[1101px]:mt-8 max-[1101px]:h-auto max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="Penjadwalan sidang">
            <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">Penjadwalan Sidang &amp; Sempro</h1>
            <p class="m-0 w-full text-[20px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px] max-[421px]:text-[13px]">Plotting jadwal dan dosen penguji untuk pendaftaran yang telah disetujui</p>
        </section>

        <section class="mt-8 rounded-lg bg-white p-6">
            <a class="btn-primary" href="{{ route('admin.create.jadwal.form') }}">Buat jadwal</a>
            @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
            @forelse ($jadwals as $jadwal)
                <details class="mt-4 border-b border-line py-3">
                    <summary>{{ $jadwal->tanggal_jadwal }} · {{ substr($jadwal->waktu_mulai, 0, 5) }}–{{ substr($jadwal->waktu_selesai, 0, 5) }} · {{ $jadwal->lokasi_jadwal }} · {{ $jadwal->pengajuan->judul_penelitian }}</summary>
                    <p>{{ ucfirst($jadwal->pengajuan->jenis_pengajuan) }} · {{ $jadwal->pengajuan->mahasiswa->nama_mahasiswa }}</p>
                    <p>Kehadiran pembimbing: {{ is_null($jadwal->pembimbing_hadir) ? 'Belum dikonfirmasi' : ($jadwal->pembimbing_hadir ? 'Hadir' : 'Tidak hadir') }}</p>
                    <a href="{{ route('admin.edit.jadwal', $jadwal) }}">Ubah jadwal</a>
                </details>
            @empty
                <p class="mt-4">Belum ada jadwal.</p>
            @endforelse
        </section>
    </x-admin-shell>
@endsection
