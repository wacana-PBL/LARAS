@extends('layouts.app')

@section('title', 'Daftar Dosen — LARAS')

@section('content')
    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-[15px] bg-line px-6 py-5 max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="Daftar dosen">
            <div class="min-w-0">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">Daftar Dosen</h1>
                <p class="mt-2 text-[16px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px] max-[421px]:text-[13px]">Informasi dosen, peran saat ini, dan penggunaan kuota bimbingan.</p>
            </div>

            <span class="inline-flex h-11 w-auto shrink-0 items-center justify-center rounded-lg bg-sand px-3 text-[16px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:px-3.5 max-[1101px]:text-[14px]">{{ $dosens->count() }} Dosen</span>
        </section>

        <section class="mt-8" aria-labelledby="dosen-list-title">
            <h2 id="dosen-list-title" class="sr-only">Daftar dosen dan kuota bimbingan</h2>
            <nav id="dosen-pagination" hidden class="mb-4 flex-col items-center justify-between gap-4 rounded-lg border border-line bg-white px-5 py-4 sm:flex-row" aria-label="Navigasi halaman"></nav>
            <div class="overflow-x-auto rounded-lg shadow-[inset_0_0_0_1px_#b8b8b8]">
                <table class="w-full min-w-[760px] border-collapse bg-white text-left">
                    <thead class="bg-line text-sm font-semibold text-muted"><tr><th class="p-4">NAMA DOSEN / NIDN</th><th class="p-4">PERAN SAAT INI</th><th class="p-4">PENGAJUAN</th><th class="p-4">KUOTA PEMBIMBING</th><th class="p-4">STATUS</th></tr></thead>
                    <tbody data-client-paginate data-per-page="10" data-label="dosen" data-paginate-nav="#dosen-pagination">
                        @forelse ($dosens as $dosen)
                            @php $assignments = $dosen->activeRoleAssignments(); @endphp
                            <tr class="border-t border-line" data-paginate-item>
                                <td class="p-4"><p class="font-medium text-ink">{{ $dosen->nama_dosen }}</p><p class="mt-1 text-xs text-muted">NIDN: {{ $dosen->nidn ?? '—' }}</p></td>
                                <td class="p-4">{{ $assignments->pluck('role')->map(fn ($role) => $roles[$role] ?? ucfirst($role))->unique()->join(', ') ?: 'Belum ditetapkan' }}</td>
                                <td class="p-4 text-sm">{{ $assignments->map(fn ($assignment) => $assignment->pengajuan?->mahasiswa?->nama_mahasiswa)->filter()->unique()->join(', ') ?: '—' }}</td>
                                <td class="p-4">{{ $dosen->pengajuan_pembimbing_aktif_count }} / {{ $dosen->kuota_bimbingan }}</td>
                                <td class="p-4">{{ $dosen->pengajuan_pembimbing_aktif_count >= $dosen->kuota_bimbingan ? 'Kuota penuh' : 'Tersedia' }}</td>
                            </tr>
                        @empty
                            <tr><td class="p-8 text-center text-muted" colspan="5">Belum ada data dosen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </x-admin-shell>
@endsection
