@extends('layouts.dosen')

@section('title', 'Dashboard Dosen — LARAS')

@section('content')
    @php
        $statusAkhir = [
            'belum lulus' => ['BELUM LULUS', 'bg-white text-[#555b65]'],
            'lulus' => ['LULUS', 'bg-sand text-ink'],
            'selesai' => ['SELESAI', 'bg-[#daffe0] text-[#067400]'],
        ];
        $pendingGrades = array_filter($pendingGrades, fn ($exam) => ! in_array(
            $exam['status_kelulusan'] ?? null,
            ['lulus', 'selesai'],
            true,
        ));
    @endphp

    <section class="rounded-[15px] bg-line px-6 py-5 shadow-[0_4px_4px_rgb(0_0_0/0.15)] max-[761px]:p-[16px_18px]"
             aria-label="Ringkasan dosen">
        <h1 class="m-0 text-[24px] font-medium leading-[1.4] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px]">Dashboard Dosen</h1>
        <p class="mt-2 text-[18px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px]">Sistem Manajemen Sidang &amp; Bimbingan Mahasiswa</p>
    </section>

    <section class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-3 max-[1101px]:mt-7 max-[1101px]:gap-5"
             aria-label="Statistik bimbingan dan penilaian">
        @foreach ($metrics as $metric)
            <article @class([
                'rounded-[15px] bg-line p-6',
                'shadow-[0_10px_4px_#020100]' => $loop->first,
                'shadow-[0_10px_4px_#ed7a1c]' => ! $loop->first,
            ])>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="m-0 text-[20px] font-medium leading-[1.4] text-ink max-[1101px]:text-[17px]">{{ $metric['label'] }}</h2>
                    @if ($metric['icon'])
                        <img class="size-9 shrink-0" src="{{ asset('images/dosen/dashboard/' . $metric['icon'] . '.png') }}" width="36" height="36" alt="">
                    @else
                        <svg class="size-8 shrink-0 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 16 16 12 12 8"></polyline>
                            <line x1="8" y1="12" x2="16" y2="12"></line>
                        </svg>
                    @endif
                </div>
                <p class="mt-3 mb-1 text-[32px] font-medium leading-[48px] text-ink max-[1101px]:text-[28px] max-[1101px]:leading-[40px]">{{ $metric['value'] }}</p>
                <p class="m-0 text-base font-medium leading-[1.4] text-brand max-[1101px]:text-[14px]">{{ $metric['note'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-10 grid grid-cols-1 gap-8 lg:grid-cols-3 max-[1101px]:mt-7 max-[1101px]:gap-5"
             aria-label="Pantauan dan tindakan">
        <section class="rounded-[15px] bg-line p-6 lg:col-span-2" id="pantauan">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 class="m-0 text-[22px] font-medium text-ink max-[761px]:text-[18px]">Pantauan Mahasiswa Bimbingan</h2>
                <a class="text-sm font-semibold text-brand hover:underline" href="{{ route('dosen.pantauan-mahasiswa') }}">
                    Lihat Semua &rarr;
                </a>
            </div>

            @if ($activities)
                <ul class="mt-6 flex list-none flex-col gap-5 p-0" id="activities">
                    @foreach ($activities as $activity)
                        <li @class([
                            'flex min-h-[82px] rounded-lg bg-[#bebebe] px-4 py-3',
                            'flex-col justify-center border-l-4 border-brand' => isset($activity['project']),
                            'items-center justify-between gap-3 border-l-4 border-muted max-[600px]:flex-wrap' => ! isset($activity['project']),
                        ]) @if ($loop->index >= 2) hidden @endif>
                            <strong class="text-[18px] font-medium text-ink max-[761px]:text-[15px]">{{ $activity['name'] }}</strong>
                            <span class="text-sm font-light text-ink">{{ $activity['project'] ?? $activity['milestone'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-5 text-sm text-ink">Belum ada aktivitas bimbingan.</p>
            @endif
        </section>

        <section class="rounded-[15px] bg-line p-6">
            @if ($pendingGrades)
                <h2 class="m-0 text-[20px] font-medium text-[#ce0003]">Tindakan Diperlukan!</h2>
                <p class="mt-2 text-sm text-[#ce0003]">Ada {{ count($pendingGrades) }} mahasiswa yang belum Anda input nilainya.</p>
                <div class="mt-5 space-y-4">
                    @foreach ($pendingGrades as $exam)
                        <div class="rounded-lg border border-ink/40 bg-white/60 p-4">
                            <h3 class="m-0 text-[18px] font-medium text-ink">{{ $exam['name'] }}</h3>
                            <p class="mt-1 text-sm text-ink/80">{{ $exam['exam'] }}</p>
                            <a href="{{ $exam['url'] ?? route('dosen.detail-penilaian') }}"
                               class="mt-3 block w-full rounded-lg bg-brand px-3 py-2 text-center text-sm font-semibold text-ink transition hover:bg-brand-dark">
                                Form Input Nilai
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <h2 class="m-0 text-[20px] font-medium text-ink">Penilaian</h2>
                <p class="mt-4 text-sm text-ink">Tidak ada nilai yang perlu diinput.</p>
            @endif
        </section>
    </section>

    <section class="mt-8 rounded-[15px] bg-line p-6 max-[761px]:p-4" aria-labelledby="dosen-status-akhir">
        <h2 class="m-0 text-lg font-semibold text-ink" id="dosen-status-akhir">Status Akhir Skripsi</h2>
        @if (isset($kelulusanDashboard))
            <dl class="mt-4 grid grid-cols-3 gap-3 max-[480px]:grid-cols-1">
                @foreach ($statusAkhir as $status => [$label, $badge])
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white p-3" data-status-kelulusan="{{ $status }}">
                        <dt class="rounded-lg px-2 py-1 text-sm font-semibold {{ $badge }}">{{ $label }}</dt>
                        <dd class="m-0 text-xl font-semibold tabular-nums">{{ $kelulusanDashboard['jumlah'][$status] ?? '—' }}</dd>
                    </div>
                @endforeach
            </dl>

            <ul class="mt-4 flex list-none flex-col gap-2 p-0">
                @forelse ($kelulusanDashboard['mahasiswa'] ?? [] as $mahasiswa)
                    @php([$label, $badge] = $statusAkhir[$mahasiswa['status_kelulusan'] ?? ''] ?? ['Status belum tersedia', 'bg-line text-ink'])
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-3 py-2">
                        <span class="min-w-0 wrap-anywhere">{{ $mahasiswa['nama_mahasiswa'] }}</span>
                        <span class="rounded-lg px-2 py-1 text-sm font-semibold {{ $badge }}">{{ $label }}</span>
                    </li>
                @empty
                    <li class="text-sm text-ink">Belum ada pengajuan skripsi.</li>
                @endforelse
            </ul>
        @else
            <p class="mt-3 text-sm text-ink">Data kelulusan belum tersedia.</p>
        @endif
    </section>
@endsection
