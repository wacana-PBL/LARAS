@extends('layouts.app')

@section('title', 'Berita Acara — LARAS')

@section('content')
    <x-admin-shell active="Berita Acara" padding-bottom="pb-[73px]">
        {{-- Header Banner --}}
        <section class="mt-[92px] flex min-h-[120px] flex-wrap items-center justify-between gap-4 rounded-[15px] bg-line px-7 py-6 max-[1101px]:mt-8 max-[1101px]:p-[18px_22px]">
            <div class="space-y-1">
                <h1 class="m-0 text-[22px] font-semibold leading-[1.4] text-ink max-[761px]:text-[19px]">
                    Berita Acara
                </h1>
                <p class="m-0 text-[15px] text-ink/75 max-[761px]:text-[13px]">
                    Kelola draf, penerbitan, dan unduhan berkas PDF berita acara seminar proposal dan sidang skripsi
                </p>
            </div>

            <span class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg bg-sand px-4 text-[15px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:text-[14px]">
                {{ $pengajuans->total() }} Pengajuan
            </span>
        </section>

        {{-- Validation Alerts --}}
        @error('berita_acara')
            <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-5 py-3.5 text-sm font-medium text-rose-800">
                {{ $message }}
            </div>
        @enderror

        {{-- Ringkasan Statistik Halaman Ini --}}
        @php
            $koleksi = $pengajuans->getCollection();
            $jumlahMenunggu = $koleksi->filter(fn ($p) => ($p->beritaAcara?->status ?? 'menunggu') === 'menunggu')->count();
            $jumlahDraft = $koleksi->filter(fn ($p) => $p->beritaAcara?->status === 'draft')->count();
            $jumlahTerbit = $koleksi->filter(fn ($p) => $p->beritaAcara?->status === 'terbit')->count();
        @endphp

        <section class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Ringkasan status berita acara">
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-xs font-semibold tracking-wider text-ink/55 uppercase">Menunggu Draf</p>
                <p class="mt-1.5 text-2xl font-bold text-ink">{{ $jumlahMenunggu }}</p>
            </div>
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-xs font-semibold tracking-wider text-ink/55 uppercase">Draf Tersedia</p>
                <p class="mt-1.5 text-2xl font-bold text-[#EE7816]">{{ $jumlahDraft }}</p>
            </div>
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-xs font-semibold tracking-wider text-ink/55 uppercase">Sudah Terbit</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-600">{{ $jumlahTerbit }}</p>
            </div>
        </section>

        {{-- Filter Cepat Status --}}
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <span class="mr-1 text-xs font-medium text-ink/60">Filter Status:</span>
            <button type="button" data-status="all"
                    class="ba-filter cursor-pointer rounded-lg bg-[#EE7816] px-4 py-1.5 text-xs font-semibold text-white transition">
                Semua
            </button>
            <button type="button" data-status="menunggu"
                    class="ba-filter cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-ink/75 transition hover:border-[#EE7816]">
                Menunggu
            </button>
            <button type="button" data-status="draft"
                    class="ba-filter cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-ink/75 transition hover:border-[#EE7816]">
                Draft
            </button>
            <button type="button" data-status="terbit"
                    class="ba-filter cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-ink/75 transition hover:border-[#EE7816]">
                Terbit
            </button>
        </div>

        @if ($pengajuans->hasPages())
            <x-pagination :paginator="$pengajuans" label="pengajuan" />
        @else
            <nav id="berita-acara-pagination" hidden class="mt-4 flex-col items-center justify-between gap-4 rounded-lg border border-line bg-white px-5 py-4 sm:flex-row" aria-label="Navigasi halaman"></nav>
        @endif

        {{-- Daftar Antrean Berita Acara --}}
        <section id="berita-acara-list"
                 class="scroll-fade mt-4 flex min-w-0 flex-col gap-4 overflow-x-hidden overflow-y-auto overscroll-contain [contain:paint] px-1 pt-1 pb-1 sm:pb-12 sm:max-h-[calc(100vh_-_360px)]"
                 tabindex="0" role="region" aria-label="Daftar berita acara"
                 @if (! $pengajuans->hasPages())
                     data-client-paginate data-per-page="5" data-label="pengajuan" data-paginate-nav="#berita-acara-pagination"
                 @endif>
            @forelse ($pengajuans as $pengajuan)
                @php
                    $hasil = $rekap[$pengajuan->id];
                    $berita = $pengajuan->beritaAcara;
                    $statusRaw = $berita?->status ?? 'menunggu';
                    $badgeClass = match ($statusRaw) {
                        'terbit' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'draft' => 'bg-amber-50 text-amber-800 border-amber-200',
                        default => 'bg-gray-100 text-gray-700 border-gray-200',
                    };
                @endphp

                <article class="ba-card rounded-2xl border border-line bg-white p-5 sm:p-6 transition hover:border-gray-300"
                         data-status="{{ $statusRaw }}"
                         data-paginate-item>
                    <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                        {{-- Kolom Kiri: Identitas Mahasiswa, Judul & Preview Nilai --}}
                        <div class="min-w-0 flex-1 space-y-3">
                            {{-- Baris Badge Status & Nomor BA --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ ucfirst($statusRaw) }}
                                </span>

                                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-0.5 text-xs font-semibold text-indigo-700">
                                    {{ $pengajuan->jenis_pengajuan === 'seminar proposal' ? 'Seminar Proposal' : 'Sidang Skripsi' }}
                                </span>

                                @if ($berita?->nomor)
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-0.5 font-mono text-xs font-medium text-slate-700">
                                        {{ $berita->nomor }}
                                    </span>
                                @endif

                                @if ($hasil['lengkap'])
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-0.5 text-xs font-semibold text-emerald-700">
                                        Lengkap · {{ number_format($hasil['nilai_akhir'], 2, ',', '.') }} · {{ ucfirst($hasil['keputusan']) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-3 py-0.5 text-xs font-semibold text-rose-700">
                                        Belum lengkap
                                    </span>
                                @endif

                                @if ($pengajuan->jadwal?->tanggal_jadwal)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-0.5 text-xs font-medium text-blue-700">
                                        {{ $pengajuan->jenis_pengajuan === 'seminar proposal' ? 'Sempro' : 'Sidang' }}: {{ $pengajuan->jadwal->tanggal_jadwal->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                            </div>

                            {{-- Nama, NIM & Judul Penelitian --}}
                            <div>
                                <h2 class="text-base font-bold text-ink">
                                    {{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}
                                    <span class="ml-1 text-xs font-normal text-ink/60">
                                        ({{ $pengajuan->mahasiswa?->nim ?? '-' }})
                                    </span>
                                </h2>
                                <p class="mt-1 text-sm text-ink/80 leading-relaxed">
                                    {{ $pengajuan->judul_penelitian }}
                                </p>
                            </div>

                            {{-- Panel Preview Rekap Dewan Penguji --}}
                            <details class="group rounded-xl border border-line bg-[#FAFAFA] px-4 py-3 text-xs text-ink">
                                <summary class="flex cursor-pointer list-none items-center justify-between font-semibold text-ink/80 select-none">
                                    <span>Rekap dewan penguji &amp; rincian nilai</span>
                                    <span class="text-[11px] font-medium text-[#EE7816] group-open:hidden">Lihat detail &darr;</span>
                                    <span class="hidden text-[11px] font-medium text-ink/50 group-open:inline">Tutup &uarr;</span>
                                </summary>
                                <div class="mt-3 border-t border-line pt-3">
                                    @include('components.rekap-sidang', ['rekap' => $hasil])
                                </div>
                            </details>
                        </div>

                        {{-- Kolom Kanan: Tombol Aksi Generate Draft / Publish / Unduh --}}
                        <div class="flex shrink-0 flex-wrap items-center gap-2.5 lg:flex-col lg:items-stretch lg:w-48">
                            @if ($statusRaw !== 'terbit')
                                @if ($hasil['lengkap'])
                                    <form method="POST" action="{{ route('admin.berita-acara.draft', $pengajuan) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full cursor-pointer rounded-xl bg-[#EE7816] px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#d8690f]">
                                            {{ $berita ? 'Perbarui draf PDF' : 'Buat draf PDF' }}
                                        </button>
                                    </form>
                                @else
                                    <button type="button" disabled
                                            title="Seluruh dewan penguji harus menyelesaikan penilaian terlebih dahulu"
                                            class="w-full cursor-not-allowed rounded-xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-xs font-semibold text-gray-400">
                                        Buat draf PDF
                                    </button>
                                @endif

                                @if ($hasil['lengkap'] && $statusRaw === 'draft')
                                    <form method="POST" action="{{ route('admin.berita-acara.publish', $pengajuan) }}"
                                          onsubmit="return confirm('Terbitkan berita acara ini? Setelah terbit, dokumen tidak dapat diubah kembali.')">
                                        @csrf
                                        <button type="submit"
                                                class="w-full cursor-pointer rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700">
                                            Terbitkan
                                        </button>
                                    </form>
                                @else
                                    <button type="button" disabled
                                            title="{{ ! $hasil['lengkap'] ? 'Penilaian belum lengkap' : 'Buat draf PDF terlebih dahulu sebelum menerbitkan' }}"
                                            class="w-full cursor-not-allowed rounded-xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-xs font-semibold text-gray-400">
                                        Terbitkan
                                    </button>
                                @endif
                            @endif

                            @if ($berita?->file_path)
                                <a href="{{ route('admin.berita-acara.preview', $pengajuan) }}" target="_blank" rel="noopener"
                                   class="inline-flex w-full items-center justify-center rounded-xl border border-[#EE7816] bg-white px-4 py-2.5 text-xs font-semibold text-[#EE7816] transition hover:bg-[#FFF4EA]">
                                    Pratinjau PDF
                                </a>
                                <a href="{{ route('admin.berita-acara.download', $pengajuan) }}"
                                   class="inline-flex w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-xs font-semibold text-ink transition hover:border-ink">
                                    Unduh PDF
                                </a>
                                @if ($berita->status === 'terbit')
                                    <form method="POST" action="{{ route('admin.berita-acara.email', $pengajuan) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full cursor-pointer rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-xs font-semibold text-ink transition hover:border-ink">
                                            Kirim ulang email
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-line bg-white p-10 text-center text-sm text-ink/60">
                    Belum ada pengajuan seminar proposal atau sidang skripsi.
                </div>
            @endforelse
        </section>
    </x-admin-shell>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buttons = document.querySelectorAll('.ba-filter');
            const cards = document.querySelectorAll('.ba-card');
            const list = document.getElementById('berita-acara-list');

            buttons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const status = btn.dataset.status;
                    buttons.forEach(b => {
                        b.className = 'ba-filter cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-ink/75 transition hover:border-[#EE7816]';
                    });
                    btn.className = 'ba-filter cursor-pointer rounded-lg bg-[#EE7816] px-4 py-1.5 text-xs font-semibold text-white transition';

                    cards.forEach(card => {
                        const hidden = status !== 'all' && card.dataset.status !== status;
                        card.dataset.filterHidden = hidden ? 'true' : 'false';

                        if (!list?.hasAttribute('data-client-paginate')) {
                            card.classList.toggle('hidden', hidden);
                        }
                    });

                    if (list?.hasAttribute('data-client-paginate')) {
                        list.dispatchEvent(new CustomEvent('paginate:refresh'));
                    }
                });
            });
        });
    </script>
@endsection