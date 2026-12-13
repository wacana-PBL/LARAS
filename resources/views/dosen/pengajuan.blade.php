@extends('layouts.dosen')

@section('title', 'Pengajuan — LARAS')

@section('content')
    @php
        $total = $plots->count();
        $menunggu = $plots->where('status_plotting', 'pending')->count();
        $diterima = $plots->where('status_plotting', 'diterima')->count();
        $statusOrder = ['pending' => 0, 'diterima' => 1, 'ditolak' => 2];
        $sortedPlots = $plots->sortBy([
            fn ($plot) => $statusOrder[$plot->status_plotting] ?? 9,
            fn ($plot) => -$plot->id,
        ])->values();
        $statusPengajuan = [
            'pending' => 'Menunggu verifikasi admin',
            'approved' => 'Disetujui admin',
            'rejected' => 'Ditolak admin',
        ];
    @endphp

    <div class="mt-2 space-y-6">

        <!-- Header Banner -->
        <div class="bg-[#DFE2E6] rounded-2xl px-6 py-5 shadow-sm">
            <h1 class="text-lg sm:text-xl font-bold text-gray-900">Pengajuan Mahasiswa</h1>
            <p class="text-xs sm:text-sm text-gray-700 mt-1">Pengajuan yang ditugaskan kepada Anda sebagai pembimbing atau penguji.</p>
        </div>

        @if (session('success'))
            <p class="rounded-xl border border-green-200 bg-green-50 px-5 py-3 text-sm text-green-800" role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-[#DFE2E6] rounded-2xl p-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600">Total Penugasan</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $total }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-white text-gray-800 font-bold text-sm flex items-center justify-center">{{ str_pad((string) $total, 2, '0', STR_PAD_LEFT) }}</span>
            </div>

            <div class="bg-[#FDF2E9] border border-[#F59E0B] rounded-2xl p-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-[#EE7816]">Perlu Keputusan Anda</p>
                    <p class="text-2xl font-bold text-[#EE7816] mt-1">{{ $menunggu }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#EE7816] text-white font-bold text-sm flex items-center justify-center">!</span>
            </div>

            <div class="bg-[#DFE2E6] rounded-2xl p-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600">Sudah Diterima</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $diterima }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-white text-green-600 font-bold text-sm flex items-center justify-center">✓</span>
            </div>
        </div>

        <!-- Daftar Pengajuan -->
        <div class="bg-[#DFE2E6] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base sm:text-lg font-bold text-gray-900">Daftar Penugasan ({{ $total }})</h2>
                <span class="bg-[#EE7816] text-white text-[11px] font-semibold px-3.5 py-1 rounded-full">{{ $dosen->nama_dosen }}</span>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter jenis pengajuan">
                    <button type="button" data-dosen-plot-jenis="all"
                            class="cursor-pointer rounded-lg bg-[#EE7816] px-3.5 py-1.5 text-xs font-semibold text-white transition">
                        Semua
                    </button>
                    <button type="button" data-dosen-plot-jenis="bimbingan"
                            class="cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 transition hover:border-[#EE7816]">
                        Pembimbing / Bimbingan
                    </button>
                    <button type="button" data-dosen-plot-jenis="seminar proposal"
                            class="cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 transition hover:border-[#EE7816]">
                        Seminar Proposal
                    </button>
                    <button type="button" data-dosen-plot-jenis="sidang skripsi"
                            class="cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 transition hover:border-[#EE7816]">
                        Sidang Skripsi
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="flex items-center gap-2 text-xs font-medium text-gray-700">
                        <span>Status:</span>
                        <select id="dosen-plot-status" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-800">
                            <option value="all">Semua Status</option>
                            <option value="pending">Perlu Keputusan</option>
                            <option value="diterima">Diterima</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </label>

                    <label class="flex items-center gap-2 text-xs font-medium text-gray-700">
                        <span>Urutkan:</span>
                        <select id="dosen-plot-sort" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-800">
                            <option value="prioritas">Perlu Keputusan Dulu</option>
                            <option value="terbaru">Terbaru</option>
                            <option value="terlama">Terlama</option>
                            <option value="nama-asc">Nama Mahasiswa A–Z</option>
                        </select>
                    </label>
                </div>
            </div>

            <nav id="dosen-pengajuan-pagination" hidden class="flex-col items-center justify-between gap-4 rounded-lg border border-line bg-white px-5 py-4 sm:flex-row" aria-label="Navigasi halaman"></nav>

            <div id="dosen-pengajuan-list"
                 class="scroll-fade space-y-4 overflow-x-hidden overflow-y-auto overscroll-contain [contain:paint] px-1 pt-1 pb-1 sm:pb-12 sm:max-h-[calc(100vh_-_360px)]"
                 data-client-paginate data-per-page="5" data-label="penugasan" data-paginate-nav="#dosen-pengajuan-pagination">
            @forelse ($sortedPlots as $plot)
                @php
                    $pengajuan = $plot->pengajuan;
                    $mahasiswa = $pengajuan->mahasiswa;
                @endphp

                <div class="bg-white rounded-2xl p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                     data-paginate-item
                     data-plot-card
                     data-plot-status="{{ $plot->status_plotting }}"
                     data-plot-jenis="{{ strtolower($pengajuan->jenis_pengajuan ?? '') }}"
                     data-plot-priority="{{ $statusOrder[$plot->status_plotting] ?? 9 }}"
                     data-plot-id="{{ $plot->id }}"
                     data-plot-name="{{ strtolower($mahasiswa?->nama_mahasiswa ?? '') }}">
                    <div class="space-y-1.5 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="bg-[#FDE4CE] text-[#EE7816] text-[11px] font-semibold px-3 py-0.5 rounded-full">
                                {{ $roles[$plot->role] ?? ucfirst($plot->role) }}
                            </span>
                            <span class="text-[11px] text-gray-400">&bull; {{ ucfirst($pengajuan->jenis_pengajuan) }}</span>
                            <span class="text-[11px] text-gray-400">&bull; Diajukan {{ $pengajuan->created_at?->locale('id')->translatedFormat('d M Y') }}</span>
                        </div>

                        <h3 class="text-sm sm:text-base font-bold text-gray-900">{{ $pengajuan->judul_penelitian }}</h3>
                        <p class="text-xs text-gray-600">
                            Oleh: <strong class="font-semibold text-gray-800">{{ $mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}</strong>
                            ({{ $mahasiswa?->nim ?: 'NIM belum ada' }})
                        </p>
                        <p class="text-[11px] text-gray-500">{{ $statusPengajuan[$pengajuan->status_pengajuan] ?? ucfirst($pengajuan->status_pengajuan) }}</p>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        @if ($plot->status_plotting === 'pending')
                            <form method="POST" action="{{ route('dosen.pengajuan.keputusan', $plot->pengajuan) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_plotting" value="ditolak">
                                <button type="submit"
                                    class="bg-white border border-red-300 hover:bg-red-50 text-red-600 text-xs font-semibold px-4 py-2 rounded-xl transition cursor-pointer">
                                    Tolak
                                </button>
                            </form>
                            <form id="form-terima-plotting-{{ $plot->id }}" method="POST" action="{{ route('dosen.pengajuan.keputusan', $plot->pengajuan) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_plotting" value="diterima">
                                <button type="button"
                                    data-notif-open="notif-konfirmasi-terima-penugasan"
                                    data-notif-target="#form-terima-plotting-{{ $plot->id }}"
                                    data-notif-subject="{{ $mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }} — {{ $pengajuan->judul_penelitian }}"
                                    class="bg-[#EE7816] hover:bg-[#d9690d] text-white text-xs font-semibold px-5 py-2 rounded-xl transition cursor-pointer">
                                    Terima Penugasan
                                </button>
                            </form>
                        @elseif ($plot->status_plotting === 'diterima')
                            <span class="bg-green-100 text-green-700 text-xs font-semibold px-4 py-2 rounded-xl">Diterima ✓</span>
                        @else
                            <span class="bg-red-100 text-red-700 text-xs font-semibold px-4 py-2 rounded-xl">Ditolak</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-8 text-center">
                    <p class="text-sm font-medium text-gray-800">Belum ada pengajuan yang ditugaskan kepada Anda.</p>
                    <p class="text-xs text-gray-500 mt-1">Pengajuan muncul setelah admin menetapkan Anda sebagai pembimbing atau penguji pada menu Manajemen Data.</p>
                </div>
            @endforelse
                <p id="dosen-pengajuan-empty" hidden class="rounded-2xl bg-white p-8 text-center text-sm text-gray-500">Tidak ada penugasan yang cocok dengan filter ini.</p>
            </div>
        </div>

    </div>

    <x-notif-dialog id="notif-konfirmasi-terima-penugasan" title="Terima penugasan ini?" :actions="[
        ['label' => 'Batal', 'variant' => 'secondary'],
        ['label' => 'Ya, terima penugasan', 'act' => 'submit:dynamic'],
    ]">
        <p class="m-0">Penugasan untuk <strong data-notif-subject-target></strong> akan diterima.</p>
        <p class="m-0">Pastikan Anda siap menerima peran pembimbing/penguji ini.</p>
    </x-notif-dialog>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const list = document.getElementById('dosen-pengajuan-list');
                const statusSelect = document.getElementById('dosen-plot-status');
                const sortSelect = document.getElementById('dosen-plot-sort');
                const jenisButtons = document.querySelectorAll('[data-dosen-plot-jenis]');
                const emptyNotice = document.getElementById('dosen-pengajuan-empty');

                if (!list) {
                    return;
                }

                let activeJenis = 'all';

                const matchesJenis = (cardJenis, selectedJenis) => {
                    if (selectedJenis === 'all') {
                        return true;
                    }
                    if (selectedJenis === 'bimbingan') {
                        return cardJenis === 'pembimbing' || cardJenis === 'bimbingan';
                    }
                    if (selectedJenis === 'sidang skripsi') {
                        return cardJenis === 'sidang skripsi' || cardJenis === 'skripsi';
                    }
                    return cardJenis === selectedJenis;
                };

                const applyFilterAndSort = () => {
                    const cards = [...list.querySelectorAll('[data-plot-card]')];
                    const mode = sortSelect?.value || 'prioritas';
                    const selectedStatus = statusSelect?.value || 'all';

                    cards.sort((a, b) => {
                        if (mode === 'terbaru') {
                            return Number(b.dataset.plotId) - Number(a.dataset.plotId);
                        }
                        if (mode === 'terlama') {
                            return Number(a.dataset.plotId) - Number(b.dataset.plotId);
                        }
                        if (mode === 'nama-asc') {
                            return (a.dataset.plotName || '').localeCompare(b.dataset.plotName || '');
                        }
                        const priorityDiff = Number(a.dataset.plotPriority) - Number(b.dataset.plotPriority);
                        return priorityDiff !== 0 ? priorityDiff : Number(b.dataset.plotId) - Number(a.dataset.plotId);
                    });

                    let visibleCount = 0;
                    cards.forEach((card) => {
                        const statusMatches = selectedStatus === 'all' || card.dataset.plotStatus === selectedStatus;
                        const jenisMatches = matchesJenis(card.dataset.plotJenis || '', activeJenis);
                        const matches = statusMatches && jenisMatches;
                        card.dataset.filterHidden = matches ? 'false' : 'true';
                        if (matches) {
                            visibleCount += 1;
                        }
                        list.insertBefore(card, emptyNotice);
                    });

                    if (emptyNotice) {
                        emptyNotice.hidden = cards.length === 0 || visibleCount > 0;
                    }

                    list.dispatchEvent(new CustomEvent('paginate:refresh'));
                };

                jenisButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        activeJenis = button.dataset.dosenPlotJenis || 'all';
                        jenisButtons.forEach((btn) => {
                            const isActive = btn === button;
                            btn.className = isActive
                                ? 'cursor-pointer rounded-lg bg-[#EE7816] px-3.5 py-1.5 text-xs font-semibold text-white transition'
                                : 'cursor-pointer rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 transition hover:border-[#EE7816]';
                        });
                        applyFilterAndSort();
                    });
                });

                statusSelect?.addEventListener('change', applyFilterAndSort);
                sortSelect?.addEventListener('change', applyFilterAndSort);
            });
        </script>
    @endpush
@endsection
