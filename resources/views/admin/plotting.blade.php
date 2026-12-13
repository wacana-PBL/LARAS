@extends('layouts.app')

@section('title', 'Plotting Pengajuan — LARAS')

@section('content')
    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-[15px] bg-line px-6 py-5 max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="Plotting pengajuan">
            <div class="min-w-0">
                <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">Plotting Dosen Pengajuan</h1>
                <p class="mt-2 text-[16px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px] max-[421px]:text-[13px]">Pilih dosen pembimbing dan penguji untuk setiap pengajuan mahasiswa.</p>
            </div>

            <span class="inline-flex h-11 w-auto shrink-0 items-center justify-center rounded-lg bg-sand px-3 text-[16px] font-medium leading-[1.5] whitespace-nowrap text-ink max-[1101px]:h-[38px] max-[1101px]:px-3.5 max-[1101px]:text-[14px]">{{ $pengajuans->total() }} Pengajuan</span>
        </section>

        <section class="mt-8 max-[1101px]:mt-6" aria-labelledby="admp-list-title">
            <div class="flex h-[55px] items-start justify-between gap-6 max-[1101px]:h-auto max-[1101px]:flex-col max-[1101px]:gap-4">
                <div class="min-w-0">
                    <h2 class="m-0 text-[20px] font-medium leading-[1.5] text-ink max-[421px]:text-[17px]" id="admp-list-title">Daftar Pengajuan ({{ $pengajuans->total() }})</h2>
                    <p class="mt-1 text-[14px] font-normal leading-[1.5] text-muted max-[421px]:text-[13px]">Penugasan disimpan berdasarkan peran dosen.</p>
                </div>

                <div class="flex shrink-0 gap-4 max-[1101px]:w-full max-[1101px]:gap-3 max-[761px]:flex-wrap">
                    <form id="plotting-search" method="GET" action="{{ route('admin.plotting') }}" class="flex h-11 w-[320px] items-center gap-2.5 rounded-lg border border-[#b8b8b8] px-3.5 max-[1101px]:w-auto max-[1101px]:flex-1">
                        <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="11" cy="11" r="6.4" stroke="#747373" stroke-width="2" />
                            <path d="m16 16 4 4" stroke="#747373" stroke-width="2" stroke-linecap="round" />
                        </svg>
                        <input class="w-full border-none bg-transparent p-0 text-[14px] text-ink outline-none placeholder:text-muted max-[421px]:text-[13px]"
                               type="search" name="q" value="{{ request('q') }}" placeholder="Cari mahasiswa atau judul" aria-label="Cari mahasiswa atau judul">
                        <button class="shrink-0 text-sm font-medium" type="submit">Cari</button>
                    </form>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter jenis pengajuan">
                    <button type="button" data-plotting-jenis="all"
                            class="cursor-pointer rounded-lg bg-brand px-3.5 py-1.5 text-xs font-semibold text-white transition">
                        Semua
                    </button>
                    <button type="button" data-plotting-jenis="bimbingan"
                            class="cursor-pointer rounded-lg border border-line bg-white px-3.5 py-1.5 text-xs font-medium text-ink transition hover:border-brand">
                        Pembimbing / Bimbingan
                    </button>
                    <button type="button" data-plotting-jenis="seminar proposal"
                            class="cursor-pointer rounded-lg border border-line bg-white px-3.5 py-1.5 text-xs font-medium text-ink transition hover:border-brand">
                        Seminar Proposal
                    </button>
                    <button type="button" data-plotting-jenis="sidang skripsi"
                            class="cursor-pointer rounded-lg border border-line bg-white px-3.5 py-1.5 text-xs font-medium text-ink transition hover:border-brand">
                        Sidang Skripsi
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="flex items-center gap-2 text-xs font-medium text-ink">
                        <span>Status:</span>
                        <select id="plotting-status" class="rounded-lg border border-[#b8b8b8] bg-white px-3 py-1.5 text-xs font-medium text-ink">
                            <option value="all">Semua Status</option>
                            <option value="unassigned">Belum di-plotting</option>
                            <option value="approved">Disetujui</option>
                            <option value="pending">Pending</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                    </label>

                    <label class="flex items-center gap-2 text-xs font-medium text-ink">
                        <span>Urutkan:</span>
                        <select id="plotting-sort" class="rounded-lg border border-[#b8b8b8] bg-white px-3 py-1.5 text-xs font-medium text-ink">
                            <option value="default">Terbaru (Default)</option>
                            <option value="unassigned-first">Belum di-plotting Dulu</option>
                            <option value="approved-first">Disetujui Dulu</option>
                            <option value="nama-asc">Nama Mahasiswa A–Z</option>
                        </select>
                    </label>
                </div>
            </div>

            <x-pagination :paginator="$pengajuans" label="pengajuan" />

            @if ($dosens->count() < 2)
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
                    <p class="m-0">
                        Saat ini baru terdaftar {{ $dosens->count() }} dosen. Karena satu dosen tidak dapat mengisi lebih dari satu peran pada pengajuan yang sama, tambahkan dosen lain di menu Daftar Dosen agar semua peran penguji dapat diisi.
                    </p>
                    <a href="{{ route('admin.daftar-dosen') }}"
                       class="inline-flex shrink-0 items-center rounded-lg border border-amber-400 bg-white px-3.5 py-1.5 text-xs font-semibold text-ink hover:border-brand">
                        Buka Daftar Dosen
                    </a>
                </div>
            @endif

            <div class="mt-5 overflow-hidden rounded-lg shadow-[inset_0_0_0_1px_#b8b8b8] max-[761px]:overflow-visible max-[761px]:shadow-none">
                @if (session('error'))
                    <div class="m-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm font-medium text-rose-800" role="alert">
                        {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any()) <div class="m-4 rounded bg-red-50 p-3 text-red-800" role="alert"><p class="font-semibold">Penugasan belum disimpan.</p><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
                <div class="grid h-[46px] grid-cols-[minmax(180px,1.1fr)_repeat(4,minmax(0,1fr))] items-center gap-4 bg-line px-6 max-[1101px]:hidden">
                    <span class="text-sm font-semibold text-muted">MAHASISWA / PENGAJUAN</span>
                    @foreach ($roles as $label)<span class="text-sm font-semibold text-muted">{{ strtoupper($label) }}</span>@endforeach
                </div>

                <div id="plotting-list" class="scroll-fade overflow-x-hidden overflow-y-auto overscroll-contain [contain:paint] sm:pb-12 sm:max-h-[calc(100vh_-_360px)]">
                @forelse ($pengajuans as $pengajuan)
                    @php
                        $assigned = $pengajuan->assignedRoles(false)->keyBy('role');
                        $assignedCount = $pengajuan->assignedRoles()->count();
                        $isLocked = $pengajuan->beritaAcara?->status === 'terbit';
                    @endphp
                    <form method="POST" action="{{ route('admin.plotting.update', $pengajuan) }}"
                          data-plotting-row
                          data-locked="{{ $isLocked ? 'true' : 'false' }}"
                          data-status="{{ $pengajuan->status_pengajuan }}"
                          data-jenis="{{ strtolower($pengajuan->jenis_pengajuan ?? '') }}"
                          data-assigned="{{ $assignedCount }}"
                          data-order="{{ $loop->index }}"
                          data-name="{{ strtolower($pengajuan->mahasiswa?->nama_mahasiswa ?? '') }}"
                          class="grid grid-cols-[minmax(180px,1.1fr)_repeat(4,minmax(0,1fr))] items-center gap-4 border-b border-line bg-white px-6 py-5 max-[1101px]:grid-cols-1 max-[1101px]:gap-3 max-[1101px]:px-4">
                        @csrf @method('PUT')
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}</p>
                            <p class="text-xs text-muted">NIM: {{ $pengajuan->mahasiswa?->nim ?? '—' }}</p>
                            <p class="mt-2 text-sm text-ink">{{ $pengajuan->judul_penelitian }}</p>
                            <p class="mt-1 text-xs text-muted">{{ ucfirst($pengajuan->jenis_pengajuan) }} · {{ $pengajuan->status_pengajuan }}</p>
                            @if ($isLocked)
                                <span class="mt-2 inline-flex items-center rounded-md bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900 shadow-[inset_0_0_0_1px_#f59e0b]">
                                    Berita Acara Terbit · Terkunci
                                </span>
                            @endif
                        </div>
                        @foreach ($roles as $role => $label)
                            @php $existing = $assigned->get($role); @endphp
                            <label class="block text-sm font-medium text-ink">{{ $label }}
                                <select name="assignments[{{ $role }}]"
                                        data-role-label="{{ $label }}"
                                        @disabled($isLocked)
                                        class="mt-1 w-full rounded-lg border border-[#b8b8b8] bg-white p-2.5 text-sm disabled:cursor-not-allowed disabled:bg-surface disabled:text-slate"
                                        aria-label="{{ $label }} untuk {{ $pengajuan->mahasiswa?->nama_mahasiswa }}">
                                    <option value="">Belum ditetapkan</option>
                                    @foreach ($dosens as $dosen)
                                        <option value="{{ $dosen->id }}"
                                                data-dosen-name="{{ $dosen->nama_dosen }}"
                                                @selected((string) old("assignments.$role", $existing?->id_dosen) === (string) $dosen->id)>{{ $dosen->nama_dosen }} · Kuota {{ $dosen->pengajuan_pembimbing_aktif_count }}/{{ $dosen->kuota_bimbingan }}</option>
                                    @endforeach
                                </select>
                                @if ($existing)<span class="mt-1 block text-xs text-muted">Status: {{ $existing->status_plotting }}</span>@endif
                                @error("assignments.$role")<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                            </label>
                        @endforeach
                        <div class="col-span-full space-y-3">
                            @if ($isLocked)
                                <p class="m-0 rounded-lg border border-amber-200 bg-amber-50/70 px-3.5 py-2 text-xs text-amber-950">
                                    Penugasan terkunci karena berita acara sudah terbit dan tidak dapat diubah.
                                </p>
                            @endif
                            <p data-plotting-error hidden role="alert" class="m-0 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-medium text-rose-800"></p>
                            <div class="flex justify-end">
                                <button class="rounded-lg bg-brand px-5 py-2.5 font-semibold text-ink btn-primary cursor-pointer disabled:cursor-not-allowed disabled:bg-line disabled:text-slate disabled:shadow-none disabled:hover:translate-y-0"
                                        type="submit"
                                        data-plotting-submit
                                        @disabled($isLocked)>{{ $isLocked ? 'Penugasan Terkunci' : 'Simpan Penugasan' }}</button>
                            </div>
                        </div>
                    </form>
                @empty
                    <p class="p-8 text-center text-muted">Belum ada pengajuan aktif untuk ditugaskan.</p>
                @endforelse
                <p id="plotting-filter-empty" hidden class="p-8 text-center text-sm text-muted">Tidak ada pengajuan yang cocok dengan filter pada halaman ini.</p>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-between gap-4 rounded-lg bg-line px-6 py-4 max-[1101px]:p-[16px_20px]">
                <p class="m-0 text-sm font-normal leading-[1.5] text-ink/80">
                    Klik <strong class="font-semibold text-ink">Simpan Penugasan</strong> pada masing-masing baris mahasiswa untuk menyimpan perubahan peran dosen.
                </p>
            </div>
        </section>
    </x-admin-shell>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const list = document.getElementById('plotting-list');
                const statusSelect = document.getElementById('plotting-status');
                const sortSelect = document.getElementById('plotting-sort');
                const jenisButtons = document.querySelectorAll('[data-plotting-jenis]');
                const emptyNotice = document.getElementById('plotting-filter-empty');

                if (!list) {
                    return;
                }

                let activeJenis = 'all';

                const matchesJenis = (rowJenis, selectedJenis) => {
                    if (selectedJenis === 'all') {
                        return true;
                    }
                    if (selectedJenis === 'bimbingan') {
                        return rowJenis === 'pembimbing' || rowJenis === 'bimbingan';
                    }
                    if (selectedJenis === 'sidang skripsi') {
                        return rowJenis === 'sidang skripsi' || rowJenis === 'skripsi';
                    }
                    return rowJenis === selectedJenis;
                };

                const applyFilterAndSort = () => {
                    const rows = [...list.querySelectorAll('[data-plotting-row]')];
                    const mode = sortSelect?.value || 'default';
                    const selectedStatus = statusSelect?.value || 'all';

                    rows.sort((a, b) => {
                        if (mode === 'unassigned-first') {
                            const aZero = Number(a.dataset.assigned) === 0 ? 0 : 1;
                            const bZero = Number(b.dataset.assigned) === 0 ? 0 : 1;
                            if (aZero !== bZero) {
                                return aZero - bZero;
                            }
                        } else if (mode === 'approved-first') {
                            const rank = (status) => (status === 'approved' ? 0 : (status === 'pending' ? 1 : 2));
                            const diff = rank(a.dataset.status) - rank(b.dataset.status);
                            if (diff !== 0) {
                                return diff;
                            }
                        } else if (mode === 'nama-asc') {
                            return (a.dataset.name || '').localeCompare(b.dataset.name || '');
                        }
                        return Number(a.dataset.order) - Number(b.dataset.order);
                    });

                    let visibleCount = 0;
                    rows.forEach((row) => {
                        const statusMatches = selectedStatus === 'all'
                            || (selectedStatus === 'unassigned' && Number(row.dataset.assigned) === 0)
                            || row.dataset.status === selectedStatus;
                        const jenisMatches = matchesJenis(row.dataset.jenis || '', activeJenis);
                        const matches = statusMatches && jenisMatches;
                        row.classList.toggle('hidden', !matches);
                        if (matches) {
                            visibleCount += 1;
                        }
                        list.insertBefore(row, emptyNotice);
                    });

                    if (emptyNotice) {
                        emptyNotice.hidden = rows.length === 0 || visibleCount > 0;
                    }
                };

                jenisButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        activeJenis = button.dataset.plottingJenis || 'all';
                        jenisButtons.forEach((btn) => {
                            const isActive = btn === button;
                            btn.className = isActive
                                ? 'cursor-pointer rounded-lg bg-brand px-3.5 py-1.5 text-xs font-semibold text-white transition'
                                : 'cursor-pointer rounded-lg border border-line bg-white px-3.5 py-1.5 text-xs font-medium text-ink transition hover:border-brand';
                        });
                        applyFilterAndSort();
                    });
                });

                statusSelect?.addEventListener('change', applyFilterAndSort);
                sortSelect?.addEventListener('change', applyFilterAndSort);

                const validatePlottingRow = (row, requireAny = false) => {
                    if (row.dataset.locked === 'true') {
                        return false;
                    }

                    const selects = [...row.querySelectorAll('select[name^="assignments"]')];
                    const errorBox = row.querySelector('[data-plotting-error]');
                    const seen = new Map();
                    const conflictingSelects = [];
                    let conflictMessage = '';
                    let filledCount = 0;

                    selects.forEach((select) => {
                        select.classList.remove('border-red-600', 'bg-red-50/40');
                        const val = select.value.trim();
                        if (!val) {
                            return;
                        }
                        filledCount += 1;
                        if (seen.has(val)) {
                            const firstSelect = seen.get(val);
                            conflictingSelects.push(firstSelect, select);
                            if (!conflictMessage) {
                                const dosenName = select.selectedOptions?.[0]?.dataset?.dosenName || 'Dosen terpilih';
                                const roleA = firstSelect.dataset.roleLabel || 'peran pertama';
                                const roleB = select.dataset.roleLabel || 'peran kedua';
                                conflictMessage = `Satu dosen tidak dapat mengisi lebih dari satu peran pada pengajuan yang sama (${dosenName} dipilih di ${roleA} dan ${roleB}).`;
                            }
                        } else {
                            seen.set(val, select);
                        }
                    });

                    conflictingSelects.forEach((select) => {
                        select.classList.add('border-red-600', 'bg-red-50/40');
                    });

                    if (conflictMessage) {
                        if (errorBox) {
                            errorBox.textContent = conflictMessage;
                            errorBox.hidden = false;
                        }
                        return false;
                    }

                    if (requireAny && Number(row.dataset.assigned) === 0 && filledCount === 0) {
                        if (errorBox) {
                            errorBox.textContent = 'Pilih minimal satu dosen sebelum menyimpan penugasan.';
                            errorBox.hidden = false;
                        }
                        return false;
                    }

                    if (errorBox) {
                        errorBox.textContent = '';
                        errorBox.hidden = true;
                    }
                    return true;
                };

                list.querySelectorAll('[data-plotting-row]').forEach((row) => {
                    const submitBtn = row.querySelector('[data-plotting-submit]');
                    const defaultLabel = submitBtn?.textContent || 'Simpan Penugasan';

                    row.querySelectorAll('select[name^="assignments"]').forEach((select) => {
                        select.addEventListener('change', () => validatePlottingRow(row, false));
                    });

                    row.addEventListener('submit', (event) => {
                        if (row.dataset.locked === 'true') {
                            event.preventDefault();
                            return;
                        }
                        if (!validatePlottingRow(row, true)) {
                            event.preventDefault();
                            row.querySelector('[data-plotting-error]')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            return;
                        }
                        if (submitBtn) {
                            submitBtn.disabled = true;
                            submitBtn.textContent = 'Menyimpan…';
                        }
                    });

                    window.addEventListener('pageshow', () => {
                        if (submitBtn && row.dataset.locked !== 'true') {
                            submitBtn.disabled = false;
                            submitBtn.textContent = defaultLabel;
                        }
                    });
                });
            });
        </script>
    @endpush
@endsection
