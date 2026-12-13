@extends('layouts.dosen')

@section('content')
<div class="mt-2 space-y-6">

@isset($pengajuans)
    {{-- =====================================================================
         MODE 1: DAFTAR MAHASISWA SIDANG SKRIPSI (PenilaianController@index)
         ===================================================================== --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Penilaian Sidang &amp; Sempro</h1>
            <p class="text-xs text-gray-500 mt-1">Pilih mahasiswa yang ditugaskan kepada Anda untuk mengisi rubrik dan keputusan sidang.</p>
        </div>
        <span class="inline-flex items-center gap-2 border border-gray-200 bg-white text-gray-700 text-xs font-medium px-4 py-1.5 rounded-full">
            Total Penugasan: <strong class="text-gray-900">{{ $pengajuans->total() }}</strong>
        </span>
    </div>

    <x-pagination :paginator="$pengajuans" label="pengajuan" />

    <div class="bg-white border border-gray-200 rounded-2xl shadow-2xs overflow-hidden">
        @forelse ($pengajuans as $sidang)
            @php
                $isTerbit = $sidang->beritaAcara?->status === 'terbit';
                $sudahDinilai = $sidang->penilaians
                    ->flatMap->details
                    ->where('id_dosen', auth()->user()->dosen?->id)
                    ->isNotEmpty();
            @endphp
            <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-100 last:border-b-0 hover:bg-gray-50/70 transition">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm sm:text-base font-bold text-gray-900">
                            {{ $sidang->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}
                        </h2>
                        @if ($sidang->mahasiswa?->nim)
                            <span class="text-[11px] font-medium text-gray-500 bg-gray-100 px-2.5 py-0.5 rounded-md">
                                {{ $sidang->mahasiswa->nim }}
                            </span>
                        @endif
                        <span class="text-[11px] font-medium text-gray-600 bg-gray-100 px-2.5 py-0.5 rounded-full">
                            {{ ucwords($sidang->jenis_pengajuan ?? 'Sidang') }}
                        </span>
                        @if ($isTerbit)
                            <span class="border border-gray-300 bg-gray-100 text-gray-700 text-[11px] font-medium px-2.5 py-0.5 rounded-full">
                                Berita Acara Terbit
                            </span>
                        @elseif ($sudahDinilai)
                            <span class="border border-emerald-200 bg-emerald-50 text-emerald-700 text-[11px] font-medium px-2.5 py-0.5 rounded-full">
                                Sudah Dinilai
                            </span>
                        @else
                            <span class="border border-[#EE7816] bg-[#FFF6EE] text-[#EE7816] text-[11px] font-medium px-2.5 py-0.5 rounded-full">
                                Perlu Dinilai
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-gray-600 line-clamp-2">{{ $sidang->judul_penelitian }}</p>
                </div>

                <div class="shrink-0">
                    <a href="{{ $sidang->jenis_pengajuan === 'sidang skripsi' ? route('dosen.penilaian.show', $sidang) : route('dosen.detail-penilaian.form', $sidang) }}"
                       class="inline-flex items-center justify-center gap-2 bg-[#EE7816] hover:bg-[#d9690d] text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition shadow-2xs">
                        <span>{{ $isTerbit ? 'Lihat Rekap' : ($sudahDinilai ? 'Lihat Penilaian' : 'Beri Nilai') }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                </div>
            </div>
        @empty
            <div class="p-10 text-center space-y-2">
                <p class="text-sm font-semibold text-gray-800">Belum ada penugasan penilaian sidang.</p>
                <p class="text-xs text-gray-500">Daftar mahasiswa akan muncul otomatis setelah admin menjadwalkan dan mem-plotting dosen penguji.</p>
            </div>
        @endforelse
    </div>

@else
    {{-- =====================================================================
         MODE 2: FORM DETAIL PENILAIAN & REKAP PANEL (PenilaianController@show)
         ===================================================================== --}}
    @php
        $isTerbit = $pengajuan->beritaAcara?->status === 'terbit';
        $sudahDinilai = $rubrik->contains(fn ($item) => $item['nilai'] !== null);
        $isLocked = $isTerbit || $sudahDinilai;
        $totalKriteria = $rubrik->count();
        $totalBobot = (int) $rubrik->sum('bobot');
        $firstNilai = $rubrik->first()['nilai'] ?? null;
        $selectedKeputusan = old('keputusan', $firstNilai?->status_kelulusan);
        $savedCatatan = old('catatan_revisi', $firstNilai?->catatan_revisi);

        $filledInit = 0;
        $weightInit = 0;
        $subtotalInit = 0;
        foreach ($rubrik as $id => $item) {
            $val = old('scores.'.$id, $item['nilai']?->nilai_skor);
            if ($val !== null && $val !== '') {
                $filledInit++;
                $weightInit += (float) $item['bobot'];
                $subtotalInit += ((float) $val * (float) $item['bobot']) / 100;
            }
        }
        $isCompleteInit = $totalKriteria > 0 && $filledInit === $totalKriteria;
    @endphp

    <!-- Back Navigation -->
    <div>
        <a href="{{ route('dosen.detail-penilaian') }}" class="inline-flex items-center gap-2 text-xs font-medium text-gray-500 hover:text-gray-900 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke Daftar Penilaian</span>
        </a>
    </div>

    <!-- Alert Feedback -->
    @if ($errors->any())
        <div role="alert" class="bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-3 rounded-xl space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Detail Penilaian</h1>
            <p class="text-xs text-gray-500 mt-1">Berikan skor pada setiap kriteria, tentukan keputusan sidang, lalu tinjau ringkasan sebelum mengirim.</p>
        </div>

        <div>
            @if ($isTerbit)
                <span class="inline-block border border-gray-300 bg-gray-100 text-gray-700 text-xs font-medium px-4 py-1.5 rounded-full">
                    Terkunci &bull; Berita Acara Terbit
                </span>
            @elseif ($sudahDinilai)
                <span id="status-badge" class="inline-block border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-medium px-4 py-1.5 rounded-full">
                    Penilaian Terkirim &bull; Terkunci
                </span>
            @elseif ($isCompleteInit && $selectedKeputusan)
                <span id="status-badge" class="inline-block border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-medium px-4 py-1.5 rounded-full">
                    Penilaian Tersimpan
                </span>
            @else
                <span id="status-badge" class="inline-block border border-[#EE7816] bg-[#FFF6EE] text-[#EE7816] text-xs font-medium px-4 py-1.5 rounded-full">
                    Sedang dinilai
                </span>
            @endif
        </div>
    </div>

    <!-- Student & Research Info Card -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="shrink-0">
            <span class="block text-xs text-gray-500">Mahasiswa</span>
            <h2 class="text-lg font-bold text-gray-900 mt-0.5">{{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                {{ $pengajuan->mahasiswa?->nim ?? '-' }} &bull; {{ ucwords($pengajuan->jenis_pengajuan) }}
            </p>
        </div>

        <div class="bg-[#DFE2E6] rounded-xl px-5 py-3.5 lg:w-[68%]">
            <span class="block text-[11px] text-gray-500">Judul penelitian</span>
            <p class="text-xs sm:text-sm font-semibold text-gray-900 mt-1">
                {{ $pengajuan->judul_penelitian }}
            </p>
        </div>
    </div>

    @if (! $isTerbit || $sudahDinilai)
    <!-- Main 2-Column Layout -->
    @if ($isLocked)
    <div id="form-penilaian" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    @else
    <form id="form-penilaian" action="{{ route('dosen.penilaian.update', $pengajuan) }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')
    @endif

        <!-- LEFT COLUMN (7 Cols): Penilaian per Kriteria -->
        <div class="lg:col-span-7 bg-white border border-gray-200 rounded-2xl p-6 shadow-2xs">
            <div>
                <h2 class="text-base font-bold text-gray-900">Penilaian per Kriteria</h2>
                <p class="text-xs text-gray-500 mt-0.5">Isi skor 0–100 untuk setiap kriteria. Tanda * wajib diisi.</p>
            </div>

            <!-- Info Banner -->
            <div class="mt-4 bg-[#E5E7EB] rounded-xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-gray-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                <span>Kriteria dan bobot ditetapkan admin &bull; Total bobot: {{ $totalBobot }}%</span>
            </div>

            <!-- Criteria List (Dynamic from $rubrik) -->
            <div class="divide-y divide-gray-200 mt-2">
                @foreach ($rubrik as $id => $item)
                    @php
                        $idx = $loop->index;
                        $nilaiAwal = old('scores.'.$id, $item['nilai']?->nilai_skor);
                        $hasScore = $nilaiAwal !== null && $nilaiAwal !== '';
                    @endphp
                    <div class="py-6 first:pt-5 last:pb-2">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="flex-1">
                                <div class="flex items-center gap-2.5">
                                    <h3 class="text-sm font-bold text-gray-900">{{ $item['kriteria'] }}</h3>
                                    <span class="bg-[#E5E7EB] text-gray-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-md">{{ $item['bobot'] }}%</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                                    Bobot kriteria sebesar {{ $item['bobot'] }}% dari total penilaian akhir sidang.
                                </p>
                            </div>

                            <!-- Input Skor -->
                            <div class="shrink-0">
                                <label for="score-{{ $idx }}" class="block text-[11px] font-semibold text-gray-800 mb-1">Skor *</label>
                                <div class="skor-box flex items-center justify-between w-28 border {{ $hasScore ? 'border-gray-300' : 'border-[#EE7816]' }} rounded-xl px-3 py-2 bg-white focus-within:border-[#EE7816] transition">
                                    <input id="score-{{ $idx }}"
                                           type="number"
                                           name="scores[{{ $id }}]"
                                           min="0"
                                           max="100"
                                           required
                                           value="{{ $nilaiAwal }}"
                                           data-weight="{{ $item['bobot'] }}"
                                           data-index="{{ $idx }}"
                                           data-name="{{ $item['kriteria'] }}"
                                           @disabled($isLocked)
                                           class="skor-input w-12 text-sm font-semibold text-gray-900 focus:outline-none bg-transparent disabled:text-gray-500"
                                           placeholder="—">
                                    <span class="text-xs text-gray-400">/100</span>
                                </div>
                                <span class="skor-hint block text-[10px] {{ $hasScore ? 'text-gray-400' : 'text-[#EE7816]' }} mt-1">
                                    {{ $hasScore ? 'Rentang 0–100' : 'Belum diisi' }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Footer Notice -->
            <p id="left-footer-notice" class="text-xs text-gray-500 mt-5 pt-3 border-t border-gray-100">
                {{ $isCompleteInit ? 'Semua kriteria telah dilengkapi. Silakan tentukan keputusan dan tinjau ringkasan.' : 'Lengkapi seluruh skor kriteria untuk mengirimkan penilaian.' }}
            </p>
        </div>

        <!-- RIGHT COLUMN (5 Cols): Ringkasan, Keputusan, Catatan, & Aksi -->
        <div class="lg:col-span-5 space-y-6">

            <!-- Card 1: Ringkasan Penilaian -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-2xs">
                <h2 class="text-base font-bold text-gray-900">Ringkasan Penilaian</h2>

                <!-- Progress Section -->
                <div class="mt-4">
                    <div class="flex items-center justify-between text-xs font-medium">
                        <span id="summary-count" class="text-gray-800">{{ $filledInit }} dari {{ $totalKriteria }} kriteria terisi</span>
                        <span id="summary-percent" class="text-[#EE7816] font-semibold">{{ (int) $weightInit }}%</span>
                    </div>
                    <div class="w-full h-2 bg-gray-200 rounded-full overflow-hidden mt-2">
                        <div id="summary-bar" class="h-full bg-[#EE7816] rounded-full transition-all duration-300" style="width: {{ min(100, (int) $weightInit) }}%"></div>
                    </div>
                </div>

                <!-- Breakdown List -->
                <div class="mt-5 space-y-3.5 text-xs">
                    @foreach ($rubrik as $id => $item)
                        @php
                            $idx = $loop->index;
                            $val = old('scores.'.$id, $item['nilai']?->nilai_skor);
                            $hasVal = $val !== null && $val !== '';
                            $weighted = $hasVal ? ((float) $val * (float) $item['bobot']) / 100 : null;
                        @endphp
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-gray-800">{{ $item['kriteria'] }}</p>
                                <p id="calc-text-{{ $idx }}" class="text-[11px] text-gray-400">
                                    {{ $hasVal ? $val.' × '.$item['bobot'].'%' : 'Belum diisi × '.$item['bobot'].'%' }}
                                </p>
                            </div>
                            <span id="calc-val-{{ $idx }}" class="font-bold {{ $hasVal ? 'text-gray-900' : 'text-gray-400' }} text-sm">
                                {{ $hasVal ? number_format($weighted, 2, ',', '.') : '—' }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <!-- Subtotal & Final Score Box -->
                <div class="mt-5 bg-[#DFE2E6] rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-gray-700">Subtotal berbobot</span>
                        <span id="subtotal-val" class="text-lg font-bold text-gray-900">{{ number_format($subtotalInit, 2, ',', '.') }}</span>
                    </div>

                    <div class="flex items-center justify-between mt-2 pt-2 border-t border-gray-300/80">
                        <span class="text-xs text-gray-500">Nilai akhir / 100</span>
                        <span id="final-val" class="font-bold {{ $isCompleteInit ? 'text-[#EE7816] text-base' : 'text-sm text-gray-500' }}">
                            {{ $isCompleteInit ? number_format($subtotalInit, 2, ',', '.') : '—' }}
                        </span>
                    </div>

                    <p id="subtotal-desc" class="text-[11px] text-gray-500 mt-2.5 leading-relaxed">
                        {{ $isCompleteInit ? 'Semua kriteria telah diisi (100%). Penilaian siap dikirim.' : 'Bobot terisi '.((int) $weightInit).'% dari total '.$totalBobot.'%. Nilai akhir akan muncul setelah semua skor diisi.' }}
                    </p>
                </div>

                <!-- Formula Explanation -->
                <div class="mt-4">
                    <p class="text-[11px] font-semibold text-gray-700">Cara menghitung nilai akhir</p>
                    <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">
                        Nilai akhir = &Sigma; (skor &times; bobot / 100). Skor yang belum diisi tidak dihitung sebagai 0.
                    </p>
                </div>
            </div>

            <!-- Card 2: Keputusan Sidang & Catatan Revisi -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-2xs space-y-4">
                <div>
                    <label for="keputusan-select" class="block text-base font-bold text-gray-900">Keputusan Sidang *</label>
                    <p class="text-xs text-gray-500 mt-0.5">Pilih rekomendasi hasil sidang berdasarkan penilaian Anda.</p>

                    <select id="keputusan-select"
                            name="keputusan"
                            required
                            @disabled($isLocked)
                            class="mt-3 w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs font-medium text-gray-800 bg-white focus:outline-none focus:border-[#EE7816] transition disabled:bg-gray-50 disabled:text-gray-500">
                        <option value="">Pilih keputusan</option>
                        @foreach ($keputusan as $status)
                            <option value="{{ $status }}" @selected($selectedKeputusan === $status)>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-2 border-t border-gray-100">
                    <label for="catatan-revisi" class="block text-base font-bold text-gray-900">Catatan & Rekomendasi</label>
                    <p class="text-xs text-gray-500 mt-0.5">Catatan revisi atau rekomendasi untuk mahasiswa (opsional, maks. 255 karakter).</p>

                    <textarea id="catatan-revisi"
                              name="catatan_revisi"
                              rows="4"
                              maxlength="255"
                              @disabled($isLocked)
                              placeholder="Tulis catatan keseluruhan atau rekomendasi revisi..."
                              class="mt-3 w-full border border-gray-300 rounded-xl p-3.5 text-xs text-gray-800 leading-relaxed focus:outline-none focus:border-[#EE7816] transition disabled:bg-gray-50 disabled:text-gray-500">{{ $savedCatatan }}</textarea>
                </div>
            </div>

            <!-- Card 3: Action Button -->
            <div class="bg-[#DFE2E6] rounded-2xl p-5 space-y-3">
                @if ($isLocked)
                    <div class="w-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold py-3 rounded-xl text-center">
                        Penilaian Telah Dikirim
                    </div>
                    <p class="text-[11px] text-gray-600 leading-relaxed pt-0.5">
                        Penilaian Anda sudah tersimpan dan tidak dapat diubah lagi.
                    </p>
                @else
                    <button type="submit"
                            id="btn-submit"
                            @disabled(! $isCompleteInit)
                            class="w-full {{ $isCompleteInit ? 'bg-[#16A34A] hover:bg-[#15803d] text-white cursor-pointer' : 'bg-[#C7C9C5] text-gray-500 cursor-not-allowed' }} text-xs sm:text-sm font-semibold py-3 rounded-xl transition shadow-2xs">
                        Simpan Penilaian
                    </button>

                    <p id="action-hint" class="text-[11px] text-gray-500 leading-relaxed pt-0.5">
                        {{ $isCompleteInit ? 'Semua skor lengkap. Pastikan keputusan sidang sudah dipilih sebelum menyimpan.' : 'Lengkapi seluruh skor kriteria untuk mengaktifkan tombol simpan penilaian.' }}
                    </p>
                @endif
            </div>

        </div>
    @if ($isLocked)
    </div>
    @else
    </form>
    @endif
    @endif

    <!-- Rekap Dewan Penguji -->
    <section class="bg-white border border-gray-200 rounded-2xl p-6 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-gray-900">Rekap Dewan Penguji</h2>
                <p class="text-xs text-gray-500 mt-0.5">Status kelengkapan dan nilai dari seluruh anggota dewan penguji.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $rekap['lengkap'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    {{ $rekap['lengkap'] ? 'Lengkap' : 'Belum lengkap' }}
                </span>

                @if ($rekap['lengkap'])
                    <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold bg-[#DFE2E6] text-gray-900">
                        Nilai akhir {{ number_format($rekap['nilai_akhir'], 2) }} &bull; {{ ucfirst($rekap['keputusan']) }}
                    </span>
                @endif
            </div>
        </div>

        @include('components.rekap-sidang')
    </section>

@endisset

</div>

@if (! isset($pengajuans) && ! $isLocked)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('.skor-input');
    const summaryCount = document.getElementById('summary-count');
    const summaryPercent = document.getElementById('summary-percent');
    const summaryBar = document.getElementById('summary-bar');
    const subtotalVal = document.getElementById('subtotal-val');
    const finalVal = document.getElementById('final-val');
    const subtotalDesc = document.getElementById('subtotal-desc');
    const btnSubmit = document.getElementById('btn-submit');
    const actionHint = document.getElementById('action-hint');
    const leftFooterNotice = document.getElementById('left-footer-notice');

    function formatIndo(num) {
        return num.toFixed(2).replace('.', ',');
    }

    function updateCalculation() {
        let filledCount = 0;
        let filledWeight = 0;
        let subtotal = 0;
        let missingNames = [];

        inputs.forEach((input) => {
            const idx = input.dataset.index;
            const weight = parseFloat(input.dataset.weight);
            const name = input.dataset.name;
            const box = input.closest('.skor-box');
            const hint = box.parentElement.querySelector('.skor-hint');
            const calcText = document.getElementById(`calc-text-${idx}`);
            const calcVal = document.getElementById(`calc-val-${idx}`);

            let raw = input.value.trim();

            if (raw !== '') {
                let score = parseFloat(raw);
                if (score < 0) { score = 0; input.value = 0; }
                if (score > 100) { score = 100; input.value = 100; }

                const weightedScore = (score * weight) / 100;
                filledCount++;
                filledWeight += weight;
                subtotal += weightedScore;

                box.classList.remove('border-[#EE7816]');
                box.classList.add('border-gray-300');
                hint.textContent = 'Rentang 0–100';
                hint.classList.remove('text-[#EE7816]');
                hint.classList.add('text-gray-400');

                calcText.textContent = `${score} × ${weight}%`;
                calcVal.textContent = formatIndo(weightedScore);
                calcVal.classList.remove('text-gray-400');
                calcVal.classList.add('text-gray-900');
            } else {
                missingNames.push(name);

                box.classList.remove('border-gray-300');
                box.classList.add('border-[#EE7816]');
                hint.textContent = 'Belum diisi';
                hint.classList.remove('text-gray-400');
                hint.classList.add('text-[#EE7816]');

                calcText.textContent = `Belum diisi × ${weight}%`;
                calcVal.textContent = '—';
                calcVal.classList.remove('text-gray-900');
                calcVal.classList.add('text-gray-400');
            }
        });

        summaryCount.textContent = `${filledCount} dari ${inputs.length} kriteria terisi`;
        summaryPercent.textContent = `${filledWeight}%`;
        summaryBar.style.width = `${Math.min(100, filledWeight)}%`;
        subtotalVal.textContent = formatIndo(subtotal);

        if (filledCount === inputs.length && inputs.length > 0) {
            finalVal.textContent = formatIndo(subtotal);
            finalVal.classList.remove('text-gray-500', 'text-sm');
            finalVal.classList.add('text-[#EE7816]', 'text-base');
            subtotalDesc.textContent = 'Semua kriteria telah diisi (100%). Penilaian siap dikirim.';

            btnSubmit.disabled = false;
            btnSubmit.className = 'w-full bg-[#16A34A] hover:bg-[#15803d] text-white text-xs sm:text-sm font-semibold py-3 rounded-xl transition shadow-2xs cursor-pointer';
            actionHint.textContent = 'Semua skor lengkap. Pastikan keputusan sidang sudah dipilih sebelum menyimpan.';
            leftFooterNotice.textContent = 'Semua kriteria telah dilengkapi. Silakan tentukan keputusan dan tinjau ringkasan.';
        } else {
            finalVal.textContent = '—';
            finalVal.classList.remove('text-[#EE7816]', 'text-base');
            finalVal.classList.add('text-gray-500', 'text-sm');
            subtotalDesc.textContent = `Bobot terisi ${filledWeight}% dari total 100%. Nilai akhir akan muncul setelah semua skor diisi.`;

            const remaining = inputs.length - filledCount;
            btnSubmit.disabled = true;
            btnSubmit.className = 'w-full bg-[#C7C9C5] text-gray-500 text-xs sm:text-sm font-semibold py-3 rounded-xl transition cursor-not-allowed';
            actionHint.textContent = `Lengkapi ${remaining} skor lagi untuk mengaktifkan tombol simpan penilaian.`;
            leftFooterNotice.textContent = `Lengkapi skor ${missingNames.join(', ')} untuk mengirim penilaian.`;
        }
    }

    inputs.forEach(input => {
        input.addEventListener('input', updateCalculation);
    });
});
</script>
@endif
@endsection