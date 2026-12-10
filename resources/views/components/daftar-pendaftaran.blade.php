@props([
    'syarat',
    'mahasiswa',
    'judul',
    'pembimbing',
    'jadwal',
    'bisaDaftar',
])

<div class="mt-[26px] max-[1101px]:mt-[22px]">
    <section class="min-h-[160px] rounded-[12px] border border-stage bg-line p-6 max-[761px]:p-[20px_18px]" aria-labelledby="dfs-status">
        <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="dfs-status">Kesiapan Pendaftaran</h2>

        <div class="mt-[33px] grid grid-cols-[repeat(3,minmax(0,1fr))] gap-x-[60px] gap-y-6 max-[1101px]:mt-[22px] max-[1101px]:grid-cols-1 max-[1101px]:gap-3.5">
            @foreach ($syarat as $item)
                <div>
                    <p class="font-semibold">{{ $item['label'] }}</p>
                    <p @class([
                        'mt-1 text-sm font-medium',
                        'text-green-800' => $item['terpenuhi'] === true,
                        'text-red-800' => $item['terpenuhi'] === false,
                    ])>
                        {{ match ($item['terpenuhi']) {
                            true => 'Terpenuhi',
                            false => 'Belum terpenuhi',
                            default => 'Belum dapat diperiksa',
                        } }}
                    </p>
                    @if (filled($item['catatan']))
                        <p class="mt-1 text-sm">{{ $item['catatan'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <div class="mt-6 flex items-start gap-6 max-[1101px]:flex-col max-[1101px]:gap-5">
        <section class="min-h-[440px] w-[calc(60%-12px)] rounded-[12px] bg-line p-6 max-[1101px]:min-h-0 max-[1101px]:w-full max-[761px]:p-[20px_18px]"
                 aria-labelledby="dfs-data">
            <div class="flex items-center gap-3">
                <span class="flex shrink-0 text-brand">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M14 3.5H7.6A1.6 1.6 0 0 0 6 5.1v13.8a1.6 1.6 0 0 0 1.6 1.6h8.8a1.6 1.6 0 0 0 1.6-1.6V7.5l-4-4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                        <path d="M13.6 3.8v3.9h4M9 12.6h6M9 16h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                    </svg>
                </span>
                <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="dfs-data">Data Pengajuan</h2>
            </div>

            <div class="mt-7 grid grid-cols-[372px_minmax(0,1fr)] gap-x-6 max-[1101px]:grid-cols-1 max-[1101px]:gap-3.5">
                <div class="flex flex-col">
                    <span class="text-base font-normal leading-[1.5]">Nama Mahasiswa</span>
                    <span class="wrap-anywhere text-[20px] font-normal leading-[1.5] max-[761px]:text-[17px]">{{ $mahasiswa?->nama_mahasiswa ?? auth()->user()?->name ?? 'Belum tersedia' }}</span>
                </div>
                <div class="flex flex-col">
                    <span class="text-base font-normal leading-[1.5]">NIM</span>
                    <span class="text-[20px] font-normal leading-[1.5] max-[761px]:text-[17px]">{{ $mahasiswa?->nim ?? 'Belum tersedia' }}</span>
                </div>
            </div>

            <div class="my-[18px] h-px bg-muted/85"></div>

            <div class="flex flex-col">
                <span class="text-base font-normal leading-[1.5]">Judul Skripsi</span>
                <span class="wrap-anywhere text-base font-normal leading-[1.5]">{{ $judul ?? 'Judul belum tersedia.' }}</span>
            </div>

            <div class="my-[18px] h-px bg-muted/85"></div>

            <div class="flex flex-col">
                <span class="text-base font-normal leading-[1.5]">Dosen Pembimbing</span>
                <p class="wrap-anywhere text-[15px] leading-[1.4]">{{ $pembimbing ?? 'Belum tersedia.' }}</p>
            </div>
        </section>

        <section class="min-h-[440px] w-[calc(40%-12px)] rounded-[12px] bg-line p-6 max-[1101px]:min-h-0 max-[1101px]:w-full max-[761px]:p-[20px_18px]"
                 aria-labelledby="dfs-info">
            <div class="flex items-center gap-3">
                <span class="flex shrink-0 text-brand">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="8.6" stroke="currentColor" stroke-width="1.7" />
                        <path d="M12 7.4V12l3.2 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                    </svg>
                </span>
                <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="dfs-info">Informasi Penjadwalan</h2>
            </div>

            <span class="mt-5 inline-flex h-8 max-w-full items-center rounded-2xl bg-sand px-[14px] text-[13px] font-semibold whitespace-nowrap text-ink">
                {{ $jadwal ? 'Sudah dijadwalkan' : 'Belum dijadwalkan' }}
            </span>
            @unless ($jadwal)
                <p class="mt-[14px] text-base font-normal leading-[1.4]">Admin menginput jadwal setelah pendaftaran diproses.</p>
            @endunless

            <div class="mt-[30px] grid gap-6">
                <div class="flex items-center gap-3">
                    <span class="flex shrink-0 text-ink">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="4" y="5.5" width="16" height="15" rx="2.2" stroke="currentColor" stroke-width="1.7" />
                            <path d="M4.4 10.2h15.2M8.6 3.6v3.6M15.4 3.6v3.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                    </span>
                    <span class="flex-[0_0_120px] text-[14px] font-medium tracking-[0.02em] max-[421px]:flex-none">TANGGAL</span>
                    <span class="text-base font-normal">{{ $jadwal?->tanggal_jadwal?->format('d/m/Y') ?? 'Belum tersedia' }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="flex shrink-0 text-ink">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="8.6" stroke="currentColor" stroke-width="1.7" />
                            <path d="M12 7.4V12l3.2 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                    </span>
                    <span class="flex-[0_0_120px] text-[14px] font-medium tracking-[0.02em] max-[421px]:flex-none">WAKTU</span>
                    <span class="text-base font-normal">
                        {{ $jadwal ? substr($jadwal->waktu_mulai, 0, 5).'–'.substr($jadwal->waktu_selesai, 0, 5) : 'Belum tersedia' }}
                    </span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="flex shrink-0 text-ink">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 21s6.4-5.4 6.4-10.2A6.4 6.4 0 0 0 5.6 10.8C5.6 15.6 12 21 12 21Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                            <circle cx="12" cy="10.4" r="2.4" stroke="currentColor" stroke-width="1.7" />
                        </svg>
                    </span>
                    <span class="flex-[0_0_120px] text-[14px] font-medium tracking-[0.02em] max-[421px]:flex-none">TEMPAT</span>
                    <span class="text-base font-normal">{{ $jadwal?->ruangan?->kode_ruangan ?? $jadwal?->lokasi_jadwal ?? 'Belum tersedia' }}</span>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-[35px] flex flex-wrap items-center justify-end gap-[21px] max-[1101px]:mt-6 max-[1101px]:gap-3">
        <button class="min-h-11 rounded-lg border border-muted bg-white px-5 text-sm font-bold text-ink"
                type="button" data-notif-open="notif-periksa-data">Periksa Data</button>
        <button class="btn-primary min-h-11 rounded-[10px] bg-brand px-5 font-semibold text-ink disabled:cursor-not-allowed disabled:opacity-60"
                type="button" id="skripsi-daftar" @disabled(! $bisaDaftar)
                @if ($bisaDaftar) data-notif-open="notif-konfirmasi-sidang" @endif>Daftar Sidang</button>
    </div>
</div>
