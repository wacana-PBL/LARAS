@extends('layouts.app')

@section('title', 'Buat Jadwal Sidang — LARAS')

@section('content')
    <x-admin-shell active="Jadwal" padding-bottom="pb-[73px]">
        {{-- Header Banner --}}
        <section class="mt-[92px] flex min-h-[120px] flex-wrap items-center justify-between gap-4 rounded-[15px] bg-line px-7 py-6 max-[1101px]:mt-8 max-[1101px]:p-[18px_22px]">
            <div class="space-y-1">
                <h1 class="m-0 text-[22px] font-semibold leading-[1.4] text-ink max-[761px]:text-[19px]">
                    Buat Jadwal Sidang &amp; Sempro
                </h1>
                <p class="m-0 text-[15px] text-ink/75 max-[761px]:text-[13px]">
                    Tentukan tanggal, waktu, ruangan, dan penguji utama untuk pengajuan yang belum terjadwal
                </p>
            </div>

            <a href="{{ route('admin.jadwal') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:border-ink">
                &larr; Kembali ke Daftar Jadwal
            </a>
        </section>

        {{-- Validasi Error --}}
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                <p class="font-semibold">Gagal menyimpan jadwal. Periksa kembali isian berikut:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $selectedPengajuanId = old('id_pengajuan', request()->query('pengajuan'));
            if (! $selectedPengajuanId && $pengajuans->count() === 1) {
                $selectedPengajuanId = $pengajuans->first()->id;
            }
            $selectedRoom = old('id_ruangan')
                ? $ruangans->firstWhere('id', (int) old('id_ruangan'))
                : null;
            $initialLokasi = old('lokasi_jadwal', $selectedRoom?->kode_ruangan ?? '');
            $roomOptions = $ruangans->map(fn ($r) => [
                'id' => $r->id,
                'kode' => (string) $r->kode_ruangan,
                'gedung' => (string) ($r->nama_gedung ?? ''),
            ])->values();
        @endphp

        {{-- Pengajuan Siap Dijadwalkan --}}
        <section id="siap-dijadwalkan" class="mt-6 rounded-2xl border border-line bg-white p-6" aria-labelledby="siap-dijadwalkan-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="siap-dijadwalkan-title" class="m-0 text-base font-semibold text-ink">
                        Pengajuan Siap Dijadwalkan ({{ $pengajuans->count() }})
                    </h2>
                    <p class="mt-0.5 mb-0 text-xs text-ink/70">
                        Daftar pendaftaran seminar proposal dan sidang skripsi yang sudah disetujui dan belum memiliki jadwal.
                    </p>
                </div>
                @if ($pengajuans->isNotEmpty())
                    <span class="rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-ink shadow-[inset_0_0_0_1px_#ed7a1c]">
                        {{ $pengajuans->count() }} menunggu jadwal
                    </span>
                @endif
            </div>

            @if ($pengajuans->isNotEmpty())
                <div class="mt-4 grid grid-cols-1 gap-3">
                    @foreach ($pengajuans as $pengajuan)
                        @php
                            $cardPlotting = $pengajuan->assignedRoles()
                                ->map(fn ($p) => ucwords($p->role) . ': ' . ($p->dosen->nama_dosen ?? '-'))
                                ->implode(' · ');
                        @endphp
                        <article class="flex flex-col justify-between gap-3 rounded-xl border border-line bg-surface/60 p-4 sm:flex-row sm:items-center"
                                 data-ready-card="{{ $pengajuan->id }}">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md bg-sand px-2.5 py-0.5 text-xs font-semibold capitalize text-ink">
                                        {{ $pengajuan->jenis_pengajuan }}
                                    </span>
                                    <span class="text-sm font-semibold text-ink">
                                        {{ $pengajuan->mahasiswa->nama_mahasiswa ?? 'Mahasiswa' }}
                                    </span>
                                    <span class="text-xs text-slate">
                                        NIM {{ $pengajuan->mahasiswa->nim ?? '-' }}
                                    </span>
                                </div>
                                <p class="m-0 text-sm text-ink">{{ $pengajuan->judul_penelitian }}</p>
                                <p class="m-0 text-xs text-slate">
                                    {{ $cardPlotting ?: 'Belum ada plotting dosen penguji/pembimbing.' }}
                                </p>
                            </div>
                            <button type="button"
                                    data-select-pengajuan="{{ $pengajuan->id }}"
                                    class="inline-flex shrink-0 cursor-pointer items-center justify-center rounded-xl border border-brand bg-white px-4 py-2 text-xs font-semibold text-ink transition hover:bg-brand-soft max-[761px]:min-h-[44px]">
                                Pilih untuk Dijadwalkan
                            </button>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="mt-4 rounded-xl border border-dashed border-gray-300 bg-surface/50 px-4 py-5 text-sm text-ink/75">
                    Saat ini tidak ada pengajuan seminar proposal atau sidang skripsi yang menunggu penjadwalan.
                    <a href="{{ route('admin.verifikasi') }}" class="ml-1 font-semibold text-brand hover:underline">Periksa antrean verifikasi</a>.
                </div>
            @endif
        </section>

        {{-- Form Buat Jadwal --}}
        <section class="mt-6 rounded-2xl border border-line bg-white p-6 sm:p-8">
            <form action="{{ route('admin.store.jadwal') }}" method="POST" class="space-y-6">
                @csrf

                {{-- Pilih Pengajuan Mahasiswa --}}
                <div>
                    <label for="id_pengajuan" class="block text-sm font-semibold text-ink">
                        Pengajuan Mahasiswa <span class="text-rose-600">*</span>
                    </label>
                    <select id="id_pengajuan" name="id_pengajuan" required
                            class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                        <option value="">-- Pilih Mahasiswa &amp; Judul Penelitian --</option>
                        @foreach ($pengajuans as $pengajuan)
                            @php
                                $plottingInfo = $pengajuan->assignedRoles()
                                    ->map(fn ($p) => ucwords($p->role) . ': ' . ($p->dosen->nama_dosen ?? '-'))
                                    ->implode(', ');
                                $plottedExaminer = $pengajuan->penguji1 ?? $pengajuan->penguji2 ?? $pengajuan->penguji3;
                                $plottedRole = $pengajuan->penguji1 ? 'Penguji 1' : ($pengajuan->penguji2 ? 'Penguji 2' : ($pengajuan->penguji3 ? 'Penguji 3' : ''));
                            @endphp
                            <option
                                value="{{ $pengajuan->id }}"
                                data-plotted-examiner-id="{{ $plottedExaminer?->id ?? '' }}"
                                data-plotted-examiner-name="{{ $plottedExaminer ? $plottedExaminer->nama_dosen . ($plottedExaminer->nip ? ' (' . $plottedExaminer->nip . ')' : '') : '' }}"
                                data-plotted-role="{{ $plottedRole }}"
                                @selected((string) $selectedPengajuanId === (string) $pengajuan->id)>
                                [{{ ucwords($pengajuan->jenis_pengajuan) }}] {{ $pengajuan->mahasiswa->nama_mahasiswa ?? 'Mahasiswa' }} ({{ $pengajuan->mahasiswa->nim ?? '-' }}) — {{ \Illuminate\Support\Str::limit($pengajuan->judul_penelitian, 60) }} {{ $plottingInfo ? '[' . $plottingInfo . ']' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-ink/60">
                        Hanya menampilkan pengajuan yang belum memiliki jadwal. Pastikan dosen pembimbing &amp; penguji sudah di-plotting.
                    </p>
                </div>

                {{-- Tanggal, Jam Mulai, Jam Selesai --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="tanggal_jadwal" class="block text-sm font-semibold text-ink">
                            Tanggal Pelaksanaan <span class="text-rose-600">*</span>
                        </label>
                        <input type="date" id="tanggal_jadwal" name="tanggal_jadwal"
                               value="{{ old('tanggal_jadwal') }}"
                               min="{{ now()->toDateString() }}"
                               required
                               class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                    </div>

                    <div>
                        <label for="waktu_mulai" class="block text-sm font-semibold text-ink">
                            Waktu Mulai <span class="text-rose-600">*</span>
                        </label>
                        <input type="time" id="waktu_mulai" name="waktu_mulai"
                               value="{{ old('waktu_mulai', '09:00') }}"
                               required
                               class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                    </div>

                    <div>
                        <label for="waktu_selesai" class="block text-sm font-semibold text-ink">
                            Waktu Selesai <span class="text-rose-600">*</span>
                        </label>
                        <input type="time" id="waktu_selesai" name="waktu_selesai"
                               value="{{ old('waktu_selesai', '10:30') }}"
                               required
                               class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                    </div>
                </div>

                {{-- Ruangan & Penguji Utama --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="lokasi_jadwal" class="block text-sm font-semibold text-ink">
                            Ruangan Sidang <span class="text-rose-600">*</span>
                        </label>
                        <input type="hidden" id="id_ruangan" name="id_ruangan" value="{{ old('id_ruangan') }}" @disabled(! old('id_ruangan'))>
                        <input type="text"
                               id="lokasi_jadwal"
                               name="lokasi_jadwal"
                               list="daftar-ruangan"
                               value="{{ $initialLokasi }}"
                               required
                               maxlength="255"
                               autocomplete="off"
                               placeholder="Ketik nama ruangan (mis. Ruang Sidang 3.2 atau Lab RPL)"
                               class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-ink placeholder:text-slate focus:border-[#EE7816] focus:outline-none">
                        <datalist id="daftar-ruangan">
                            @foreach ($ruangans as $ruangan)
                                <option value="{{ $ruangan->kode_ruangan }}">
                                    {{ $ruangan->kode_ruangan }}{{ $ruangan->nama_gedung ? ' (' . $ruangan->nama_gedung . ')' : '' }}
                                </option>
                            @endforeach
                        </datalist>

                        @if ($ruangans->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-xs text-ink/65">Pilihan cepat:</span>
                                @foreach ($ruangans->take(8) as $ruangan)
                                    <button type="button"
                                            data-room-pick="{{ $ruangan->kode_ruangan }}"
                                            class="cursor-pointer rounded-lg border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink transition hover:border-[#EE7816]">
                                        {{ $ruangan->kode_ruangan }}
                                    </button>
                                @endforeach
                            </div>
                            <p class="mt-1.5 text-xs text-ink/65">
                                Pilih ruangan dari daftar atau ketik langsung nama ruangan baru.
                            </p>
                        @else
                            <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-xs text-amber-900">
                                Belum ada daftar ruangan tersimpan. Ketik nama ruangan sidang secara manual (contoh: Ruang 3.2), sistem akan menyimpannya otomatis.
                            </p>
                        @endif

                        @error('lokasi_jadwal')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                        @error('id_ruangan')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="id_dosen" class="block text-sm font-semibold text-ink">
                            Dosen Penguji Utama <span class="text-rose-600">*</span>
                        </label>
                        <input type="hidden" id="plotted_id_dosen" name="id_dosen" value="" disabled>
                        <div id="plotted-examiner-box" class="mt-2 hidden rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-2.5 text-sm text-ink">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span id="plotted-examiner-name" class="font-semibold"></span>
                                <span id="plotted-examiner-role" class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800"></span>
                            </div>
                            <p class="mt-0.5 text-xs text-ink/70">Otomatis mengikuti hasil plotting dosen.</p>
                        </div>
                        <div id="manual-examiner-wrap">
                            <select id="id_dosen" name="id_dosen" required
                                    class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                                <option value="">-- Pilih Dosen Penguji Utama --</option>
                                @foreach ($dosens as $dosen)
                                    <option value="{{ $dosen->id }}" @selected(old('id_dosen') == $dosen->id)>
                                        {{ $dosen->nama_dosen }} ({{ $dosen->nip ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-ink/60">Belum ada penguji yang di-plotting — pilih penguji utama atau atur di Plotting Dosen.</p>
                        </div>
                    </div>
                </div>

                {{-- Konfirmasi Kehadiran Pembimbing --}}
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="hidden" name="pembimbing_hadir" value="0">
                        <input type="checkbox" name="pembimbing_hadir" value="1"
                               @checked(old('pembimbing_hadir', '1') == '1')
                               class="mt-1 size-4 rounded border-gray-300 text-[#EE7816] focus:ring-[#EE7816]">
                        <span class="text-sm text-ink">
                            <span class="font-semibold">Konfirmasi Kehadiran Dosen Pembimbing</span>
                            <span class="block text-xs text-ink/70 mt-0.5">
                                Wajib dicentang untuk Seminar Proposal (membutuhkan dosen pembimbing yang sudah ter-plotting).
                            </span>
                        </span>
                    </label>
                </div>

                {{-- Tombol Submit --}}
                <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                    <a href="{{ route('admin.jadwal') }}"
                       class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="cursor-pointer rounded-xl bg-[#EE7816] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#d8690f]">
                        Simpan Jadwal
                    </button>
                </div>
            </form>
        </section>
    </x-admin-shell>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const roomOptions = @json($roomOptions);
            const pengajuanSelect = document.getElementById('id_pengajuan');
            const plottedInput = document.getElementById('plotted_id_dosen');
            const plottedBox = document.getElementById('plotted-examiner-box');
            const plottedName = document.getElementById('plotted-examiner-name');
            const plottedRole = document.getElementById('plotted-examiner-role');
            const manualWrap = document.getElementById('manual-examiner-wrap');
            const manualSelect = document.getElementById('id_dosen');
            const lokasiInput = document.getElementById('lokasi_jadwal');
            const ruanganIdInput = document.getElementById('id_ruangan');
            const tanggalInput = document.getElementById('tanggal_jadwal');
            const readyCards = document.querySelectorAll('[data-ready-card]');
            const selectButtons = document.querySelectorAll('[data-select-pengajuan]');
            const form = pengajuanSelect?.closest('form');

            const syncReadyCards = () => {
                const selectedId = pengajuanSelect?.value || '';
                readyCards.forEach((card) => {
                    const isSelected = card.dataset.readyCard === selectedId;
                    card.classList.toggle('border-brand', isSelected);
                    card.classList.toggle('bg-brand-soft/60', isSelected);
                    card.classList.toggle('border-line', !isSelected);
                    card.classList.toggle('bg-surface/60', !isSelected);
                });
            };

            const syncExaminer = () => {
                const option = pengajuanSelect?.selectedOptions?.[0];
                const examinerId = option?.dataset?.plottedExaminerId || '';
                const examinerName = option?.dataset?.plottedExaminerName || '';
                const examinerRole = option?.dataset?.plottedRole || '';

                if (examinerId) {
                    plottedInput.value = examinerId;
                    plottedInput.disabled = false;
                    plottedName.textContent = examinerName;
                    plottedRole.textContent = examinerRole || 'Penguji Plotting';
                    plottedBox.classList.remove('hidden');

                    manualWrap.classList.add('hidden');
                    manualSelect.disabled = true;
                    manualSelect.required = false;
                } else {
                    plottedInput.value = '';
                    plottedInput.disabled = true;
                    plottedBox.classList.add('hidden');

                    manualWrap.classList.remove('hidden');
                    manualSelect.disabled = false;
                    manualSelect.required = true;
                }

                syncReadyCards();
            };

            const syncRoomSelection = () => {
                if (!lokasiInput || !ruanganIdInput) {
                    return;
                }
                const normalized = lokasiInput.value.trim().toLowerCase();
                if (!normalized) {
                    ruanganIdInput.value = '';
                    ruanganIdInput.disabled = true;
                    return;
                }

                const matched = roomOptions.find((room) => {
                    const kode = room.kode.trim().toLowerCase();
                    const full = room.gedung ? `${kode} (${room.gedung.trim().toLowerCase()})` : kode;
                    return normalized === kode || normalized === full;
                });

                if (matched) {
                    ruanganIdInput.value = String(matched.id);
                    ruanganIdInput.disabled = false;
                } else {
                    ruanganIdInput.value = '';
                    ruanganIdInput.disabled = true;
                }
            };

            selectButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    if (!pengajuanSelect) {
                        return;
                    }
                    pengajuanSelect.value = button.dataset.selectPengajuan || '';
                    pengajuanSelect.dispatchEvent(new Event('change'));
                    tanggalInput?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    tanggalInput?.focus();
                });
            });

            document.querySelectorAll('[data-room-pick]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!lokasiInput) {
                        return;
                    }
                    lokasiInput.value = button.dataset.roomPick || '';
                    syncRoomSelection();
                    lokasiInput.focus();
                });
            });

            pengajuanSelect?.addEventListener('change', syncExaminer);
            lokasiInput?.addEventListener('input', syncRoomSelection);
            lokasiInput?.addEventListener('change', syncRoomSelection);
            form?.addEventListener('submit', syncRoomSelection);

            syncExaminer();
            syncRoomSelection();
        });
    </script>
@endsection