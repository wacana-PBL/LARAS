@extends('layouts.app')

@section('title', 'Dashboard — LARAS')

@php
        $nilai = is_null($nilaiSempro)
            ? '—'
            : number_format((float) $nilaiSempro, 2, ',', '.');
        $accPenuh = $statusAcc === 'ACC FULL';
        $kelulusanTarget = $pengajuanKelulusan ?? $pengajuan;
        $statusKelulusan = $kelulusanTarget?->status_kelulusan ?? 'belum lulus';
        $labelKelulusan = match ($statusKelulusan) {
            'selesai' => 'SELESAI',
            'lulus' => 'LULUS',
            default => 'BELUM LULUS',
        };
        $dokumenSkripsi = ($kelulusanTarget?->dokumen ?? collect())
            ->where('kategori_dokumen', 'skripsi')
            ->sortByDesc('id')
            ->values();
    @endphp

@section('content')
    <main class="flex min-h-screen bg-white px-[53px] pt-[25px] pb-[52px] pl-[60px] font-sans text-[#111111] max-[901px]:px-7 max-[901px]:pt-[26px] max-[901px]:pb-10 max-[421px]:px-4 max-[421px]:pt-5 max-[421px]:pb-8">
        <div class="mx-auto flex w-full max-w-[1400px] flex-1 flex-col">

            <x-navbar active="Dashboard" />

            <section class="mt-[70px] flex min-h-[117px] flex-col justify-start rounded-[15px] bg-line p-[21px_22px] max-[901px]:mt-[26px] max-[901px]:min-h-0 max-[901px]:p-[18px_20px] max-[421px]:mt-6 max-[421px]:rounded-lg max-[421px]:p-[16px_18px]">
                <h1 class="m-0 text-[24px] font-medium leading-[1.4] text-black max-[901px]:text-[15.5px] max-[421px]:text-[14px]">
                    {{ $pengajuan?->judul_penelitian ?? 'Belum ada pengajuan judul tugas akhir.' }}
                </h1>
                <p class="mt-1.5 text-base font-light leading-[1.4] text-black max-[901px]:text-[12.5px]">
                    {{ $pengajuan
                        ? \Illuminate\Support\Str::headline($pengajuan->jenis_pengajuan).' - Semester '.$pengajuan->semester.' Tahun Ajaran '.$pengajuan->tahun_ajaran
                        : 'Ajukan judul kepada Koordinator Program Studi untuk memulai.' }}
                </p>
            </section>

            <div class="mt-[61px] grid grid-cols-[repeat(2,minmax(0,1fr))] gap-x-[61px] gap-y-[43px] max-[901px]:mt-7 max-[901px]:gap-4 max-[761px]:grid-cols-1 max-[761px]:gap-3">

                <article class="flex min-h-[134px] flex-col rounded-[15px] bg-line p-[19px_12px_19px_31px] max-[901px]:min-h-[128px] max-[901px]:p-[20px_16px_22px_22px] max-[421px]:min-h-[110px] max-[421px]:p-[18px_18px_20px]">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="m-0 text-[20px] font-bold uppercase leading-none text-black max-[901px]:text-[16px] max-[421px]:text-[15px]">Nilai Sempro</h2>
                        <span class="-mt-[7px] flex shrink-0 text-brand">
                            <svg class="size-[46px] max-[901px]:size-[30px] max-[421px]:size-[26px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 6.6c-1.9-1.5-4.1-2-6.5-2v13c2.4 0 4.6.5 6.5 2 1.9-1.5 4.1-2 6.5-2v-13c-2.4 0-4.6.5-6.5 2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                                <path d="M12 6.6v13" stroke="currentColor" stroke-width="1.7" />
                            </svg>
                        </span>
                    </div>
                    <p class="m-0 text-[32px] font-normal leading-[1.1] tabular-nums text-black max-[901px]:mt-[14px] max-[901px]:text-[27px] max-[421px]:text-[26px]">{{ (! empty($semproSummary) && ! $semproSummary['lengkap']) ? '—' : $nilai }}</p>
                    @if (data_get($kesiapanSkripsi, 'sempro.beritaAcara.status') === 'terbit')
                        <p class="mt-2 text-sm font-semibold">Keputusan BA sempro: {{ ucfirst(data_get($kesiapanSkripsi, 'sempro.beritaAcara.keputusan') ?? 'Belum tersedia') }}</p>
                        @if (data_get($kesiapanSkripsi, 'sempro.beritaAcara.keputusan') === 'lulus bersyarat')
                            <p class="mt-1 text-sm">Revisi ditangani di luar aplikasi.</p>
                        @endif
                    @endif
                    @if (! empty($semproSummary))
                        <p class="mt-2 mb-0 text-[13px] font-medium text-[#555b65]">
                            {{ $semproSummary['lengkap']
                                ? 'Lengkap ('.$semproSummary['penilai_masuk'].' / '.$semproSummary['total_penilai'].' penilai)'
                                : 'Menunggu semua penilai ('.$semproSummary['penilai_masuk'].' / '.$semproSummary['total_penilai'].' sudah menilai)' }}
                        </p>
                    @endif
                </article>

                <article class="flex min-h-[134px] flex-col rounded-[15px] bg-line p-[19px_12px_19px_31px] max-[901px]:min-h-[128px] max-[901px]:p-[20px_16px_22px_22px] max-[421px]:min-h-[110px] max-[421px]:p-[18px_18px_20px]">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="m-0 text-[20px] font-bold uppercase leading-none text-black max-[901px]:text-[16px] max-[421px]:text-[15px]">Status Pengajuan {{ $pengajuanSidang?->jenis_pengajuan === 'sidang skripsi' ? 'Skripsi' : 'Sempro' }}</h2>
                        <span class="-mt-[7px] flex shrink-0 text-[#2f9e57]">
                            <svg class="size-[46px] max-[901px]:size-[30px] max-[421px]:size-[26px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 12.8l4.4 4.4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                    </div>
                    <p @class([
                        'm-0 text-[32px] font-normal leading-[1.1] tabular-nums max-[901px]:mt-[14px] max-[901px]:text-[27px] max-[421px]:text-[26px]',
                        'text-[#19a32e]' => $accPenuh,
                        'text-brand' => ! $accPenuh,
                    ])>{{ $statusAcc }}</p>
                </article>

                <article class="flex min-h-[134px] flex-col rounded-[15px] bg-line p-[19px_12px_19px_31px] max-[901px]:min-h-[128px] max-[901px]:p-[20px_16px_22px_22px] max-[421px]:min-h-[110px] max-[421px]:p-[18px_18px_20px]">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="m-0 text-[20px] font-bold uppercase leading-none text-black max-[901px]:text-[16px] max-[421px]:text-[15px]">Bimbingan Valid untuk Skripsi</h2>
                        <span class="-mt-[7px] flex shrink-0 text-brand">
                            <svg class="size-[46px] max-[901px]:size-[30px] max-[421px]:size-[26px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M14 4H7.5A1.5 1.5 0 0 0 6 5.5v13A1.5 1.5 0 0 0 7.5 20h9a1.5 1.5 0 0 0 1.5-1.5V8l-4-4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                                <path d="M13.6 4.3V8.4h4.2M9 12.4h6M9 15.6h6" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" />
                            </svg>
                        </span>
                    </div>
                    <p class="m-0 text-[32px] font-normal leading-[1.1] tabular-nums text-black max-[901px]:mt-[14px] max-[901px]:text-[27px] max-[421px]:text-[26px]">{{ $logbookApproved }} / {{ $logbookTarget }}</p>
                    <p class="mt-2 text-sm">Total termasuk bimbingan seminar proposal.</p>
                    <p class="mt-2 text-sm font-semibold">{{ ($kesiapanSkripsi['boleh_daftar'] ?? false) ? 'Siap mendaftar sidang skripsi' : 'Pendaftaran sidang skripsi belum tersedia' }}</p>
                    <ul class="mt-2 list-disc pl-5 text-sm">
                        @foreach ($kesiapanSkripsi['alasan_blokir'] ?? ['Profil mahasiswa belum tersedia.'] as $alasan)
                            <li>{{ $alasan }}</li>
                        @endforeach
                    </ul>
                    <a class="mt-3 text-sm underline" href="{{ route('mahasiswa.pendaftaran.skripsi') }}">Periksa persyaratan sidang skripsi</a>
                </article>

                <article class="flex min-h-[134px] flex-col rounded-[15px] bg-line p-[19px_12px_19px_31px] max-[901px]:min-h-[128px] max-[901px]:p-[20px_16px_22px_22px] max-[421px]:min-h-[110px] max-[421px]:p-[18px_18px_20px]">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="m-0 text-[20px] font-bold uppercase leading-none text-black max-[901px]:text-[16px] max-[421px]:text-[15px]">Jadwal Sidang</h2>
                        <span class="-mt-[7px] flex shrink-0 text-brand">
                            <svg class="size-[46px] max-[901px]:size-[30px] max-[421px]:size-[26px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="4" y="5.5" width="16" height="15" rx="2.2" stroke="currentColor" stroke-width="1.7" />
                                <path d="M4.4 10.2h15.2M8.6 3.6v3.6M15.4 3.6v3.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </span>
                    </div>
                    <p class="m-0 text-[32px] font-normal leading-[1.1] tabular-nums text-black max-[901px]:mt-[14px] max-[901px]:text-[27px] max-[421px]:text-[26px]">{{ $jadwalSidang }}</p>
                </article>

                <article class="mt-5 flex min-h-[227px] flex-col rounded-[15px] bg-line p-[19px_24px_24px_31px] max-[901px]:mt-0 max-[901px]:min-h-0 max-[901px]:p-[18px_18px_22px] max-[761px]:min-h-0">
                    <h2 class="m-0 text-[20px] font-medium leading-none text-black max-[901px]:text-[17px] max-[421px]:text-[16px]">Dosen Pembimbing</h2>
                    <dl class="mt-9 grid gap-[35px] max-[901px]:mt-[18px] max-[901px]:gap-3">
                        @forelse ($pembimbing as $dosen)
                            <div class="flex min-h-[47px] items-center rounded-[15px] bg-white px-[17px] max-[901px]:min-h-0 max-[901px]:gap-2.5 max-[901px]:px-4 max-[901px]:py-3 max-[761px]:py-[13px] max-[421px]:flex-wrap max-[421px]:gap-[2px_10px]">
                                <dt class="flex-[0_0_187px] text-[20px] leading-[1.2] text-black max-[901px]:flex-none max-[901px]:text-[15px] max-[421px]:flex-[0_0_100%]">Pembimbing:</dt>
                                <dd class="m-0 text-[20px] font-light leading-[1.2] text-black max-[901px]:text-[15px]">{{ $dosen->nama_dosen }}</dd>
                            </div>
                        @empty
                            <div class="flex min-h-[47px] items-center rounded-[15px] bg-white px-[17px] max-[901px]:min-h-0 max-[901px]:px-4 max-[901px]:py-3">
                                <dd class="m-0 text-[20px] font-light leading-[1.2] text-[#555b65] max-[901px]:text-[15px]">Pembimbing belum ditetapkan</dd>
                            </div>
                        @endforelse
                    </dl>
                </article>

                <article class="mt-5 flex min-h-[227px] flex-col rounded-[15px] bg-line p-[19px_24px_24px_31px] max-[901px]:mt-0 max-[901px]:min-h-0 max-[901px]:p-[18px_18px_22px] max-[761px]:min-h-0">
                    <h2 class="m-0 text-[20px] font-medium leading-none text-black max-[901px]:text-[17px] max-[421px]:text-[16px]">Dewan Penguji {{ $pengajuanSidang?->jenis_pengajuan === 'sidang skripsi' ? 'Skripsi' : 'Sempro' }}</h2>
                    @if ($penguji->isNotEmpty())
                        <div class="mt-9 grid grid-cols-[repeat(3,minmax(0,1fr))] gap-[22px] max-[901px]:mt-[18px] max-[901px]:grid-cols-1 max-[901px]:gap-2.5 max-[761px]:gap-2">
                            @foreach ($penguji as $plot)
                                <div class="flex min-h-[136px] flex-col items-center rounded-[15px] bg-white p-[16px_12px_14px] text-center max-[901px]:min-h-0 max-[901px]:p-[12px_14px] max-[761px]:p-[10px_12px]">
                                    <span class="text-[18px] leading-[1.2] text-black max-[901px]:text-[15px]">{{ $plot['label'] }}</span>
                                    <span class="mt-[35px] text-base font-light leading-[1.3] text-black max-[901px]:mt-1.5 max-[901px]:text-[14px]">{{ $plot['nama'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-9 text-base font-light leading-[1.3] text-[#555b65] max-[901px]:mt-[18px] max-[901px]:text-[14px]">Dewan penguji belum ditetapkan.</p>
                    @endif
                </article>

            </div>

            <section class="mt-[43px] flex flex-col gap-4 rounded-[15px] bg-line p-[19px_22px_24px] max-[901px]:mt-4 max-[901px]:p-[18px] max-[421px]:p-4"
                     aria-labelledby="mahasiswa-rincian-nilai">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="m-0 text-[20px] font-bold uppercase leading-none text-black max-[901px]:text-[16px] max-[421px]:text-[15px]" id="mahasiswa-rincian-nilai">Rincian Penilaian</h2>
                </div>

                @forelse ($rincianNilai ?? [] as $rekap)
                    <div class="rounded-[12px] bg-white p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="m-0 text-lg font-semibold text-ink">{{ $rekap['jenis'] }}</h3>
                                <p class="mt-0.5 mb-0 text-sm text-[#555b65] wrap-anywhere">{{ $rekap['judul'] }}</p>
                            </div>
                            <span @class([
                                'rounded-lg px-3 py-1 text-xs font-semibold',
                                'bg-[#daffe0] text-[#067400]' => $rekap['lengkap'],
                                'bg-sand text-ink' => ! $rekap['lengkap'],
                            ])>
                                {{ $rekap['lengkap']
                                    ? 'Lengkap ('.$rekap['penilai_masuk'].'/'.$rekap['total_penilai'].' penilai)'
                                    : 'Menunggu Penilaian Lengkap ('.$rekap['penilai_masuk'].'/'.$rekap['total_penilai'].' penilai)' }}
                            </span>
                        </div>

                        @if ($rekap['lengkap'])
                            <div class="overflow-x-auto">
                                <table class="w-full border-collapse text-left text-sm text-ink">
                                    <thead>
                                        <tr class="border-b border-line text-xs uppercase text-[#555b65]">
                                            <th class="py-2 pr-3 font-semibold">Kriteria</th>
                                            <th class="py-2 px-3 text-right font-semibold">Bobot</th>
                                            <th class="py-2 px-3 text-right font-semibold">Rata-rata</th>
                                            <th class="py-2 pl-3 text-right font-semibold">Berbobot</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rekap['kriteria'] as $item)
                                            <tr class="border-b border-line/60">
                                                <td class="py-2 pr-3">{{ $item['nama'] }}</td>
                                                <td class="py-2 px-3 text-right tabular-nums">{{ rtrim(rtrim(number_format($item['bobot'], 2, '.', ''), '0'), '.') }}%</td>
                                                <td class="py-2 px-3 text-right tabular-nums">{{ $item['rata_rata'] !== null ? number_format($item['rata_rata'], 2, ',', '.') : '—' }}</td>
                                                <td class="py-2 pl-3 text-right font-medium tabular-nums">{{ $item['berbobot'] !== null ? number_format($item['berbobot'], 2, ',', '.') : '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        @if ($rekap['rata_penguji'] !== null && $rekap['nilai_pembimbing'] !== null)
                                            <tr class="border-t border-line text-xs text-[#555b65]">
                                                <td class="pt-3 pr-3" colspan="3">Rata-rata Nilai Penguji</td>
                                                <td class="pt-3 pl-3 text-right tabular-nums">{{ number_format($rekap['rata_penguji'], 2, ',', '.') }}</td>
                                            </tr>
                                            <tr class="text-xs text-[#555b65]">
                                                <td class="py-1 pr-3" colspan="3">Nilai Pembimbing</td>
                                                <td class="py-1 pl-3 text-right tabular-nums">{{ number_format($rekap['nilai_pembimbing'], 2, ',', '.') }}</td>
                                            </tr>
                                        @endif
                                        <tr class="font-semibold text-black">
                                            <td class="pt-2 pr-3" colspan="3">Nilai Akhir</td>
                                            <td class="pt-2 pl-3 text-right text-base tabular-nums">{{ $rekap['nilai_akhir'] !== null ? number_format($rekap['nilai_akhir'], 2, ',', '.') : '—' }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @else
                            <p class="m-0 rounded-lg border border-line bg-[#f8f9fa] px-4 py-3 text-sm text-[#555b65]">
                                Nilai akhir akan ditampilkan setelah semua penguji dan pembimbing selesai memberikan penilaian.
                            </p>
                        @endif

                        @if (! empty($rekap['per_dosen']))
                            <div class="border-t border-line pt-4">
                                <h4 class="m-0 mb-2.5 text-sm font-semibold text-ink">Status Penilaian &amp; Catatan Penguji</h4>
                                <ul class="m-0 grid list-none gap-2.5 p-0 sm:grid-cols-2">
                                    @foreach ($rekap['per_dosen'] as $penilai)
                                        <li class="rounded-lg border border-line bg-[#f8f9fa] p-3 text-sm">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-semibold text-ink">{{ $penilai['nama'] }}</span>
                                                <span class="text-xs font-medium text-[#555b65]">{{ $penilai['peran'] }}</span>
                                            </div>
                                            <div class="mt-1 flex items-center justify-between text-xs">
                                                @if ($penilai['sudah_menilai'])
                                                    <span class="font-semibold text-[#067400]">Sudah menilai</span>
                                                    @if ($rekap['lengkap'])
                                                        <span class="font-semibold tabular-nums text-ink">Skor: {{ number_format((float) $penilai['nilai'], 2, ',', '.') }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-[#555b65]">Belum menilai</span>
                                                @endif
                                            </div>
                                            @if (filled($penilai['catatan']))
                                                <p class="mt-2 mb-0 border-t border-line/70 pt-2 text-xs text-ink wrap-anywhere whitespace-pre-line">
                                                    <strong>Catatan:</strong> {{ $penilai['catatan'] }}
                                                </p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="m-0 text-base font-light leading-[1.4] text-[#555b65]">Belum ada nilai yang masuk dari dosen penguji.</p>
                @endforelse
            </section>

            <section class="mt-6 flex flex-col gap-4 rounded-[15px] bg-line p-[19px_22px_24px] max-[901px]:mt-4 max-[901px]:p-[18px] max-[421px]:p-4"
                     aria-labelledby="mahasiswa-status-akhir">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="m-0 text-[20px] font-bold uppercase leading-none text-black max-[901px]:text-[16px] max-[421px]:text-[15px]" id="mahasiswa-status-akhir">Status Akhir Skripsi</h2>
                    <span @class([
                        'rounded-lg px-3 py-1 text-base font-semibold leading-[1.4]',
                        'bg-[#daffe0] text-[#067400]' => $statusKelulusan === 'selesai',
                        'bg-sand text-ink' => $statusKelulusan === 'lulus',
                        'bg-white text-[#555b65]' => $statusKelulusan === 'belum lulus',
                    ])>{{ $labelKelulusan }}</span>
                </div>

                @if ($errors->any())
                    <div role="alert" class="rounded-lg bg-red-50 p-3 text-red-700">{{ $errors->first() }}</div>
                @endif

                <p class="m-0 text-base font-light leading-[1.4] text-black">
                    @if ($statusKelulusan === 'selesai')
                        Studi kamu sudah selesai. Skripsi final sudah diterima admin.
                        @if ($kelulusanTarget?->tanggal_lulus)
                            Tanggal lulus {{ $kelulusanTarget->tanggal_lulus->locale('id')->translatedFormat('d M Y') }}.
                        @endif
                    @elseif ($statusKelulusan === 'lulus')
                        Kamu sudah dinyatakan lulus. Unggah skripsi final untuk diverifikasi admin. Bukti revisi bisa dilampirkan jika ada.
                    @else
                        Status akhir ditetapkan admin setelah berita acara sidang diterbitkan.
                    @endif
                </p>

                @if ($statusKelulusan === 'lulus')
                    <form method="POST" action="{{ route('mahasiswa.skripsi-final.store') }}" enctype="multipart/form-data" class="flex flex-col gap-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-base font-medium text-black" for="file_skripsi">Skripsi final (PDF, maks. 10 MB)</label>
                            <input id="file_skripsi" name="file_skripsi" type="file" accept="application/pdf" required class="block w-full text-base text-black">
                        </div>
                        <div>
                            <label class="mb-1 block text-base font-medium text-black" for="bukti_revisi">Bukti revisi (PDF/ZIP, maks. 10 MB, opsional)</label>
                            <input id="bukti_revisi" name="bukti_revisi" type="file" accept="application/pdf,application/zip" class="block w-full text-base text-black">
                        </div>
                        <button class="min-h-11 cursor-pointer self-start rounded-lg bg-sand px-5 py-2 font-semibold text-ink hover:bg-brand-light" type="submit">Unggah Skripsi Final</button>
                    </form>
                @endif

                <h3 class="m-0 text-base font-semibold text-ink">Arsip Skripsi Final</h3>
                @if ($dokumenSkripsi->isNotEmpty())
                    <ul class="m-0 flex list-none flex-col gap-2 p-0">
                        @foreach ($dokumenSkripsi as $dokumen)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white p-[10px_14px]">
                                <span class="min-w-0 wrap-anywhere text-base text-black">
                                    {{ $dokumen->nama_file }}
                                    @if ($dokumen->is_final)
                                        <span class="ml-2 rounded bg-sand px-2 py-0.5 text-sm">final</span>
                                    @endif
                                </span>
                                <span class="flex flex-wrap items-center gap-3 text-sm">
                                    <span @class([
                                        'capitalize',
                                        'text-[#067400]' => $dokumen->status_verifikasi === 'diterima',
                                        'text-red-700' => $dokumen->status_verifikasi === 'ditolak',
                                        'text-[#555b65]' => $dokumen->status_verifikasi === 'belum diverifikasi',
                                    ])>{{ $dokumen->status_verifikasi }}</span>
                                    <a class="font-medium text-ink underline underline-offset-2" href="{{ route('mahasiswa.dokumen.unduh', $dokumen) }}">Unduh</a>
                                </span>
                                @if ($dokumen->catatan_verifikasi)
                                    <p class="m-0 basis-full wrap-anywhere whitespace-pre-line text-sm text-red-700">{{ $dokumen->catatan_verifikasi }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="m-0 text-sm text-[#555b65]">Skripsi final dan bukti revisi akan muncul di sini setelah diunggah.</p>
                @endif
            </section>
        </div>
    </main>
@endsection
