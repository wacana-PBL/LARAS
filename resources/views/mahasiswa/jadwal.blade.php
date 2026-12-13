@extends('layouts.app')

@section('title', 'Jadwal — LARAS')

@section('content')
    @php
        $jadwals = $jadwals ?? collect();
        $focusDate = $jadwals->first()?->tanggal_jadwal
            ? \Carbon\Carbon::parse($jadwals->first()->tanggal_jadwal)
            : now();

        $startOfMonth = $focusDate->copy()->startOfMonth();
        $endOfMonth = $focusDate->copy()->endOfMonth();
        $calendarStart = $startOfMonth->copy()->startOfWeek(\Carbon\Constants\UnitValue::SUNDAY);
        $calendarEnd = $endOfMonth->copy()->endOfWeek(\Carbon\Constants\UnitValue::SATURDAY);

        $weeks = [];
        $cursor = $calendarStart->copy();
        while ($cursor <= $calendarEnd) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = $cursor->copy();
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        $jadwalType = fn (?string $jenis): string => match (strtolower((string) ($jenis ?? 'sidang'))) {
            'bimbingan' => 'bimbingan',
            'revisi', 'deadline revisi' => 'revisi',
            default => 'sidang',
        };

        $defaultColors = [
            'bimbingan' => '#ff383c',
            'sidang' => '#23a436',
            'revisi' => '#ff8d28',
        ];

        $jadwalColorClass = fn (?string $jenis): string => match ($jadwalType($jenis)) {
            'bimbingan' => 'bg-[#ff383c]',
            'revisi' => 'bg-[#ff8d28]',
            default => 'bg-success',
        };

        $highlightDates = $jadwals->mapWithKeys(function ($j) use ($jadwalType, $jadwalColorClass) {
            $jenis = $j->pengajuan->jenis_pengajuan ?? null;

            return [
                \Carbon\Carbon::parse($j->tanggal_jadwal)->toDateString() => [
                    'type' => $jadwalType($jenis),
                    'class' => $jadwalColorClass($jenis),
                ],
            ];
        })->all();

        $prefs = [
            ['type' => 'bimbingan', 'label' => 'BIMBINGAN', 'meter' => 'bg-[#ff383c]', 'color' => $defaultColors['bimbingan']],
            ['type' => 'sidang', 'label' => 'SIDANG', 'meter' => 'bg-success', 'color' => $defaultColors['sidang']],
            ['type' => 'revisi', 'label' => 'DEADLINE REVISI', 'meter' => 'bg-[#ff8d28]', 'color' => $defaultColors['revisi']],
        ];
    @endphp

    <main
        class="flex min-h-screen bg-white px-[53px] pt-[25px] pb-11 pl-[60px] font-sans text-ink max-[1101px]:p-[26px_28px_40px] max-[421px]:p-[20px_16px_32px]">
        <div class="mx-auto flex w-full max-w-[1327px] flex-1 flex-col">

            <x-navbar active="Jadwal" />

            <section
                class="mt-[67px] grid grid-cols-[665px_minmax(0,1fr)] gap-[31px] rounded-[15px] bg-line px-[21px] pt-[19px] pb-[41px] pl-[30px] max-[1101px]:mt-[26px] max-[1101px]:grid-cols-1 max-[1101px]:gap-6 max-[1101px]:px-[18px] max-[1101px]:pt-[18px] max-[1101px]:pb-6 max-[421px]:rounded-lg max-[421px]:px-3 max-[421px]:pt-4 max-[421px]:pb-5"
                aria-label="Kalender dan jadwal terdekat">
                <div>
                    <h1 class="m-0 text-center text-[24px] font-semibold leading-9 uppercase max-[1101px]:text-[19px]">
                        {{ $focusDate->locale('id')->translatedFormat('F, Y') }}
                    </h1>

                    <div
                        class="mt-[21px] rounded-[15px] bg-white px-3 pt-[31px] pb-[14px] max-[1101px]:mt-3 max-[1101px]:px-1.5 max-[1101px]:pt-[18px] max-[1101px]:pb-1.5">
                        <div class="grid grid-cols-7" aria-hidden="true">
                            @foreach (['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'] as $day)
                                <span
                                    class="text-center text-[20px] font-semibold leading-[30px] max-[761px]:text-[13px]">{{ $day }}</span>
                            @endforeach
                        </div>

                        <div class="mt-[29px]">
                            @foreach ($weeks as $week)
                                <div class="grid grid-cols-7">
                                    @foreach ($week as $dayObj)
                                        @php
                                            $dateStr = $dayObj->toDateString();
                                            $isCurrentMonth = $dayObj->month === $focusDate->month;
                                            $mark = $highlightDates[$dateStr] ?? null;
                                        @endphp
                                        <span
                                            class="flex h-[74px] items-center justify-center text-[20px] font-semibold leading-none max-[761px]:h-[52px] max-[761px]:text-[15px] max-[421px]:h-11 max-[421px]:text-[14px] {{ $isCurrentMonth ? '' : 'text-gray-300' }}">
                                            <span
                                                @if ($mark) data-jadwal-type="{{ $mark['type'] }}" @endif
                                                @class([
                                                    'flex size-[49px] items-center justify-center rounded-full max-[761px]:size-[34px] max-[421px]:size-[30px] transition-colors',
                                                    (($mark['class'] ?? '') . ' text-white') => (bool) $mark,
                                                ])>{{ $dayObj->day }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-[57px] max-[1101px]:mt-0">
                    <h2 class="m-0 text-[24px] font-semibold leading-9 max-[1101px]:text-[19px]">Jadwal Terdekat</h2>

                    <div class="mt-[17px] grid gap-[26px]">
                        @forelse ($jadwals as $jadwal)
                            @php
                                $tglLabel = \Carbon\Carbon::parse($jadwal->tanggal_jadwal)->locale('id')->translatedFormat('d, F Y');
                                $ruangLabel = $jadwal->ruangan
                                    ? $jadwal->ruangan->kode_ruangan . ($jadwal->ruangan->nama_gedung ? ' (' . $jadwal->ruangan->nama_gedung . ')' : '')
                                    : ($jadwal->lokasi_jadwal ?? '-');
                                $jamLabel = substr($jadwal->waktu_mulai ?? '', 0, 5) . '–' . substr($jadwal->waktu_selesai ?? '', 0, 5);
                                $cardType = $jadwalType($jadwal->pengajuan->jenis_pengajuan ?? null);
                                $cardColorClass = $jadwalColorClass($jadwal->pengajuan->jenis_pengajuan ?? null);
                            @endphp
                            <article class="overflow-hidden rounded-[30px] bg-white">
                                <p
                                    data-jadwal-type="{{ $cardType }}"
                                    class="flex h-[60px] items-center {{ $cardColorClass }} px-[23px] text-[18px] font-semibold leading-[1.2] text-white transition-colors max-[1101px]:h-12 max-[1101px]:text-[15px] max-[761px]:px-4">
                                    {{ $tglLabel }} &bull; {{ $jamLabel }}
                                </p>
                                <div class="border-t border-black px-[23px] py-3.5 text-black max-[761px]:px-4">
                                    <p class="text-[20px] font-semibold uppercase leading-[1.2] max-[1101px]:text-[16px]">
                                        {{ $jadwal->pengajuan->jenis_pengajuan ?? 'SIDANG' }}
                                    </p>
                                    <p class="mt-1 text-sm text-gray-700">
                                        Ruang: {{ $ruangLabel }} &bull; Penguji: {{ $jadwal->dosen->nama_dosen ?? '-' }}
                                    </p>
                                </div>
                            </article>
                        @empty
                            <article class="overflow-hidden rounded-[30px] bg-white p-6 text-sm text-gray-600">
                                Belum ada jadwal sidang atau seminar proposal yang ditetapkan untuk Anda.
                            </article>
                        @endforelse
                    </div>

                    <p class="mt-[37px] text-base font-normal leading-[1.4]">
                        Silahkan untuk mengikuti kegiatan pada waktu-nya agar dapat menyelesaikan Proposal / Skripsi tepat
                        waktu
                    </p>
                </div>
            </section>

            <section
                class="mt-[27px] rounded-[22px] bg-line pt-[11px] pr-14 pb-[23px] pl-[19px] max-[1101px]:mt-5 max-[1101px]:px-4 max-[1101px]:pt-4 max-[1101px]:pb-5 max-[421px]:rounded-[14px] max-[421px]:px-3 max-[421px]:pt-3.5 max-[421px]:pb-[18px]"
                aria-labelledby="jdw-prefs-title">
                <h2 class="m-0 text-[24px] font-semibold leading-9 max-[1101px]:text-[19px]" id="jdw-prefs-title">PREFERENSI
                </h2>

                <div class="mt-[26px] grid gap-[21px]">
                    @foreach ($prefs as $pref)
                        <div class="flex h-[52px] items-stretch overflow-hidden rounded-lg bg-white">
                            <span
                                class="flex flex-1 items-center pl-[37px] text-[20px] font-normal leading-[1.2] text-black max-[1101px]:text-[15px] max-[761px]:pl-4 max-[421px]:pl-3 max-[421px]:text-[12.5px]">{{ $pref['label'] }}</span>
                            <label
                                data-pref-bar="{{ $pref['type'] }}"
                                title="Klik untuk ubah warna {{ $pref['label'] }}"
                                class="relative flex flex-[0_0_360px] cursor-pointer items-center justify-center gap-2.5 text-sm font-semibold text-white transition hover:brightness-95 max-[1101px]:flex-[0_0_33%] max-[761px]:flex-[0_0_34%] {{ $pref['meter'] }}">
                                <input
                                    type="color"
                                    value="{{ $pref['color'] }}"
                                    data-pref-color="{{ $pref['type'] }}"
                                    aria-label="Pilih warna {{ $pref['label'] }}"
                                    class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                <svg class="pointer-events-none size-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span class="pointer-events-none max-[421px]:hidden">Ubah Warna</span>
                            </label>
                        </div>
                    @endforeach
                </div>

                <div class="mt-[21px] flex justify-end">
                    <button
                        id="jdw-reset-colors"
                        class="flex h-[52px] w-[360px] cursor-pointer items-center justify-center gap-2.5 rounded-[25px] border-0 btn-primary bg-brand px-6 text-[18px] font-semibold text-white transition max-[1101px]:w-full max-[1101px]:text-[16px] max-[421px]:text-[14px]"
                        type="button">
                        Reset Warna Default
                    </button>
                </div>
            </section>

        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const storageKey = @json('laras_jadwal_colors_' . auth()->id());
            const defaults = @json($defaultColors);

            const contrastText = (hex) => {
                const clean = String(hex || '').replace('#', '');
                if (clean.length !== 6) return '#ffffff';
                const r = parseInt(clean.slice(0, 2), 16);
                const g = parseInt(clean.slice(2, 4), 16);
                const b = parseInt(clean.slice(4, 6), 16);
                const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
                return luminance > 0.65 ? '#111827' : '#ffffff';
            };

            const loadColors = () => {
                try {
                    const parsed = JSON.parse(localStorage.getItem(storageKey) || '{}');
                    return { ...defaults, ...(parsed && typeof parsed === 'object' ? parsed : {}) };
                } catch {
                    return { ...defaults };
                }
            };

            const applyColors = (colors) => {
                Object.entries(colors).forEach(([type, hex]) => {
                    const text = contrastText(hex);
                    document.querySelectorAll(`[data-pref-bar="${type}"]`).forEach((el) => {
                        el.style.backgroundColor = hex;
                        el.style.color = text;
                    });
                    document.querySelectorAll(`[data-pref-color="${type}"]`).forEach((input) => {
                        input.value = hex;
                    });
                    document.querySelectorAll(`[data-jadwal-type="${type}"]`).forEach((el) => {
                        el.style.backgroundColor = hex;
                        el.style.color = text;
                    });
                });
            };

            let currentColors = loadColors();
            applyColors(currentColors);

            document.querySelectorAll('[data-pref-color]').forEach((input) => {
                input.addEventListener('input', (event) => {
                    const type = event.target.dataset.prefColor;
                    currentColors = { ...currentColors, [type]: event.target.value };
                    applyColors(currentColors);
                    try {
                        localStorage.setItem(storageKey, JSON.stringify(currentColors));
                    } catch {
                        // Abaikan jika localStorage tidak tersedia.
                    }
                });
            });

            document.getElementById('jdw-reset-colors')?.addEventListener('click', () => {
                currentColors = { ...defaults };
                applyColors(currentColors);
                try {
                    localStorage.removeItem(storageKey);
                } catch {
                    // Abaikan jika localStorage tidak tersedia.
                }
            });
        });
    </script>
@endsection