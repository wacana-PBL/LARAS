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

        {{-- Notifikasi Sukses --}}
        @if (session('success'))
            <div role="status" class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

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
                                @selected(old('id_pengajuan', request()->query('pengajuan')) == $pengajuan->id)>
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
                        <label for="id_ruangan" class="block text-sm font-semibold text-ink">
                            Ruangan Sidang <span class="text-rose-600">*</span>
                        </label>
                        <select id="id_ruangan" name="id_ruangan" required
                                class="mt-2 w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-ink focus:border-[#EE7816] focus:outline-none">
                            <option value="">-- Pilih Ruangan --</option>
                            @foreach ($ruangans as $ruangan)
                                <option value="{{ $ruangan->id }}" @selected(old('id_ruangan') == $ruangan->id)>
                                    {{ $ruangan->kode_ruangan }}{{ $ruangan->nama_gedung ? ' — ' . $ruangan->nama_gedung : '' }}
                                </option>
                            @endforeach
                        </select>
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
            const pengajuanSelect = document.getElementById('id_pengajuan');
            const plottedInput = document.getElementById('plotted_id_dosen');
            const plottedBox = document.getElementById('plotted-examiner-box');
            const plottedName = document.getElementById('plotted-examiner-name');
            const plottedRole = document.getElementById('plotted-examiner-role');
            const manualWrap = document.getElementById('manual-examiner-wrap');
            const manualSelect = document.getElementById('id_dosen');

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
            };

            pengajuanSelect?.addEventListener('change', syncExaminer);
            syncExaminer();
        });
    </script>
@endsection