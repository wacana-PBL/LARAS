@extends('layouts.app')

@section('title', 'Penjadwalan Sidang — LARAS')

@section('content')
    <x-admin-shell active="Jadwal" padding-bottom="pb-[73px]">
        {{-- Header Banner --}}
        <section class="mt-[92px] flex min-h-[137px] flex-wrap items-center justify-between gap-x-6 gap-y-4 rounded-[15px] bg-line px-7 py-6 max-[1101px]:mt-8 max-[1101px]:min-h-0 max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="Penjadwalan sidang">
            <div class="space-y-1">
                <h1 class="m-0 text-[24px] font-semibold leading-[1.4] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">
                    Penjadwalan Sidang &amp; Sempro
                </h1>
                <p class="m-0 text-[16px] font-normal leading-[1.5] text-ink/75 max-[1101px]:text-[14px] max-[421px]:text-[13px]">
                    Plotting jadwal, ruangan, dan dosen penguji untuk pendaftaran yang telah disetujui
                </p>
            </div>

            <a href="{{ route('admin.create.jadwal.form') }}"
               class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-[#EE7816] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#d8690f] active:scale-[0.99]">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                </svg>
                Buat Jadwal
            </a>
        </section>

        @if (! empty($tanggal))
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-white px-5 py-3 text-sm text-ink">
                <span>Menampilkan jadwal bulan <strong>{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $tanggal)->locale('id')->translatedFormat('F Y') }}</strong> ({{ $tanggal }}).</span>
                <a href="{{ route('admin.jadwal') }}" class="font-semibold text-brand hover:underline">Lihat semua jadwal</a>
            </div>
        @endif

        {{-- Ringkasan Statistik --}}
        <section class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Ringkasan jadwal">
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-xs font-semibold tracking-wider text-ink/55 uppercase">Total Jadwal</p>
                <p class="mt-1.5 text-2xl font-bold text-ink">{{ $jadwals->count() }}</p>
            </div>
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-xs font-semibold tracking-wider text-ink/55 uppercase">Seminar Proposal</p>
                <p class="mt-1.5 text-2xl font-bold text-[#EE7816]">
                    {{ $jadwals->filter(fn ($j) => strtolower($j->pengajuan->jenis_pengajuan ?? '') === 'seminar proposal')->count() }}
                </p>
            </div>
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-xs font-semibold tracking-wider text-ink/55 uppercase">Sidang Skripsi</p>
                <p class="mt-1.5 text-2xl font-bold text-ink">
                    {{ $jadwals->filter(fn ($j) => strtolower($j->pengajuan->jenis_pengajuan ?? '') === 'sidang skripsi')->count() }}
                </p>
            </div>
        </section>

        @if (isset($siapDijadwalkan) && $siapDijadwalkan->isNotEmpty())
            <section id="siap-dijadwalkan" class="mt-6 rounded-2xl border border-[#EE7816]/40 bg-brand-soft/40 p-5" aria-labelledby="jadwal-siap-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="jadwal-siap-title" class="m-0 text-base font-semibold text-ink">
                            Pengajuan Siap Dijadwalkan ({{ $siapDijadwalkan->count() }})
                        </h2>
                        <p class="mt-0.5 mb-0 text-xs text-ink/75">
                            Pengajuan yang sudah disetujui dan menunggu penentuan jadwal sidang.
                        </p>
                    </div>
                </div>
                <div class="mt-4 space-y-3">
                    @foreach ($siapDijadwalkan as $item)
                        <article class="flex flex-col justify-between gap-3 rounded-xl border border-line bg-white p-4 sm:flex-row sm:items-center">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md bg-sand px-2.5 py-0.5 text-xs font-semibold capitalize text-ink">
                                        {{ $item->jenis_pengajuan }}
                                    </span>
                                    <span class="text-sm font-semibold text-ink">
                                        {{ $item->mahasiswa->nama_mahasiswa ?? 'Mahasiswa' }}
                                    </span>
                                    <span class="text-xs text-slate">
                                        NIM {{ $item->mahasiswa->nim ?? '-' }}
                                    </span>
                                </div>
                                <p class="m-0 text-sm text-ink">{{ $item->judul_penelitian }}</p>
                            </div>
                            <a href="{{ route('admin.create.jadwal.form', ['pengajuan' => $item->id]) }}"
                               class="inline-flex shrink-0 items-center justify-center rounded-xl bg-brand px-4 py-2 text-xs font-semibold text-ink transition hover:bg-brand-dark">
                                Jadwalkan
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <nav id="jadwal-pagination" hidden class="mt-6 flex-col items-center justify-between gap-4 rounded-lg border border-line bg-white px-5 py-4 sm:flex-row" aria-label="Navigasi halaman"></nav>

        {{-- Daftar Jadwal: tinggi dibatasi, daftar digulir di dalam panel --}}
        <section class="scroll-fade mt-4 space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain [contain:paint] rounded-2xl px-1 pt-1 pb-1 sm:pb-12 sm:max-h-[calc(100vh_-_360px)]"
                 tabindex="0" role="region" aria-label="Daftar jadwal sidang"
                 data-client-paginate data-per-page="5" data-label="jadwal" data-paginate-nav="#jadwal-pagination">
            @forelse ($jadwals as $jadwal)
                @php
                    $namaRuang = $jadwal->ruangan
                        ? $jadwal->ruangan->kode_ruangan . ($jadwal->ruangan->nama_gedung ? ' (' . $jadwal->ruangan->nama_gedung . ')' : '')
                        : ($jadwal->lokasi_jadwal ?? '-');

                    $rolesTampil = $jadwal->pengajuan?->assignedRoles() ?? collect();
                    if ($jadwal->pengajuan && ! $rolesTampil->contains('role', 'penguji 1') && ($fallback = $jadwal->pengajuan->pengujiUtamaFallback())) {
                        $rolesTampil = $rolesTampil->push($fallback);
                    }
                    $pengujiList = $rolesTampil
                        ->map(fn ($p) => ucwords($p->role) . ': ' . ($p->dosen->nama_dosen ?? '-'))
                        ->values();

                    $jenis = strtolower($jadwal->pengajuan->jenis_pengajuan ?? '');
                    $isSempro = $jenis === 'seminar proposal';
                @endphp

                <article class="group rounded-2xl border border-line bg-white p-5 transition duration-150 hover:border-[#EE7816]/60 hover:shadow-md sm:p-6" data-paginate-item>
                    <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-start">
                        {{-- Kiri: Blok Tanggal + Konten --}}
                        <div class="flex items-start gap-4 sm:gap-5">
                            {{-- Blok Tanggal --}}
                            <div class="flex w-[68px] shrink-0 flex-col items-center justify-center rounded-xl bg-stage px-2 py-3 text-center">
                                <span class="text-[11px] font-semibold tracking-wider text-ink/60 uppercase">
                                    {{ optional($jadwal->tanggal_jadwal)->format('M') ?? '-' }}
                                </span>
                                <span class="text-2xl leading-tight font-bold text-ink">
                                    {{ optional($jadwal->tanggal_jadwal)->format('d') ?? '--' }}
                                </span>
                                <span class="text-[11px] font-medium text-ink/60">
                                    {{ optional($jadwal->tanggal_jadwal)->format('Y') ?? '' }}
                                </span>
                            </div>

                            {{-- Informasi Detail --}}
                            <div class="min-w-0 space-y-2.5">
                                {{-- Baris Badges --}}
                                <div class="flex flex-wrap items-center gap-2">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-3 py-0.5 text-xs font-semibold',
                                        'bg-[#EE7816]/15 text-[#EE7816]' => $isSempro,
                                        'bg-slate-100 text-slate-700' => ! $isSempro,
                                    ])>
                                        {{ ucfirst($jadwal->pengajuan->jenis_pengajuan ?? 'Sidang') }}
                                    </span>

                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-0.5 text-xs font-medium text-ink/80">
                                        <svg class="size-3.5 text-ink/60" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                                        </svg>
                                        {{ substr($jadwal->waktu_mulai, 0, 5) }}–{{ substr($jadwal->waktu_selesai, 0, 5) }} WIB
                                    </span>

                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-0.5 text-xs font-medium text-blue-700">
                                        <svg class="size-3.5 text-blue-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 0 0 2.273 1.765 11.842 11.842 0 0 0 .976.544l.062.029.018.008.006.003ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                                        </svg>
                                        {{ $namaRuang }}
                                    </span>

                                    @if (is_null($jadwal->pembimbing_hadir))
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-0.5 text-xs font-medium text-amber-700">
                                            Pembimbing: Belum dikonfirmasi
                                        </span>
                                    @elseif ($jadwal->pembimbing_hadir)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-0.5 text-xs font-medium text-emerald-700">
                                            Pembimbing Hadir
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-3 py-0.5 text-xs font-medium text-rose-700">
                                            Pembimbing Tidak hadir
                                        </span>
                                    @endif
                                </div>

                                {{-- Judul Penelitian --}}
                                <h2 class="text-[17px] font-semibold leading-snug text-ink">
                                    {{ $jadwal->pengajuan->judul_penelitian ?? '-' }}
                                </h2>

                                {{-- Mahasiswa & Dosen --}}
                                <div class="space-y-1 pt-0.5 text-sm text-ink/75">
                                    <p>
                                        <span class="font-medium text-ink">Mahasiswa:</span>
                                        {{ $jadwal->pengajuan->mahasiswa->nama_mahasiswa ?? '-' }}
                                    </p>
                                    <p>
                                        <span class="font-medium text-ink">Penguji Utama:</span>
                                        {{ $jadwal->dosen->nama_dosen ?? '-' }}
                                    </p>

                                    @if ($pengujiList && $pengujiList->isNotEmpty())
                                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                            <span class="text-xs font-medium text-ink/60">Tim Plotting:</span>
                                            @foreach ($pengujiList as $itemPlotting)
                                                <span class="rounded-md bg-stage/70 px-2 py-0.5 text-xs font-medium text-ink/80">
                                                    {{ $itemPlotting }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Kanan: Tombol Ubah Jadwal --}}
                        <div class="flex shrink-0 items-center justify-end border-t border-line pt-3 lg:border-t-0 lg:pt-0">
                            <a href="{{ route('admin.edit.jadwal', $jadwal) }}"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-ink transition hover:border-[#EE7816] hover:bg-[#EE7816]/5 hover:text-[#EE7816]">
                                <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" />
                                    <path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" />
                                </svg>
                                Ubah jadwal
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                    <p class="text-base font-semibold text-ink">Belum ada jadwal sidang yang tersimpan</p>
                    <p class="mt-1 max-w-md text-sm text-ink/65">
                        Untuk melihat pengajuan yang sudah disetujui dan siap dijadwalkan, klik tombol Buat Jadwal di bawah ini.
                    </p>
                    <a href="{{ route('admin.create.jadwal.form') }}"
                       class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-brand-dark">
                        + Buat Jadwal / Lihat Antrean Siap Jadwal
                    </a>
                </div>
            @endforelse
        </section>
    </x-admin-shell>
@endsection