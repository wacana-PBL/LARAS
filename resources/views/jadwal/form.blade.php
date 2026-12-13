@extends('layouts.app')

@section('title', ($jadwal->exists ? 'Ubah Jadwal' : 'Buat Jadwal') . ' — LARAS')

@section('content')
@php
    $plottingMap = $pengajuans->mapWithKeys(function ($p) {
        $list = $p->assignedRoles()
            ->filter(fn ($pl) => str_starts_with(strtolower($pl->role), 'penguji') && $pl->dosen)
            ->map(fn ($pl) => [
                'id' => $pl->dosen->id,
                'nama' => $pl->dosen->nama_dosen,
                'role' => ucwords($pl->role),
            ])->values();

        return [$p->id => $list];
    });
    $selectedRoomId = old('id_ruangan', $jadwal->id_ruangan);
    $selectedRoom = $selectedRoomId ? $ruangans->firstWhere('id', (int) $selectedRoomId) : null;
    $initialLokasi = old('lokasi_jadwal', $selectedRoom?->kode_ruangan ?? $jadwal->ruangan?->kode_ruangan ?? $jadwal->lokasi_jadwal ?? '');
    $roomOptions = $ruangans->map(fn ($r) => [
        'id' => $r->id,
        'kode' => (string) $r->kode_ruangan,
        'gedung' => (string) ($r->nama_gedung ?? ''),
    ])->values();
@endphp

<x-admin-shell active="Jadwal" padding-bottom="pb-[73px]">
    <div class="mx-auto mt-[56px] max-w-3xl max-[1101px]:mt-8">
        {{-- Tombol Kembali --}}
        <div class="mb-4">
            <a href="{{ route('admin.jadwal') }}"
               class="inline-flex items-center gap-2 text-sm font-medium text-ink/70 transition hover:text-[#EE7816]">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd" />
                </svg>
                Kembali ke Daftar Jadwal
            </a>
        </div>

        {{-- Header Banner --}}
        <section class="rounded-[15px] bg-line px-7 py-6 max-[761px]:px-5 max-[761px]:py-5">
            <span class="inline-flex items-center rounded-full bg-[#EE7816]/15 px-3 py-0.5 text-xs font-semibold text-[#EE7816]">
                {{ $jadwal->exists ? 'Mode Perubahan Jadwal' : 'Penjadwalan Baru' }}
            </span>
            <h1 class="mt-2 text-[24px] font-semibold leading-[1.35] text-ink max-[761px]:text-[20px]">
                {{ $jadwal->exists ? 'Ubah Jadwal Sidang & Sempro' : 'Buat Jadwal Sidang & Sempro' }}
            </h1>
            <p class="mt-1 text-sm text-ink/75">
                Tentukan waktu pelaksanaan, ruangan, dan dosen penguji hasil plotting untuk pengajuan mahasiswa.
            </p>
        </section>

        {{-- Card Form Utama --}}
        <form class="mt-6 space-y-6 rounded-2xl border border-line bg-white p-7 shadow-xs max-[761px]:p-5"
              method="POST"
              action="{{ $jadwal->exists ? route('admin.update.jadwal', $jadwal) : route(auth()->user()->role === 'admin' ? 'admin.store.jadwal' : 'mahasiswa.create.pengajuan.jadwal') }}">
            @csrf
            @if ($jadwal->exists)
                @method('PUT')
            @endif

            {{-- Section 1: Pengajuan Mahasiswa --}}
            <div class="space-y-4">
                <div class="border-b border-line pb-2">
                    <h2 class="text-xs font-semibold tracking-wider text-ink/60 uppercase">1. Informasi Pengajuan</h2>
                </div>

                <div>
                    <label for="select-pengajuan" class="block text-sm font-semibold text-ink">
                        Pengajuan Mahasiswa <span class="text-red-500">*</span>
                    </label>
                    <select id="select-pengajuan" name="id_pengajuan" required
                            class="mt-1.5 block w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-ink transition focus:border-[#EE7816] focus:ring-2 focus:ring-[#EE7816]/20 focus:outline-none">
                        <option value="">-- Pilih Pengajuan --</option>
                        @foreach ($pengajuans as $item)
                            <option value="{{ $item->id }}" @selected(old('id_pengajuan', $jadwal->id_pengajuan) == $item->id)>
                                {{ $item->mahasiswa->nama_mahasiswa ?? 'Mahasiswa' }} — {{ $item->judul_penelitian }} ({{ ucfirst($item->jenis_pengajuan) }})
                            </option>
                        @endforeach
                    </select>
                    @error('id_pengajuan')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Section 2: Waktu & Lokasi --}}
            <div class="space-y-4 pt-1">
                <div class="border-b border-line pb-2">
                    <h2 class="text-xs font-semibold tracking-wider text-ink/60 uppercase">2. Waktu &amp; Ruangan Pelaksanaan</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="tanggal_jadwal" class="block text-sm font-semibold text-ink">
                            Tanggal <span class="text-red-500">*</span>
                        </label>
                        <input id="tanggal_jadwal" type="date" name="tanggal_jadwal" required
                               value="{{ old('tanggal_jadwal', optional($jadwal->tanggal_jadwal)->format('Y-m-d')) }}"
                               class="mt-1.5 block w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-ink transition focus:border-[#EE7816] focus:ring-2 focus:ring-[#EE7816]/20 focus:outline-none">
                        @error('tanggal_jadwal')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @foreach (['waktu_mulai' => 'Jam Mulai', 'waktu_selesai' => 'Jam Selesai'] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="block text-sm font-semibold text-ink">
                                {{ $label }} <span class="text-red-500">*</span>
                            </label>
                            <input id="{{ $field }}" type="time" required name="{{ $field }}"
                                   value="{{ old($field, substr($jadwal->$field ?? '', 0, 5)) }}"
                                   class="mt-1.5 block w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-ink transition focus:border-[#EE7816] focus:ring-2 focus:ring-[#EE7816]/20 focus:outline-none">
                            @error($field)
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div>
                    <label for="lokasi_jadwal" class="block text-sm font-semibold text-ink">
                        Ruangan <span class="text-red-500">*</span>
                    </label>
                    <input type="hidden" id="id_ruangan" name="id_ruangan" value="{{ $selectedRoomId }}" @disabled(! $selectedRoomId)>
                    <input id="lokasi_jadwal"
                           type="text"
                           name="lokasi_jadwal"
                           list="daftar-ruangan"
                           value="{{ $initialLokasi }}"
                           required
                           maxlength="255"
                           autocomplete="off"
                           placeholder="Ketik nama ruangan (mis. Ruang Sidang 3.2 atau Lab RPL)"
                           class="mt-1.5 block w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-ink placeholder:text-slate transition focus:border-[#EE7816] focus:ring-2 focus:ring-[#EE7816]/20 focus:outline-none">
                    <datalist id="daftar-ruangan">
                        @foreach ($ruangans as $room)
                            <option value="{{ $room->kode_ruangan }}">
                                {{ $room->kode_ruangan }}{{ $room->nama_gedung ? ' (' . $room->nama_gedung . ')' : '' }}
                            </option>
                        @endforeach
                    </datalist>
                    @if ($ruangans->isEmpty())
                        <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-xs text-amber-900">
                            Belum ada daftar ruangan tersimpan. Ketik nama ruangan sidang secara manual, sistem akan menyimpannya otomatis.
                        </p>
                    @endif
                    @error('id_ruangan')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                    @error('lokasi_jadwal')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Section 3: Penguji & Kehadiran Pembimbing --}}
            <div class="space-y-4 pt-1">
                <div class="border-b border-line pb-2">
                    <h2 class="text-xs font-semibold tracking-wider text-ink/60 uppercase">3. Dosen Penguji &amp; Konfirmasi Pembimbing</h2>
                </div>

                <div>
                    <label for="select-dosen" class="block text-sm font-semibold text-ink">
                        Dosen Penguji (Hasil Plotting) <span class="text-red-500">*</span>
                    </label>
                    <select id="select-dosen" name="id_dosen" required
                            class="mt-1.5 block w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-ink transition focus:border-[#EE7816] focus:ring-2 focus:ring-[#EE7816]/20 focus:outline-none">
                        <option value="">-- Pilih Dosen Penguji --</option>
                        @foreach ($dosens as $dosen)
                            <option value="{{ $dosen->id }}" @selected(old('id_dosen', $jadwal->id_dosen) == $dosen->id)>
                                {{ $dosen->nama_dosen }}
                            </option>
                        @endforeach
                    </select>
                    <p id="plotting-hint" class="mt-1.5 text-xs text-gray-500">
                        Menampilkan dosen penguji hasil plotting pengajuan terpilih.
                    </p>
                    @error('id_dosen')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                    @error('assignments')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl border border-line bg-stage/35 p-4">
                    <input type="hidden" name="pembimbing_hadir" value="0">
                    <label class="flex cursor-pointer items-start gap-3 text-sm text-ink">
                        <input type="checkbox" name="pembimbing_hadir" value="1"
                               @checked(old('pembimbing_hadir', $jadwal->pembimbing_hadir))
                               class="mt-0.5 size-4 rounded border-gray-300 accent-[#EE7816]">
                        <span>
                            <span class="block font-semibold text-ink">Konfirmasi Kehadiran Pembimbing</span>
                            <span class="mt-0.5 block text-xs text-ink/70">
                                Wajib dicentang untuk pelaksanaan <strong>Seminar Proposal</strong> (memerlukan pembimbing yang sudah ter-plotting).
                            </span>
                        </span>
                    </label>
                    @error('pembimbing_hadir')
                        <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Footer Action Buttons --}}
            <div class="flex flex-col-reverse items-center justify-end gap-3 border-t border-line pt-5 sm:flex-row">
                <a href="{{ route('admin.jadwal') }}"
                   class="inline-flex w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-ink/80 transition hover:bg-gray-50 sm:w-auto">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#EE7816] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#d8690f] active:scale-[0.99] sm:w-auto">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                    </svg>
                    {{ $jadwal->exists ? 'Simpan Perubahan' : 'Simpan Jadwal' }}
                </button>
            </div>
        </form>
    </div>
</x-admin-shell>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const roomOptions = @json($roomOptions);
    const plottingMap = @json($plottingMap);
    const allDosens = @json($dosens->map(fn ($d) => ['id' => $d->id, 'nama' => $d->nama_dosen])->values());
    const pengajuanSelect = document.getElementById('select-pengajuan');
    const dosenSelect = document.getElementById('select-dosen');
    const plottingHint = document.getElementById('plotting-hint');
    const lokasiInput = document.getElementById('lokasi_jadwal');
    const ruanganIdInput = document.getElementById('id_ruangan');
    const form = lokasiInput?.closest('form');
    const initialDosenId = "{{ old('id_dosen', $jadwal->id_dosen) }}";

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

    lokasiInput?.addEventListener('input', syncRoomSelection);
    lokasiInput?.addEventListener('change', syncRoomSelection);
    form?.addEventListener('submit', syncRoomSelection);
    syncRoomSelection();

    function syncPengujiOptions() {
        const pengajuanId = pengajuanSelect.value;
        const plotted = plottingMap[pengajuanId] || [];
        const currentSelected = dosenSelect.value || initialDosenId;

        dosenSelect.innerHTML = '<option value="">-- Pilih Dosen Penguji --</option>';

        if (plotted.length > 0) {
            plotted.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = `${item.nama} (${item.role})`;
                if (String(item.id) === String(currentSelected)) opt.selected = true;
                dosenSelect.appendChild(opt);
            });
            plottingHint.textContent = `Ditemukan ${plotted.length} dosen penguji hasil plotting untuk pengajuan ini.`;
            plottingHint.className = 'mt-1.5 text-xs font-medium text-emerald-700';
        } else {
            allDosens.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.nama;
                if (String(item.id) === String(currentSelected)) opt.selected = true;
                dosenSelect.appendChild(opt);
            });
            plottingHint.textContent = pengajuanId
                ? 'Pengajuan ini belum memiliki plotting penguji khusus; menampilkan seluruh daftar dosen.'
                : 'Pilih pengajuan untuk memfilter dosen penguji hasil plotting.';
            plottingHint.className = 'mt-1.5 text-xs text-gray-500';
        }
    }

    pengajuanSelect.addEventListener('change', syncPengujiOptions);
    syncPengujiOptions();
});
</script>
@endsection