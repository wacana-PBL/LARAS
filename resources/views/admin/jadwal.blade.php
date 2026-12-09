@extends('layouts.app')

@section('title', 'Penjadwalan Sidang — LARAS')

@section('content')
    <x-admin-shell active="Jadwal" padding-bottom="pb-[73px]">
        <section class="mt-[92px] flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[15px] bg-line px-[29px] py-5 max-[1101px]:mt-8 max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="Penjadwalan sidang">
            <div class="min-w-0 flex-1">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">Penjadwalan Sidang &amp; Sempro</h1>
                <p class="mt-2 text-[20px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px] max-[421px]:text-[13px]">Plotting jadwal dan dosen penguji untuk pendaftaran yang telah disetujui.</p>
            </div>

            <a class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg border-0 btn-primary bg-brand px-5 text-base font-semibold leading-[1.5] text-ink max-[421px]:w-full"
               href="{{ route('admin.create.jadwal.form') }}">Buat Jadwal</a>
        </section>

        @if (session('success'))
            <p class="mt-6 rounded-lg bg-green-50 p-4 text-sm font-medium text-green-800" role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <div class="mt-6 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                <p class="font-semibold">Perubahan jadwal belum tersimpan.</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="mt-8" aria-labelledby="antrean-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="antrean-title" class="text-xl font-medium text-ink">Menunggu Dijadwalkan ({{ $pengajuans->count() }})</h2>
                    <p class="mt-1 text-sm text-muted">Pendaftaran berstatus disetujui yang belum memiliki jadwal.</p>
                </div>
            </div>

            @if ($pengajuans->isEmpty())
                <p class="mt-5 rounded-lg bg-line p-6 text-sm text-muted">Tidak ada pendaftaran yang menunggu dijadwalkan.</p>
            @else
                @if ($pengajuans->count() > 10)
                    <p class="mt-3 text-xs text-muted">Menampilkan antrean dalam daftar bergulir. Gulir di dalam kotak untuk melihat pendaftaran berikutnya.</p>
                @endif

                <div class="mt-5 grid gap-3 {{ $pengajuans->count() > 10 ? 'max-h-[560px] overflow-y-auto overscroll-contain pr-1' : '' }}"
                     @if ($pengajuans->count() > 10) tabindex="0" role="region" aria-label="Antrean pendaftaran menunggu dijadwalkan" @endif>
                    @foreach ($pengajuans as $pengajuan)
                        <div class="flex flex-wrap items-center gap-4 rounded-lg bg-white px-6 py-4 shadow-[inset_0_0_0_1px_#b8b8b8] max-[761px]:px-4">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-ink">{{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}</p>
                                <p class="text-xs text-muted">NIM: {{ $pengajuan->mahasiswa?->nim ?? '—' }} &middot; {{ ucfirst($pengajuan->jenis_pengajuan ?? '—') }}</p>
                                <p class="mt-1 text-sm text-ink">{{ $pengajuan->judul_penelitian ?? '—' }}</p>
                            </div>
                            <a class="inline-flex h-10 shrink-0 items-center rounded-lg border border-[#b8b8b8] bg-white px-4 text-sm font-medium text-ink"
                               href="{{ route('admin.create.jadwal.form', ['pengajuan' => $pengajuan->id]) }}">Jadwalkan</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="mt-10" aria-labelledby="jadwal-title">
            <h2 id="jadwal-title" class="text-xl font-medium text-ink">Jadwal Terdaftar ({{ $jadwals->count() }})</h2>
            <p class="mt-1 text-sm text-muted">Ubah tanggal, waktu, lokasi, atau dosen penguji lewat tombol Edit. Hapus membuang jadwal beserta pengajuannya.</p>

            @if ($jadwals->count() > 6)
                <p class="mt-3 text-xs text-muted">Daftar jadwal ditampilkan dalam kotak bergulir. Gulir di dalam kotak untuk melihat jadwal berikutnya.</p>
            @endif

            <div class="mt-5 max-h-[560px] overflow-x-auto overflow-y-auto overscroll-contain rounded-lg shadow-[inset_0_0_0_1px_#b8b8b8]"
                 tabindex="0" role="region" aria-label="Daftar jadwal terdaftar">
                <table class="w-full min-w-[860px] border-collapse bg-white text-left">
                    <thead class="sticky top-0 z-10 bg-line text-sm font-semibold text-muted">
                        <tr>
                            <th class="p-4">TANGGAL</th>
                            <th class="p-4">WAKTU</th>
                            <th class="p-4">RUANGAN</th>
                            <th class="p-4">MAHASISWA / PENGAJUAN</th>
                            <th class="p-4">DOSEN PENGUJI</th>
                            <th class="p-4">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jadwals as $jadwal)
                            <tr class="border-t border-line align-top">
                                <td class="p-4 font-medium text-ink">{{ $jadwal->tanggal_jadwal?->format('d/m/Y') ?? '—' }}</td>
                                <td class="p-4 text-ink">{{ substr((string) $jadwal->waktu_mulai, 0, 5) }} &ndash; {{ substr((string) $jadwal->waktu_selesai, 0, 5) }}</td>
                                <td class="p-4 text-ink">{{ $jadwal->lokasi_jadwal }}</td>
                                <td class="p-4">
                                    <p class="font-medium text-ink">{{ $jadwal->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}</p>
                                    <p class="text-xs text-muted">NIM: {{ $jadwal->pengajuan?->mahasiswa?->nim ?? '—' }} &middot; {{ ucfirst($jadwal->pengajuan?->jenis_pengajuan ?? '—') }}</p>
                                    <p class="mt-1 text-sm text-ink">{{ $jadwal->pengajuan?->judul_penelitian ?? '—' }}</p>
                                </td>
                                <td class="p-4 text-ink">{{ $jadwal->dosen?->nama_dosen ?? '—' }}</td>
                                <td class="p-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a class="inline-flex h-9 items-center rounded-lg border border-[#b8b8b8] bg-white px-3 text-[13px] font-medium text-ink"
                                           href="{{ route('admin.edit.jadwal', $jadwal) }}">Edit</a>

                                        <form method="POST" action="{{ route('admin.delete.jadwal', $jadwal) }}"
                                              onsubmit="return confirm('Hapus jadwal {{ $jadwal->tanggal_jadwal?->format('d/m/Y') }}? Pengajuan mahasiswa ini ikut terhapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[#b8b8b8] bg-white px-3 text-[13px] font-medium text-red-700"
                                                    type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="p-8 text-center text-muted" colspan="6">Belum ada jadwal. Mulai dari tombol &ldquo;Buat Jadwal&rdquo; di atas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </x-admin-shell>
@endsection
