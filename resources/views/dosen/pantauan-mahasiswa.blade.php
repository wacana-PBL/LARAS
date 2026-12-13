@extends('layouts.dosen')

@section('title', 'Pantauan Mahasiswa Bimbingan — LARAS')

@section('content')
<div class="mt-2 space-y-6">

    <!-- Header Banner -->
    <div class="bg-[#DFE2E6] rounded-2xl px-6 py-5 shadow-sm">
        <h1 class="text-lg sm:text-xl font-bold text-gray-900">Pantauan Mahasiswa Bimbingan</h1>
        <p class="text-xs sm:text-sm text-gray-700 mt-1">Daftar mahasiswa yang berada di bawah bimbingan Anda.</p>
    </div>

    <!-- Filter & Search Bar -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="flex flex-col sm:flex-row sm:items-end gap-4 flex-1">
            <!-- Status Bimbingan Filter -->
            <div class="flex flex-wrap items-center gap-2 pb-0.5">
                <span class="text-xs text-gray-600 mr-1">Status Bimbingan:</span>
                <button type="button" data-filter="all" aria-pressed="true" class="status-filter-btn bg-[#EE7816] text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition cursor-pointer">
                    Semua
                </button>
                <button type="button" data-filter="Siap Sidang" aria-pressed="false" class="status-filter-btn bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-xs font-medium px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    Siap Sidang
                </button>
                <button type="button" data-filter="Dalam Bimbingan" aria-pressed="false" class="status-filter-btn bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-xs font-medium px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    Dalam Bimbingan
                </button>
            </div>
        </div>

        <!-- Search Input -->
        <div class="w-full lg:w-60">
            <div class="relative">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text" id="search-mahasiswa" aria-label="Cari mahasiswa" placeholder="Cari Mahasiswa..."
                    class="w-full bg-white border border-gray-300 rounded-xl pl-9 pr-4 py-2 text-xs text-gray-800 placeholder-gray-400 focus:outline-none focus:border-[#EE7816] transition">
            </div>
        </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT COLUMN (8 Cols): Daftar Mahasiswa -->
        <div class="lg:col-span-8 bg-[#DFE2E6] rounded-2xl p-5 sm:p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base sm:text-lg font-bold text-gray-900">Daftar Mahasiswa</h2>
                <span class="bg-[#EE7816] text-white text-[11px] font-semibold px-3.5 py-1 rounded-full">
                    {{ $ringkasan['total'] }} Mahasiswa
                </span>
            </div>

            <!-- Student Cards Container -->
            <div id="mahasiswa-list" class="space-y-4">

                @forelse ($mahasiswaBimbingan as $mahasiswa)
                    <div class="mahasiswa-card bg-white rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition"
                        data-name="{{ Str::lower($mahasiswa['nama'].' '.$mahasiswa['nim']) }}" data-title="{{ Str::lower($mahasiswa['judul']) }}" data-status="{{ $mahasiswa['status'] }}">
                        <div class="flex items-center gap-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-muted text-sm font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($mahasiswa['nama'], 0, 1)) }}</span>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">{{ $mahasiswa['nama'] }}</h3>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $mahasiswa['nim'] }} &bull; {{ $mahasiswa['judul'] }}</p>
                                <p class="text-[11px] text-gray-500 mt-0.5">{{ $mahasiswa['tahap'] }} &bull; {{ $mahasiswa['bimbingan_valid'] }}/{{ \App\Services\PersyaratanSkripsi::MINIMAL_KONSULTASI }} bimbingan valid</p>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0">
                            <span @class([
                                'status-pill text-[11px] font-semibold px-3 py-1 rounded-full',
                                'bg-[#FDE4CE] text-[#EE7816]' => $mahasiswa['status'] === 'Siap Sidang',
                                'bg-[#DFE2E6] text-gray-700' => $mahasiswa['status'] !== 'Siap Sidang',
                            ])>
                                {{ $mahasiswa['status'] }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl p-8 text-center">
                        <p class="text-xs font-medium text-gray-500">Belum ada mahasiswa bimbingan.</p>
                    </div>
                @endforelse

                <!-- Empty State (Hidden by default) -->
                <div id="empty-state" class="hidden bg-white rounded-2xl p-8 text-center">
                    <p class="text-xs font-medium text-gray-500">Tidak ada mahasiswa yang sesuai dengan filter atau pencarian.</p>
                </div>

            </div>
        </div>

        <!-- RIGHT COLUMN (4 Cols): Ringkasan Bimbingan -->
        <div class="lg:col-span-4 bg-[#DFE2E6] rounded-2xl p-5 sm:p-6 shadow-sm">
            <h2 class="text-base sm:text-lg font-bold text-gray-900">Ringkasan Bimbingan</h2>

            <div class="mt-4 space-y-2.5">
                <!-- Total Mahasiswa -->
                <div class="flex items-center justify-between px-4 py-3 rounded-xl">
                    <span class="text-xs sm:text-sm font-semibold text-gray-800">Total Mahasiswa</span>
                    <span class="text-sm sm:text-base font-bold text-gray-900">{{ $ringkasan['total'] }}</span>
                </div>

                <!-- Siap Sidang (Highlighted Box) -->
                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#FDF2E9] border border-[#F59E0B]">
                    <span class="text-xs sm:text-sm font-semibold text-[#EE7816]">Siap Sidang</span>
                    <span id="count-siap-sidang" class="text-sm sm:text-base font-bold text-[#EE7816]">{{ $ringkasan['siap_sidang'] }}</span>
                </div>

                <!-- Logbook menunggu ACC -->
                <div class="flex items-center justify-between px-4 py-3 rounded-xl">
                    <span class="text-xs sm:text-sm font-semibold text-gray-800">Logbook Menunggu ACC</span>
                    <span class="text-sm sm:text-base font-bold text-gray-900">{{ $ringkasan['menunggu_acc'] }}</span>
                </div>
            </div>

            <p class="text-[11px] text-gray-500 mt-4 leading-relaxed">
                *<strong class="font-semibold text-gray-700">Siap Sidang</strong> berarti berita acara sempro lulus, minimal 13 bimbingan valid, dan pembimbing sudah menerima penugasan.
            </p>
        </div>

    </div>

</div>

<!-- Interactive Filter Script -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('search-mahasiswa');
    const filterBtns = document.querySelectorAll('.status-filter-btn');
    const cards = document.querySelectorAll('.mahasiswa-card');
    const emptyState = document.getElementById('empty-state');
    let activeStatus = 'all';

    function filterCards() {
        const keyword = searchInput.value.toLowerCase().trim();
        let visibleCount = 0;

        cards.forEach(card => {
            const name = card.dataset.name;
            const title = card.dataset.title;
            const status = card.dataset.status;

            const matchSearch = name.includes(keyword) || title.includes(keyword);
            const matchStatus = activeStatus === 'all' || status === activeStatus;

            if (matchSearch && matchStatus) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        emptyState.classList.toggle('hidden', visibleCount > 0 || cards.length === 0);
    }

    searchInput.addEventListener('input', filterCards);

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            activeStatus = btn.dataset.filter;

            filterBtns.forEach(b => {
                b.className = 'status-filter-btn bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-xs font-medium px-3.5 py-1.5 rounded-lg transition cursor-pointer';
                b.setAttribute('aria-pressed', 'false');
            });
            btn.className = 'status-filter-btn bg-[#EE7816] text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition cursor-pointer';
            btn.setAttribute('aria-pressed', 'true');

            filterCards();
        });
    });
});
</script>
@endsection
