@extends('layouts.app')

@section('title', 'Rubrik Penilaian — LARAS')

@section('content')
    @php
        $defaultRubrik = [
            ['name' => 'Kualitas Konsep & Metodologi', 'text' => 'Kekuatan ide, relevansi teori, dan konsistensi metodologi penelitian.', 'desc' => 'Dinilai dari kejelasan tujuan, keterkaitan teori, dan konsistensi metode.', 'weight' => 30],
            ['name' => 'Kemampuan Analisis & Interpretasi', 'text' => 'Kemampuan menganalisis data, menarik kesimpulan, dan menghubungkan hasil dengan tujuan penelitian.', 'desc' => 'Dinilai dari kedalaman analisis, ketepatan interpretasi, dan konsistensi kesimpulan.', 'weight' => 25],
            ['name' => 'Sistematika & Penulisan', 'text' => 'Keteraturan struktur, kejelasan kalimat, dan penerapan pedoman penulisan yang konsisten.', 'desc' => 'Dinilai dari keteraturan bab, kejelasan kalimat, dan konsistensi format penulisan.', 'weight' => 20],
            ['name' => 'Presentasi & Jawaban Pertanyaan', 'text' => 'Kemampuan menyampaikan hasil, menjawab pertanyaan, dan menunjukkan penguasaan materi.', 'desc' => 'Dinilai dari kejelasan presentasi, ketepatan jawaban, dan kesiapan menghadapi pertanyaan.', 'weight' => 25],
        ];

        $hasServerRubrik = isset($rubrik) && is_iterable($rubrik);
        $sourceRubrik = $hasServerRubrik ? $rubrik : $defaultRubrik;
        $initialRubrik = collect($sourceRubrik)->map(function ($row, $index) {
            $rawWeight = data_get($row, 'weight', data_get($row, 'bobot_penilaian', 0));
            $numericWeight = (int) preg_replace('/[^0-9]/', '', (string) $rawWeight);

            return [
                'id' => data_get($row, 'id', 'default-' . ($index + 1)),
                'name' => (string) data_get($row, 'name', data_get($row, 'kriteria_penilaian', '')),
                'text' => (string) data_get($row, 'text', data_get($row, 'ringkasan', '')),
                'desc' => (string) data_get($row, 'desc', data_get($row, 'deskripsi', '')),
                'weight' => $numericWeight,
            ];
        })->values()->all();

        $initialTotalWeight = collect($initialRubrik)->sum('weight');
        $saveAction = \Illuminate\Support\Facades\Route::has('admin.rubrik.update')
            ? route('admin.rubrik.update')
            : null;
    @endphp

    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 rounded-[15px] bg-line px-7 py-5 max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="Rubrik penilaian">
            <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">Rubrik Penilaian Sidang Skripsi</h1>
            <p class="mt-2 text-[16px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px] max-[421px]:text-[13px]">Tambahkan kriteria penilaian sesuai kebutuhan. Total bobot dihitung otomatis agar penilaian tetap konsisten.</p>
        </section>

        <section class="mt-8 rounded-[12px] bg-white p-6 shadow-[inset_0_0_0_1px_#e5e7eb] max-[1101px]:p-5 max-[761px]:p-4" aria-labelledby="rub-title">
            <div class="flex min-h-[55px] items-start justify-between gap-6 max-[1101px]:flex-col max-[1101px]:gap-3.5">
                <div class="min-w-0">
                    <h2 class="m-0 text-[20px] font-semibold leading-[1.5] text-[#1a1a1a] max-[1101px]:text-[18px]" id="rub-title">Kriteria Penilaian</h2>
                    <p class="mt-1 text-[14px] font-normal leading-[1.5] text-slate">Kriteria yang dipakai dosen penguji saat menilai sidang.</p>
                </div>

                <div class="mt-1 flex shrink-0 flex-wrap gap-3 max-[1101px]:mt-0">
                    <span id="rubrik-count-badge"
                          class="inline-flex h-[34px] items-center rounded-lg bg-[#fff7ed] px-3 text-[13px] font-semibold leading-[1.5] whitespace-nowrap text-brand shadow-[inset_0_0_0_1px_#ed7a1c]">
                        {{ count($initialRubrik) }} Kriteria aktif
                    </span>
                    <span id="rubrik-weight-badge"
                          @class([
                              'inline-flex h-[34px] items-center rounded-lg px-3 text-[13px] font-semibold leading-[1.5] whitespace-nowrap',
                              'bg-[#daffe0] text-[#067400]' => $initialTotalWeight === 100,
                              'bg-amber-50 text-amber-800 shadow-[inset_0_0_0_1px_#f59e0b]' => $initialTotalWeight !== 100,
                          ])>
                        Total bobot: {{ $initialTotalWeight }}%
                    </span>
                </div>
            </div>

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="m-0 font-semibold">Rubrik belum dapat disimpan:</p>
                    <ul class="mt-1 mb-0 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div id="rubrik-feedback" hidden tabindex="-1" class="mt-5 rounded-xl px-4 py-3 text-sm" aria-live="polite"></div>

            <div class="mt-6 overflow-x-auto">
                <div class="grid min-h-[38px] grid-cols-[minmax(0,1fr)_240px_110px_144px] items-center gap-4 rounded-lg bg-line px-6 py-2 text-[14px] font-semibold leading-[1.5] text-ink max-[1101px]:w-max max-[1101px]:min-w-full max-[1101px]:grid-cols-[280px_240px_110px_144px] max-[1101px]:px-4 max-[761px]:hidden">
                    <span>Kriteria Penilaian</span>
                    <span>Deskripsi Penilaian</span>
                    <span>Bobot</span>
                    <span>Aksi</span>
                </div>

                <div id="rubrik-list" class="space-y-4 pt-4">
                    @foreach ($initialRubrik as $row)
                        <div class="grid min-h-[60px] grid-cols-[minmax(0,1fr)_240px_110px_144px] items-center gap-4 rounded-lg bg-white px-6 py-3 shadow-[inset_0_0_0_1px_#e5e7eb] max-[1101px]:w-max max-[1101px]:min-w-full max-[1101px]:grid-cols-[280px_240px_110px_144px] max-[1101px]:px-4 max-[761px]:w-full max-[761px]:grid-cols-[minmax(0,1fr)_auto] max-[761px]:gap-y-2.5 max-[761px]:p-[14px]">
                            <div class="min-w-0">
                                <p class="m-0 text-base font-medium leading-[1.5] text-[#1a1a1a]">{{ $row['name'] }}</p>
                                @if ($row['text'] !== '')
                                    <p class="mt-1 text-[13px] font-normal leading-[1.5] text-slate">{{ $row['text'] }}</p>
                                @endif
                            </div>

                            <p class="m-0 text-[13px] font-normal leading-[1.5] text-[#1a1a1a] max-[761px]:col-span-full">{{ $row['desc'] !== '' ? $row['desc'] : 'Belum ada deskripsi penilaian.' }}</p>

                            <div class="flex max-[761px]:col-start-1">
                                <span class="inline-flex h-[37px] items-center justify-center rounded-lg bg-line px-3 text-[14px] font-medium leading-[1.5] text-[#1a1a1a] tabular-nums">{{ $row['weight'] }}%</span>
                            </div>

                            <div class="flex items-center gap-2 max-[761px]:col-start-2">
                                <button class="inline-flex min-h-9 cursor-pointer items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-3 text-[13px] font-medium leading-[1.5] text-ink hover:border-brand max-[761px]:min-h-[44px]"
                                        type="button">Edit</button>
                                <button class="inline-flex min-h-9 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-[13px] font-medium leading-[1.5] text-rose-700 hover:bg-rose-100 max-[761px]:min-h-[44px]"
                                        type="button">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="rubrik-add-row"
                     class="mt-6 rounded-lg bg-brand-soft p-5 shadow-[inset_0_0_0_1px_#ed7a1c] max-[761px]:p-4">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="m-0 text-base font-semibold leading-[1.5] text-[#1a1a1a]">Tambah Kriteria Baru</p>
                            <p class="mt-0.5 text-[13px] font-normal leading-[1.5] text-slate">Isi nama kriteria, keterangan singkat, deskripsi penilaian, dan bobot persentase lalu klik Tambahkan.</p>
                        </div>
                        <span id="rubrik-remaining-hint" class="rounded-lg bg-white px-3 py-1 text-xs font-medium text-ink shadow-[inset_0_0_0_1px_#e5e7eb]">
                            Sisa target bobot: {{ max(0, 100 - $initialTotalWeight) }}%
                        </span>
                    </div>

                    <div class="grid grid-cols-[minmax(0,1fr)_240px_110px_144px] items-start gap-4 max-[1101px]:grid-cols-1 max-[1101px]:gap-3">
                        <div class="min-w-0 space-y-2">
                            <div>
                                <label for="new-kriteria-name" class="mb-1 block text-xs font-semibold text-ink">
                                    Nama Kriteria <span class="text-rose-600">*</span>
                                </label>
                                <input id="new-kriteria-name"
                                       type="text"
                                       maxlength="120"
                                       placeholder="Contoh: Inovasi & Kebaruan Sistem"
                                       class="w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-sm text-ink placeholder:text-slate focus:border-brand focus:outline-none">
                            </div>
                            <div>
                                <label for="new-kriteria-text" class="mb-1 block text-xs font-medium text-slate">
                                    Ringkasan Singkat (opsional)
                                </label>
                                <input id="new-kriteria-text"
                                       type="text"
                                       maxlength="240"
                                       placeholder="Penjelasan singkat fokus penilaian"
                                       class="w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[13px] text-ink placeholder:text-slate focus:border-brand focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="new-kriteria-desc" class="mb-1 block text-xs font-semibold text-ink">
                                Deskripsi Penilaian
                            </label>
                            <textarea id="new-kriteria-desc"
                                      rows="3"
                                      maxlength="400"
                                      placeholder="Indikator yang dinilai dosen penguji saat sidang"
                                      class="w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[13px] leading-[1.45] text-ink placeholder:text-slate focus:border-brand focus:outline-none"></textarea>
                        </div>

                        <div>
                            <label for="new-kriteria-weight" class="mb-1 block text-xs font-semibold text-ink">
                                Bobot (%) <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <input id="new-kriteria-weight"
                                       type="number"
                                       min="1"
                                       max="100"
                                       step="1"
                                       inputmode="numeric"
                                       placeholder="{{ max(5, min(100, 100 - $initialTotalWeight)) }}"
                                       class="w-full rounded-lg border border-[#b8b8b8] bg-white py-2 pr-8 pl-3 text-sm font-medium text-ink tabular-nums focus:border-brand focus:outline-none">
                                <span class="pointer-events-none absolute right-3 text-sm font-medium text-slate">%</span>
                            </div>
                        </div>

                        <div class="flex flex-col justify-end self-end">
                            <button id="rubrik-add-btn"
                                    class="inline-flex min-h-[42px] w-full cursor-pointer items-center justify-center rounded-lg border-0 btn-primary bg-brand px-4 text-[13px] font-semibold leading-[1.5] text-ink max-[761px]:min-h-[44px]"
                                    type="button">Tambahkan</button>
                        </div>
                    </div>

                    <p id="rubrik-add-error" hidden role="alert" class="mt-3 mb-0 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800"></p>
                </div>
            </div>

            <div class="mt-6 flex min-h-[78px] items-center justify-between gap-6 rounded-lg bg-line px-6 py-4 max-[1101px]:flex-col max-[1101px]:items-start max-[1101px]:gap-3.5 max-[1101px]:p-[18px_20px]">
                <div>
                    <p id="rubrik-footer-total" class="m-0 text-base font-semibold leading-[1.5] text-ink">Total bobot: {{ $initialTotalWeight }}%</p>
                    <p id="rubrik-footer-hint" class="mt-0.5 text-[13px] font-normal leading-[1.5] text-slate">Total bobot tepat 100%. Perubahan akan diterapkan setelah Anda menyimpan rubrik.</p>
                </div>

                <div class="flex shrink-0 flex-wrap gap-3 max-[1101px]:w-full max-[1101px]:justify-end">
                    <button id="rubrik-reset-btn"
                            hidden
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-4 text-sm font-medium leading-[1.5] text-ink hover:border-brand max-[761px]:min-h-[44px]"
                            type="button">Reset Bawaan</button>
                    <button id="rubrik-cancel-btn"
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-5 text-base font-medium leading-[1.5] text-ink hover:bg-surface max-[761px]:min-h-[44px] max-[761px]:flex-1 max-[761px]:px-3 max-[761px]:text-[14px]"
                            type="button">Batal</button>
                    <button id="rubrik-save-btn"
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg border-0 btn-primary bg-brand px-5 text-base font-semibold leading-[1.5] text-ink max-[761px]:min-h-[44px] max-[761px]:flex-1 max-[761px]:px-3 max-[761px]:text-[14px]"
                            type="button">Simpan Rubrik</button>
                </div>
            </div>

            @if ($saveAction)
                <form id="rubrik-save-form" method="POST" action="{{ $saveAction }}" class="hidden">
                    @csrf
                    @method('PUT')
                    <div id="rubrik-save-inputs"></div>
                </form>
            @endif
        </section>
    </x-admin-shell>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const STORAGE_KEY = 'laras:admin:rubrik:v1';
                const hasServerRubrik = @json($hasServerRubrik);
                const saveAction = @json($saveAction);
                const defaultItems = @json($initialRubrik);

                const listEl = document.getElementById('rubrik-list');
                const feedbackEl = document.getElementById('rubrik-feedback');
                const countBadgeEl = document.getElementById('rubrik-count-badge');
                const weightBadgeEl = document.getElementById('rubrik-weight-badge');
                const remainingHintEl = document.getElementById('rubrik-remaining-hint');
                const footerTotalEl = document.getElementById('rubrik-footer-total');
                const footerHintEl = document.getElementById('rubrik-footer-hint');

                const nameInput = document.getElementById('new-kriteria-name');
                const textInput = document.getElementById('new-kriteria-text');
                const descInput = document.getElementById('new-kriteria-desc');
                const weightInput = document.getElementById('new-kriteria-weight');
                const addBtn = document.getElementById('rubrik-add-btn');
                const addErrorEl = document.getElementById('rubrik-add-error');

                const resetBtn = document.getElementById('rubrik-reset-btn');
                const cancelBtn = document.getElementById('rubrik-cancel-btn');
                const saveBtn = document.getElementById('rubrik-save-btn');
                const saveForm = document.getElementById('rubrik-save-form');
                const saveInputs = document.getElementById('rubrik-save-inputs');

                if (!listEl || !addBtn) {
                    return;
                }

                const cloneItems = (rows) => rows.map((row, idx) => ({
                    id: row.id || `item-${Date.now()}-${idx}`,
                    name: String(row.name || '').trim(),
                    text: String(row.text || '').trim(),
                    desc: String(row.desc || '').trim(),
                    weight: Number.parseInt(row.weight, 10) || 0,
                }));

                const readStoredItems = () => {
                    if (hasServerRubrik) {
                        return null;
                    }
                    try {
                        const raw = window.localStorage.getItem(STORAGE_KEY);
                        if (!raw) {
                            return null;
                        }
                        const parsed = JSON.parse(raw);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            return cloneItems(parsed);
                        }
                    } catch (error) {
                        return null;
                    }
                    return null;
                };

                let savedItems = readStoredItems() ?? cloneItems(defaultItems);
                let items = cloneItems(savedItems);
                let editingIndex = null;

                const sumWeight = (rows = items) => rows.reduce((total, row) => total + (Number(row.weight) || 0), 0);

                const showFeedback = (tone, message) => {
                    if (!feedbackEl) {
                        return;
                    }
                    if (!message) {
                        feedbackEl.hidden = true;
                        feedbackEl.textContent = '';
                        return;
                    }

                    const styles = {
                        success: 'mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900',
                        warning: 'mt-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900',
                        error: 'mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800',
                        info: 'mt-5 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-medium text-ink',
                    };

                    feedbackEl.className = styles[tone] || styles.info;
                    feedbackEl.setAttribute('role', tone === 'error' ? 'alert' : 'status');
                    feedbackEl.textContent = message;
                    feedbackEl.hidden = false;
                };

                const showAddError = (message) => {
                    if (!addErrorEl) {
                        return;
                    }
                    if (!message) {
                        addErrorEl.hidden = true;
                        addErrorEl.textContent = '';
                        return;
                    }
                    addErrorEl.textContent = message;
                    addErrorEl.hidden = false;
                };

                const hasUnsavedChanges = () => JSON.stringify(items) !== JSON.stringify(savedItems);

                const isDifferentFromDefault = () => JSON.stringify(
                    items.map(({ name, text, desc, weight }) => ({ name, text, desc, weight }))
                ) !== JSON.stringify(
                    cloneItems(defaultItems).map(({ name, text, desc, weight }) => ({ name, text, desc, weight }))
                );

                const updateSummary = () => {
                    const total = sumWeight();
                    const diff = total - 100;
                    const remaining = Math.max(0, 100 - total);

                    if (countBadgeEl) {
                        countBadgeEl.textContent = `${items.length} Kriteria aktif`;
                    }

                    if (weightBadgeEl) {
                        weightBadgeEl.textContent = `Total bobot: ${total}%`;
                        weightBadgeEl.className = total === 100
                            ? 'inline-flex h-[34px] items-center rounded-lg bg-[#daffe0] px-3 text-[13px] font-semibold leading-[1.5] whitespace-nowrap text-[#067400]'
                            : 'inline-flex h-[34px] items-center rounded-lg bg-amber-50 px-3 text-[13px] font-semibold leading-[1.5] whitespace-nowrap text-amber-800 shadow-[inset_0_0_0_1px_#f59e0b]';
                    }

                    if (remainingHintEl) {
                        remainingHintEl.textContent = total === 100
                            ? 'Total bobot sudah 100% (sesuaikan bobot lain jika menambah kriteria)'
                            : (diff > 0
                                ? `Kelebihan ${diff}% dari target 100%`
                                : `Sisa target bobot: ${remaining}%`);
                    }

                    if (weightInput) {
                        weightInput.placeholder = remaining > 0 ? String(remaining) : '10';
                    }

                    if (footerTotalEl) {
                        footerTotalEl.textContent = `Total bobot: ${total}%`;
                        footerTotalEl.className = total === 100
                            ? 'm-0 text-base font-semibold leading-[1.5] text-ink'
                            : 'm-0 text-base font-semibold leading-[1.5] text-amber-900';
                    }

                    if (footerHintEl) {
                        if (items.length === 0) {
                            footerHintEl.textContent = 'Tambahkan minimal satu kriteria penilaian dengan total bobot 100%.';
                        } else if (diff > 0) {
                            footerHintEl.textContent = `Total bobot melebihi 100% (kelebihan ${diff}%). Kurangi bobot salah satu kriteria sebelum menyimpan.`;
                        } else if (diff < 0) {
                            footerHintEl.textContent = `Total bobot masih kurang ${Math.abs(diff)}% dari 100%. Tambah atau sesuaikan bobot kriteria sebelum menyimpan.`;
                        } else if (hasUnsavedChanges()) {
                            footerHintEl.textContent = 'Total bobot tepat 100%. Klik Simpan Rubrik untuk menerapkan perubahan.';
                        } else {
                            footerHintEl.textContent = 'Total bobot tepat 100%. Perubahan akan diterapkan setelah Anda menyimpan rubrik.';
                        }
                    }

                    if (resetBtn) {
                        resetBtn.hidden = hasServerRubrik || !isDifferentFromDefault();
                    }
                };

                const createButton = (label, className, onClick) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = className;
                    btn.textContent = label;
                    btn.addEventListener('click', onClick);
                    return btn;
                };

                const renderViewRow = (row, index) => {
                    const card = document.createElement('div');
                    card.className = 'grid min-h-[60px] grid-cols-[minmax(0,1fr)_240px_110px_144px] items-center gap-4 rounded-lg bg-white px-6 py-3 shadow-[inset_0_0_0_1px_#e5e7eb] max-[1101px]:w-max max-[1101px]:min-w-full max-[1101px]:grid-cols-[280px_240px_110px_144px] max-[1101px]:px-4 max-[761px]:w-full max-[761px]:grid-cols-[minmax(0,1fr)_auto] max-[761px]:gap-y-2.5 max-[761px]:p-[14px]';
                    card.dataset.rubrikRow = String(index);

                    const mainCol = document.createElement('div');
                    mainCol.className = 'min-w-0';
                    const nameP = document.createElement('p');
                    nameP.className = 'm-0 text-base font-medium leading-[1.5] text-[#1a1a1a]';
                    nameP.textContent = row.name;
                    mainCol.appendChild(nameP);

                    if (row.text) {
                        const textP = document.createElement('p');
                        textP.className = 'mt-1 text-[13px] font-normal leading-[1.5] text-slate';
                        textP.textContent = row.text;
                        mainCol.appendChild(textP);
                    }

                    const descP = document.createElement('p');
                    descP.className = 'm-0 text-[13px] font-normal leading-[1.5] text-[#1a1a1a] max-[761px]:col-span-full';
                    descP.textContent = row.desc || 'Belum ada deskripsi penilaian.';

                    const weightWrap = document.createElement('div');
                    weightWrap.className = 'flex max-[761px]:col-start-1';
                    const weightBadge = document.createElement('span');
                    weightBadge.className = 'inline-flex h-[37px] items-center justify-center rounded-lg bg-line px-3 text-[14px] font-medium leading-[1.5] text-[#1a1a1a] tabular-nums';
                    weightBadge.textContent = `${row.weight}%`;
                    weightWrap.appendChild(weightBadge);

                    const actionsWrap = document.createElement('div');
                    actionsWrap.className = 'flex items-center gap-2 max-[761px]:col-start-2';

                    const editBtn = createButton(
                        'Edit',
                        'inline-flex min-h-9 cursor-pointer items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-3 text-[13px] font-medium leading-[1.5] text-ink hover:border-brand max-[761px]:min-h-[44px]',
                        () => {
                            editingIndex = index;
                            render();
                        }
                    );
                    editBtn.setAttribute('aria-label', `Edit kriteria ${row.name}`);

                    const deleteBtn = createButton(
                        'Hapus',
                        'inline-flex min-h-9 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-[13px] font-medium leading-[1.5] text-rose-700 hover:bg-rose-100 max-[761px]:min-h-[44px]',
                        () => {
                            const removed = items[index];
                            items.splice(index, 1);
                            if (editingIndex === index) {
                                editingIndex = null;
                            } else if (editingIndex !== null && editingIndex > index) {
                                editingIndex -= 1;
                            }
                            render();
                            const total = sumWeight();
                            showFeedback(
                                total === 100 ? 'info' : 'warning',
                                total === 100
                                    ? `Kriteria "${removed.name}" dihapus. Klik Simpan Rubrik untuk menerapkan perubahan.`
                                    : `Kriteria "${removed.name}" dihapus. Total bobot sekarang ${total}%. Sesuaikan hingga 100% sebelum menyimpan.`
                            );
                        }
                    );
                    deleteBtn.setAttribute('aria-label', `Hapus kriteria ${row.name}`);

                    actionsWrap.append(editBtn, deleteBtn);
                    card.append(mainCol, descP, weightWrap, actionsWrap);
                    return card;
                };

                const renderEditRow = (row, index) => {
                    const card = document.createElement('div');
                    card.className = 'rounded-lg border-2 border-brand bg-brand-soft/40 p-4 max-[1101px]:w-max max-[1101px]:min-w-full max-[761px]:w-full';
                    card.dataset.rubrikEdit = String(index);

                    const grid = document.createElement('div');
                    grid.className = 'grid grid-cols-[minmax(0,1fr)_240px_110px_144px] items-start gap-4 max-[1101px]:grid-cols-1 max-[1101px]:gap-3';

                    const col1 = document.createElement('div');
                    col1.className = 'min-w-0 space-y-2';

                    const nameId = `edit-name-${index}`;
                    const nameLabel = document.createElement('label');
                    nameLabel.htmlFor = nameId;
                    nameLabel.className = 'mb-1 block text-xs font-semibold text-ink';
                    nameLabel.textContent = 'Nama Kriteria';
                    const editName = document.createElement('input');
                    editName.id = nameId;
                    editName.type = 'text';
                    editName.maxLength = 120;
                    editName.value = row.name;
                    editName.className = 'w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none';

                    const textId = `edit-text-${index}`;
                    const textLabel = document.createElement('label');
                    textLabel.htmlFor = textId;
                    textLabel.className = 'mb-1 block text-xs font-medium text-slate';
                    textLabel.textContent = 'Ringkasan Singkat';
                    const editText = document.createElement('input');
                    editText.id = textId;
                    editText.type = 'text';
                    editText.maxLength = 240;
                    editText.value = row.text;
                    editText.className = 'w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[13px] text-ink focus:border-brand focus:outline-none';

                    col1.append(nameLabel, editName, textLabel, editText);

                    const col2 = document.createElement('div');
                    const descId = `edit-desc-${index}`;
                    const descLabel = document.createElement('label');
                    descLabel.htmlFor = descId;
                    descLabel.className = 'mb-1 block text-xs font-semibold text-ink';
                    descLabel.textContent = 'Deskripsi Penilaian';
                    const editDesc = document.createElement('textarea');
                    editDesc.id = descId;
                    editDesc.rows = 3;
                    editDesc.maxLength = 400;
                    editDesc.value = row.desc;
                    editDesc.className = 'w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-[13px] leading-[1.45] text-ink focus:border-brand focus:outline-none';
                    col2.append(descLabel, editDesc);

                    const col3 = document.createElement('div');
                    const weightId = `edit-weight-${index}`;
                    const weightLabel = document.createElement('label');
                    weightLabel.htmlFor = weightId;
                    weightLabel.className = 'mb-1 block text-xs font-semibold text-ink';
                    weightLabel.textContent = 'Bobot (%)';
                    const editWeight = document.createElement('input');
                    editWeight.id = weightId;
                    editWeight.type = 'number';
                    editWeight.min = '1';
                    editWeight.max = '100';
                    editWeight.step = '1';
                    editWeight.inputMode = 'numeric';
                    editWeight.value = String(row.weight);
                    editWeight.className = 'w-full rounded-lg border border-[#b8b8b8] bg-white px-3 py-2 text-sm font-medium text-ink tabular-nums focus:border-brand focus:outline-none';
                    col3.append(weightLabel, editWeight);

                    const errBox = document.createElement('p');
                    errBox.hidden = true;
                    errBox.setAttribute('role', 'alert');
                    errBox.className = 'mt-2 mb-0 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800';

                    const saveEdit = () => {
                        const nextName = editName.value.trim();
                        const nextText = editText.value.trim();
                        const nextDesc = editDesc.value.trim();
                        const rawWeight = editWeight.value.trim();
                        const nextWeight = Number(rawWeight);

                        if (!nextName) {
                            errBox.textContent = 'Nama kriteria tidak boleh kosong.';
                            errBox.hidden = false;
                            editName.focus();
                            return;
                        }
                        if (!rawWeight || !Number.isInteger(nextWeight) || nextWeight < 1 || nextWeight > 100) {
                            errBox.textContent = 'Bobot harus berupa bilangan bulat antara 1% sampai 100%.';
                            errBox.hidden = false;
                            editWeight.focus();
                            return;
                        }
                        const duplicate = items.some((item, idx) => idx !== index && item.name.toLowerCase() === nextName.toLowerCase());
                        if (duplicate) {
                            errBox.textContent = 'Nama kriteria sudah digunakan oleh baris lain.';
                            errBox.hidden = false;
                            editName.focus();
                            return;
                        }

                        items[index] = {
                            ...row,
                            name: nextName,
                            text: nextText,
                            desc: nextDesc,
                            weight: nextWeight,
                        };
                        editingIndex = null;
                        render();

                        const total = sumWeight();
                        showFeedback(
                            total === 100 ? 'info' : 'warning',
                            total === 100
                                ? `Kriteria "${nextName}" diperbarui. Total bobot 100%, klik Simpan Rubrik untuk menerapkan.`
                                : `Kriteria "${nextName}" diperbarui. Total bobot sekarang ${total}%. Sesuaikan agar tepat 100% sebelum menyimpan.`
                        );
                    };

                    const cancelEdit = () => {
                        editingIndex = null;
                        render();
                    };

                    const col4 = document.createElement('div');
                    col4.className = 'flex items-center gap-2 self-end';
                    const applyBtn = createButton(
                        'Simpan',
                        'inline-flex min-h-10 flex-1 cursor-pointer items-center justify-center rounded-lg border-0 btn-primary bg-brand px-3 text-[13px] font-semibold text-ink max-[761px]:min-h-[44px]',
                        saveEdit
                    );
                    const abortBtn = createButton(
                        'Batal',
                        'inline-flex min-h-10 cursor-pointer items-center justify-center rounded-lg border border-[#b8b8b8] bg-white px-3 text-[13px] font-medium text-ink hover:bg-surface max-[761px]:min-h-[44px]',
                        cancelEdit
                    );
                    col4.append(applyBtn, abortBtn);

                    [editName, editText, editWeight].forEach((input) => {
                        input.addEventListener('keydown', (event) => {
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                saveEdit();
                            } else if (event.key === 'Escape') {
                                event.preventDefault();
                                cancelEdit();
                            }
                        });
                    });

                    card.addEventListener('keydown', (event) => {
                        if (event.key === 'Escape') {
                            event.preventDefault();
                            cancelEdit();
                        }
                    });

                    grid.append(col1, col2, col3, col4);
                    card.append(grid, errBox);

                    window.requestAnimationFrame(() => editName.focus());
                    return card;
                };

                const render = () => {
                    listEl.replaceChildren();

                    if (items.length === 0) {
                        const emptyEl = document.createElement('div');
                        emptyEl.className = 'rounded-lg border border-dashed border-gray-300 bg-surface/50 px-6 py-8 text-center text-sm text-slate';
                        emptyEl.textContent = 'Belum ada kriteria penilaian. Tambahkan minimal satu kriteria dengan total bobot 100%.';
                        listEl.appendChild(emptyEl);
                    } else {
                        items.forEach((row, index) => {
                            const node = editingIndex === index
                                ? renderEditRow(row, index)
                                : renderViewRow(row, index);
                            listEl.appendChild(node);
                        });
                    }

                    updateSummary();
                };

                const handleAdd = () => {
                    showAddError('');
                    const nextName = nameInput?.value.trim() || '';
                    const nextText = textInput?.value.trim() || '';
                    const nextDesc = descInput?.value.trim() || '';
                    const rawWeight = weightInput?.value.trim() || '';
                    const nextWeight = Number(rawWeight);

                    if (!nextName) {
                        showAddError('Nama kriteria penilaian wajib diisi sebelum menambahkan.');
                        nameInput?.focus();
                        return;
                    }

                    if (!rawWeight || !Number.isInteger(nextWeight) || nextWeight < 1 || nextWeight > 100) {
                        showAddError('Bobot kriteria harus berupa bilangan bulat antara 1% sampai 100%.');
                        weightInput?.focus();
                        return;
                    }

                    if (items.some((item) => item.name.toLowerCase() === nextName.toLowerCase())) {
                        showAddError('Kriteria dengan nama tersebut sudah ada. Gunakan nama lain atau edit baris yang tersedia.');
                        nameInput?.focus();
                        return;
                    }

                    items.push({
                        id: `custom-${Date.now()}`,
                        name: nextName,
                        text: nextText,
                        desc: nextDesc || 'Dinilai oleh dosen penguji sesuai pedoman sidang.',
                        weight: nextWeight,
                    });

                    if (nameInput) nameInput.value = '';
                    if (textInput) textInput.value = '';
                    if (descInput) descInput.value = '';
                    if (weightInput) weightInput.value = '';
                    editingIndex = null;

                    render();

                    const total = sumWeight();
                    const diff = total - 100;
                    if (total === 100) {
                        showFeedback('success', `Kriteria "${nextName}" (${nextWeight}%) ditambahkan. Total bobot tepat 100%, klik Simpan Rubrik untuk menyimpan.`);
                    } else if (diff > 0) {
                        showFeedback('warning', `Kriteria "${nextName}" (${nextWeight}%) ditambahkan. Total bobot saat ini ${total}% (kelebihan ${diff}%). Sesuaikan bobot kriteria lain agar total tepat 100% sebelum menyimpan.`);
                    } else {
                        showFeedback('warning', `Kriteria "${nextName}" (${nextWeight}%) ditambahkan. Total bobot saat ini ${total}% (kurang ${Math.abs(diff)}%). Tambah atau sesuaikan bobot hingga 100%.`);
                    }

                    nameInput?.focus();
                };

                addBtn.addEventListener('click', handleAdd);

                [nameInput, textInput, weightInput].forEach((input) => {
                    input?.addEventListener('keydown', (event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            handleAdd();
                        }
                    });
                });

                cancelBtn?.addEventListener('click', () => {
                    showAddError('');
                    editingIndex = null;
                    items = cloneItems(savedItems);
                    render();
                    showFeedback('info', 'Perubahan yang belum disimpan telah dibatalkan.');
                });

                resetBtn?.addEventListener('click', () => {
                    showAddError('');
                    editingIndex = null;
                    items = cloneItems(defaultItems);
                    savedItems = cloneItems(defaultItems);
                    try {
                        window.localStorage.removeItem(STORAGE_KEY);
                    } catch (error) {
                        // Abaikan jika localStorage diblokir.
                    }
                    render();
                    showFeedback('info', 'Rubrik dikembalikan ke daftar kriteria bawaan (Total bobot 100%).');
                });

                saveBtn?.addEventListener('click', () => {
                    showAddError('');

                    if (editingIndex !== null) {
                        showFeedback('warning', 'Selesaikan atau batalkan pengeditan baris kriteria yang sedang dibuka terlebih dahulu.');
                        return;
                    }

                    if (items.length === 0) {
                        showFeedback('error', 'Minimal harus ada satu kriteria penilaian sebelum menyimpan rubrik.');
                        feedbackEl?.focus();
                        return;
                    }

                    const total = sumWeight();
                    if (total !== 100) {
                        const diff = total - 100;
                        const detail = diff > 0
                            ? `kelebihan ${diff}%`
                            : `kurang ${Math.abs(diff)}%`;
                        showFeedback('error', `Gagal menyimpan rubrik: total bobot saat ini ${total}% (${detail}). Sesuaikan bobot kriteria hingga tepat 100%.`);
                        feedbackEl?.focus();
                        return;
                    }

                    if (saveAction && saveForm && saveInputs) {
                        saveInputs.replaceChildren();
                        items.forEach((row, index) => {
                            const fields = {
                                [`kriteria[${index}][id]`]: row.id,
                                [`kriteria[${index}][kriteria_penilaian]`]: row.name,
                                [`kriteria[${index}][ringkasan]`]: row.text,
                                [`kriteria[${index}][deskripsi]`]: row.desc,
                                [`kriteria[${index}][bobot_penilaian]`]: String(row.weight),
                            };
                            Object.entries(fields).forEach(([fieldName, value]) => {
                                const hidden = document.createElement('input');
                                hidden.type = 'hidden';
                                hidden.name = fieldName;
                                hidden.value = value;
                                saveInputs.appendChild(hidden);
                            });
                        });
                        saveForm.requestSubmit();
                        return;
                    }

                    try {
                        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
                    } catch (error) {
                        showFeedback('error', 'Browser memblokir penyimpanan lokal (localStorage). Aktifkan penyimpanan browser atau sambungkan endpoint backend penyimpanan rubrik.');
                        feedbackEl?.focus();
                        return;
                    }

                    savedItems = cloneItems(items);
                    render();
                    showFeedback('success', 'Rubrik berhasil disimpan di browser (Total bobot 100%). Perubahan permanen ke database memerlukan endpoint backend penyimpanan rubrik.');
                    feedbackEl?.focus();
                });

                render();
            });
        </script>
    @endpush
@endsection
