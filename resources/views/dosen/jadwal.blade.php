@extends('layouts.dosen')

@section('content')
@php
    $currentDosenName = auth()->user()->name ?? 'Mera Kartika Delimayanti, S.Si., M.T., Ph.D.';

    // Fallback dummy invites sebelum endpoint BE di-merge
    $daftarInvite = collect($invites ?? [
        [
            'id' => 101,
            'hari' => 'Senin',
            'tanggal' => '07 Des 2026',
            'waktu' => '10:00 - 11:30 WIB',
            'ruang' => 'Ruang Sidang 2 (Gedung A Lt. 3)',
            'mahasiswa' => 'Dimas Saputra',
            'nim' => '2207411034',
            'judul' => 'Optimasi Klasifikasi Citra Medis Menggunakan Transfer Learning EfficientNet',
            'jenis' => 'Seminar Proposal',
            'posisi' => 'Penguji 2',
            'penguji' => [
                'Penguji 1' => ['nama' => 'Dr. Anita Hidayati, S.Kom., M.Kom.', 'status' => 'Diterima'],
                'Penguji 2' => ['nama' => 'Mera Kartika Delimayanti, S.Si., M.T., Ph.D.', 'status' => 'Menunggu'],
                'Penguji 3' => ['nama' => 'Bambang Warsuta, S.Kom., M.T.I.', 'status' => 'Diterima'],
            ],
        ],
        [
            'id' => 102,
            'hari' => 'Selasa',
            'tanggal' => '08 Des 2026',
            'waktu' => '13:30 - 15:00 WIB',
            'ruang' => 'Ruang Sidang 1 (Gedung A Lt. 3)',
            'mahasiswa' => 'Salsabila Rahma',
            'nim' => '2207411058',
            'judul' => 'Perancangan Sistem Informasi Manajemen Aset Kampus Berbasis QR Code',
            'jenis' => 'Sidang Skripsi',
            'posisi' => 'Penguji 1',
            'penguji' => [
                'Penguji 1' => ['nama' => 'Mera Kartika Delimayanti, S.Si., M.T., Ph.D.', 'status' => 'Menunggu'],
                'Penguji 2' => ['nama' => 'Dr. Hata Maulana, S.Si., M.T.', 'status' => 'Menunggu'],
                'Penguji 3' => ['nama' => 'Dewi Anggraini, S.Kom., M.Kom.', 'status' => 'Diterima'],
            ],
        ],
    ]);

    // Fallback dummy jadwal aktif (otomatis terfilter hanya yang melibatkan dosen login)
    $rawJadwal = collect($jadwals ?? [
        [
            'hari' => 'Kamis',
            'tanggal' => '26 Nov 2026',
            'waktu' => '09:00 - 10:30 WIB',
            'ruang' => 'Ruang Sidang 1 (Gedung A Lt. 3)',
            'mahasiswa' => 'Asfar Azuria',
            'nim' => '2207411001',
            'judul' => 'Sistem Manajemen Sidang Skripsi Berbasis Web',
            'jenis' => 'Sidang Skripsi',
            'peran' => 'Pembimbing',
            'pembimbing' => 'Mera Kartika Delimayanti, S.Si., M.T., Ph.D.',
        ],
        [
            'hari' => 'Jumat',
            'tanggal' => '27 Nov 2026',
            'waktu' => '13:30 - 15:00 WIB',
            'ruang' => 'Ruang Sidang 2 (Gedung A Lt. 3)',
            'mahasiswa' => 'Hendra Wijaya',
            'nim' => '2207411077',
            'judul' => 'Penerapan IoT untuk Monitoring Kualitas Air Kolam Bioflok',
            'jenis' => 'Seminar Proposal',
            'peran' => 'Penguji 1',
            'penguji' => [
                'Penguji 1' => ['nama' => 'Mera Kartika Delimayanti, S.Si., M.T., Ph.D.', 'status' => 'Diterima'],
                'Penguji 2' => ['nama' => 'Dr. Anita Hidayati, S.Kom., M.Kom.', 'status' => 'Diterima'],
                'Penguji 3' => ['nama' => 'Dewi Anggraini, S.Kom., M.Kom.', 'status' => 'Diterima'],
            ],
        ],
        [
            'hari' => 'Selasa',
            'tanggal' => '01 Des 2026',
            'waktu' => '09:00 - 10:30 WIB',
            'ruang' => 'Ruang Sidang 3 (Gedung B Lt. 2)',
            'mahasiswa' => 'Rizky Pratama',
            'nim' => '2207411045',
            'judul' => 'Deteksi Dini Penyakit Tanaman Padi Menggunakan Convolutional Neural Network',
            'jenis' => 'Sidang Skripsi',
            'peran' => 'Penguji 2',
            'penguji' => [
                'Penguji 1' => ['nama' => 'Dr. Hata Maulana, S.Si., M.T.', 'status' => 'Diterima'],
                'Penguji 2' => ['nama' => 'Mera Kartika Delimayanti, S.Si., M.T., Ph.D.', 'status' => 'Diterima'],
                'Penguji 3' => ['nama' => 'Bambang Warsuta, S.Kom., M.T.I.', 'status' => 'Diterima'],
            ],
        ],
        [
            'hari' => 'Kamis',
            'tanggal' => '03 Des 2026',
            'waktu' => '13:00 - 14:30 WIB',
            'ruang' => 'Ruang Sidang 1 (Gedung A Lt. 3)',
            'mahasiswa' => 'Nabila Putri',
            'nim' => '2207411089',
            'judul' => 'Analisis Sentimen Ulasan Pengguna Aplikasi Transportasi Publik Menggunakan IndoBERT',
            'jenis' => 'Sidang Skripsi',
            'peran' => 'Penguji',
            'penguji' => [
                'Penguji 1' => ['nama' => 'Dr. Anita Hidayati, S.Kom., M.Kom.', 'status' => 'Diterima'],
                'Penguji 2' => ['nama' => 'Dr. Hata Maulana, S.Si., M.T.', 'status' => 'Diterima'],
                'Penguji 3' => ['nama' => 'Bambang Warsuta, S.Kom., M.T.I.', 'status' => 'Diterima'],
            ],
        ],
    ]);

    // Filter: hanya simpan jadwal yang benar-benar melibatkan dosen yang sedang login
    $daftarJadwal = $rawJadwal->filter(function ($jadwal) use ($currentDosenName) {
        if (isset($jadwal['is_me'])) {
            return (bool) $jadwal['is_me'];
        }

        $isPenguji = str_starts_with($jadwal['peran'], 'Penguji');
        if (!$isPenguji) {
            return ($jadwal['pembimbing'] ?? $currentDosenName) === $currentDosenName;
        }

        $daftarPenguji = $jadwal['penguji'] ?? [
            'Penguji 1' => ['nama' => $jadwal['penguji_1'] ?? '-'],
            'Penguji 2' => ['nama' => $jadwal['penguji_2'] ?? '-'],
            'Penguji 3' => ['nama' => $jadwal['penguji_3'] ?? '-'],
        ];

        return collect($daftarPenguji)->contains(function ($info) use ($currentDosenName) {
            $nama = is_array($info) ? ($info['nama'] ?? '') : $info;
            return $nama === $currentDosenName;
        });
    });
@endphp

<div class="mt-2 space-y-6">

    <!-- Flash Message -->
    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 text-xs font-medium px-4 py-3 rounded-xl">
            {{ session('success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="bg-[#DFE2E6] rounded-2xl px-6 py-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-bold text-gray-900">Jadwal Sidang & Seminar</h1>
            <p class="text-xs sm:text-sm text-gray-700 mt-1">Konfirmasi undangan menguji dan kelola jadwal pendampingan maupun pengujian sidang.</p>
        </div>
        <a href="{{ route('dosen.detail-penilaian') }}"
            class="bg-black hover:bg-gray-800 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition shrink-0 text-center">
            Buka Form Penilaian Sidang
        </a>
    </div>

    <!-- PANEL UNDANGAN MENGUJI (INVITE DARI ADMIN) -->
    <div id="invite-section" class="{{ $daftarInvite->isEmpty() ? 'hidden' : '' }} bg-[#FFF6EE] border border-[#F59E0B] rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#EE7816] text-white text-xs font-bold" id="invite-count-badge">
                    {{ $daftarInvite->count() }}
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-900">Undangan Menguji Baru (Perlu Konfirmasi)</h2>
                    <p class="text-[11px] text-gray-600">Admin menjadwalkan Anda sebagai dosen penguji. Terima undangan agar masuk ke jadwal aktif Anda.</p>
                </div>
            </div>
        </div>

        <div id="invite-list" class="space-y-3">
            @foreach($daftarInvite as $invite)
                @php
                    $inviteAction = Route::has('dosen.jadwal.invite.respond')
                        ? route('dosen.jadwal.invite.respond', $invite['id'])
                        : '#';
                @endphp
                <div class="invite-card bg-white border border-amber-200 rounded-2xl p-4 sm:p-5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                    data-invite-id="{{ $invite['id'] }}"
                    data-hari="{{ $invite['hari'] }}"
                    data-tanggal="{{ $invite['tanggal'] }}"
                    data-waktu="{{ $invite['waktu'] }}"
                    data-ruang="{{ $invite['ruang'] }}"
                    data-mahasiswa="{{ $invite['mahasiswa'] }}"
                    data-nim="{{ $invite['nim'] }}"
                    data-judul="{{ $invite['judul'] }}"
                    data-jenis="{{ $invite['jenis'] }}"
                    data-posisi="{{ $invite['posisi'] }}">

                    <div class="flex flex-col sm:flex-row sm:items-start gap-4 flex-1">
                        <!-- Tanggal & Jam -->
                        <div class="bg-[#FDF2E9] border border-[#F59E0B] rounded-xl px-4 py-3 text-center sm:w-36 shrink-0">
                            <p class="text-[11px] font-semibold text-[#EE7816] uppercase">{{ $invite['hari'] }}</p>
                            <p class="text-sm font-bold text-gray-900 mt-0.5">{{ $invite['tanggal'] }}</p>
                            <p class="text-[11px] text-gray-600 mt-0.5">{{ $invite['waktu'] }}</p>
                        </div>

                        <!-- Detail Undangan & 3 Penguji -->
                        <div class="space-y-1.5 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="bg-amber-100 text-amber-800 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                    Undangan &bull; {{ $invite['jenis'] }}
                                </span>
                                <span class="bg-blue-100 text-blue-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                    {{ $invite['posisi'] }}
                                </span>
                            </div>
                            <h3 class="text-sm font-bold text-gray-900">
                                {{ $invite['mahasiswa'] }} <span class="font-normal text-gray-500">({{ $invite['nim'] }})</span>
                            </h3>
                            <p class="text-xs text-gray-600">{{ $invite['judul'] }}</p>
                            <p class="text-xs font-medium text-gray-700">Lokasi: {{ $invite['ruang'] }}</p>

                            <!-- Dewan 3 Penguji (Tampil untuk Sempro maupun Sidang Skripsi) -->
                            <div class="pt-2 mt-2 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                @foreach(($invite['penguji'] ?? []) as $posisi => $infoPenguji)
                                    @php
                                        $namaP = is_array($infoPenguji) ? ($infoPenguji['nama'] ?? '-') : $infoPenguji;
                                        $statusP = is_array($infoPenguji) ? ($infoPenguji['status'] ?? 'Menunggu') : 'Menunggu';
                                        $isMe = $namaP === $currentDosenName || $invite['posisi'] === $posisi;
                                    @endphp
                                    <div class="rounded-lg px-2.5 py-1.5 border {{ $isMe ? 'border-blue-300 bg-blue-50/70' : 'border-gray-200 bg-gray-50' }}">
                                        <div class="flex items-center justify-between gap-1">
                                            <p class="text-[10px] font-semibold {{ $isMe ? 'text-blue-700' : 'text-gray-500' }} uppercase">
                                                {{ $posisi }} {{ $isMe ? '(Anda)' : '' }}
                                            </p>
                                            <span class="text-[9px] font-semibold px-1.5 py-0.2 rounded {{ $statusP === 'Diterima' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $statusP }}
                                            </span>
                                        </div>
                                        <p class="text-xs font-medium text-gray-800 truncate mt-0.5" title="{{ $namaP }}">
                                            {{ $namaP }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Terima / Tolak -->
                    <form action="{{ $inviteAction }}" method="POST" class="invite-action-form flex sm:flex-col lg:flex-row items-center justify-end gap-2 shrink-0">
                        @csrf
                        <input type="hidden" name="keputusan" value="">
                        <button type="button" data-decision="reject"
                            class="btn-invite-respond w-full sm:w-auto border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold px-4 py-2.5 rounded-xl transition cursor-pointer">
                            Tolak
                        </button>
                        <button type="button" data-decision="accept"
                            class="btn-invite-respond w-full sm:w-auto bg-[#16A34A] hover:bg-[#15803d] text-white text-xs font-semibold px-5 py-2.5 rounded-xl transition shadow-2xs cursor-pointer">
                            Terima Undangan
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Filter Peran Dosen (Peran -> Semua Penguji / Seminar Proposal / Sidang Skripsi) -->
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2">
            <label for="peran-select" class="text-xs font-medium text-gray-600">Peran Anda:</label>
            <div class="relative">
                <select id="peran-select"
                    class="appearance-none bg-[#EE7816] text-white text-xs font-semibold pl-4 pr-9 py-2 rounded-xl shadow-2xs cursor-pointer focus:outline-none">
                    <option value="all" class="bg-white text-gray-800">Semua Jadwal</option>
                    <option value="Pembimbing" class="bg-white text-gray-800">Dosen Pembimbing</option>
                    <option value="Penguji" class="bg-white text-gray-800">Dosen Penguji</option>
                </select>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-white pointer-events-none absolute right-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>

        <!-- Sub-filter Jenis Sidang (Muncul saat "Dosen Penguji" dipilih) -->
        <div id="penguji-jenis-filter" class="hidden flex-wrap items-center gap-1.5 pl-1 border-l border-gray-300">
            <span class="text-[11px] text-gray-500 ml-2 mr-1">Jenis:</span>
            <button type="button" data-jenis="all" class="jenis-btn bg-gray-900 text-white text-[11px] font-semibold px-3 py-1 rounded-lg transition cursor-pointer">
                Semua Penguji
            </button>
            <button type="button" data-jenis="sempro" class="jenis-btn bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-[11px] font-medium px-3 py-1 rounded-lg transition cursor-pointer">
                Seminar Proposal
            </button>
            <button type="button" data-jenis="skripsi" class="jenis-btn bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-[11px] font-medium px-3 py-1 rounded-lg transition cursor-pointer">
                Sidang Skripsi
            </button>
        </div>
    </div>

    <!-- Daftar Kartu Jadwal Aktif (Hanya milik dosen yang sedang login) -->
    <div id="jadwal-container" class="bg-[#DFE2E6] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
        @foreach($daftarJadwal as $jadwal)
            @php
                $isPenguji = str_starts_with($jadwal['peran'], 'Penguji');
                $kategoriPeran = $isPenguji ? 'Penguji' : 'Pembimbing';
                $isSidangSkripsi = in_array(strtolower($jadwal['jenis']), ['sidang skripsi', 'sidang akhir']);
                $jenisKey = $isSidangSkripsi ? 'skripsi' : 'sempro';

                $daftarPenguji = $jadwal['penguji'] ?? [
                    'Penguji 1' => ['nama' => $jadwal['penguji_1'] ?? '-', 'status' => 'Diterima'],
                    'Penguji 2' => ['nama' => $jadwal['penguji_2'] ?? '-', 'status' => 'Diterima'],
                    'Penguji 3' => ['nama' => $jadwal['penguji_3'] ?? '-', 'status' => 'Diterima'],
                ];
            @endphp

            <div class="jadwal-card bg-white rounded-2xl p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                data-role="{{ $kategoriPeran }}"
                data-jenis="{{ $jenisKey }}">
                <div class="flex flex-col sm:flex-row {{ $isPenguji ? 'sm:items-start' : 'sm:items-center' }} gap-4 flex-1">
                    <!-- Kotak Tanggal -->
                    <div class="bg-[#FDF2E9] border border-[#F59E0B] rounded-xl px-4 py-3 text-center sm:w-36 shrink-0">
                        <p class="text-[11px] font-semibold text-[#EE7816] uppercase">{{ $jadwal['hari'] }}</p>
                        <p class="text-sm font-bold text-gray-900 mt-0.5">{{ $jadwal['tanggal'] }}</p>
                        <p class="text-[11px] text-gray-600 mt-0.5">{{ $jadwal['waktu'] }}</p>
                    </div>

                    <!-- Detail Mahasiswa & Ruangan -->
                    <div class="space-y-1 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="bg-gray-100 text-gray-800 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                {{ $jadwal['jenis'] }}
                            </span>
                            <span class="{{ $kategoriPeran === 'Pembimbing' ? 'bg-[#FDE4CE] text-[#EE7816]' : 'bg-blue-100 text-blue-700' }} text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                {{ $jadwal['peran'] }}
                            </span>
                        </div>
                        <h3 class="text-sm font-bold text-gray-900">
                            {{ $jadwal['mahasiswa'] }} <span class="font-normal text-gray-500">({{ $jadwal['nim'] }})</span>
                        </h3>
                        <p class="text-xs text-gray-600">{{ $jadwal['judul'] }}</p>
                        <p class="text-xs font-medium text-gray-700 pt-0.5">Lokasi: {{ $jadwal['ruang'] }}</p>

                        <!-- Dewan Penguji 3 Dosen (Tampil di SEMUA kartu Penguji: Sempro & Sidang Skripsi) -->
                        @if($isPenguji)
                            <div class="pt-2.5 mt-2 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                @foreach($daftarPenguji as $posisi => $infoPenguji)
                                    @php
                                        $namaP = is_array($infoPenguji) ? ($infoPenguji['nama'] ?? '-') : $infoPenguji;
                                        $statusP = is_array($infoPenguji) ? ($infoPenguji['status'] ?? 'Diterima') : 'Diterima';
                                        $isMe = $namaP === $currentDosenName;
                                    @endphp
                                    <div class="rounded-lg px-2.5 py-1.5 border {{ $isMe ? 'border-blue-300 bg-blue-50/70' : 'border-gray-200 bg-gray-50' }}">
                                        <div class="flex items-center justify-between gap-1">
                                            <p class="text-[10px] font-semibold {{ $isMe ? 'text-blue-700' : 'text-gray-500' }} uppercase">
                                                {{ $posisi }} {{ $isMe ? '(Anda)' : '' }}
                                            </p>
                                            <span class="text-[9px] font-semibold px-1.5 py-0.2 rounded {{ $statusP === 'Diterima' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $statusP }}
                                            </span>
                                        </div>
                                        <p class="text-xs font-medium text-gray-800 truncate mt-0.5" title="{{ $namaP }}">
                                            {{ $namaP }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-end shrink-0">
                    <a href="{{ isset($jadwal['id_pengajuan']) ? route('dosen.detail-penilaian', $jadwal['id_pengajuan']) : route('dosen.detail-penilaian') }}"
                        class="bg-[#EE7816] hover:bg-[#d9690d] text-white text-xs font-semibold px-5 py-2.5 rounded-xl transition">
                        Input Nilai
                    </a>
                </div>
            </div>
        @endforeach

        <div id="jadwal-empty" class="{{ $daftarJadwal->isEmpty() ? '' : 'hidden' }} bg-white rounded-2xl p-8 text-center text-xs text-gray-500">
            Tidak ada jadwal sidang untuk filter peran yang dipilih.
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const peranSelect = document.getElementById('peran-select');
    const jenisFilterBox = document.getElementById('penguji-jenis-filter');
    const jenisBtns = document.querySelectorAll('.jenis-btn');
    const emptyState = document.getElementById('jadwal-empty');
    const jadwalContainer = document.getElementById('jadwal-container');
    const inviteSection = document.getElementById('invite-section');
    const inviteCountBadge = document.getElementById('invite-count-badge');

    let selectedRole = 'all';
    let selectedJenis = 'all';

    function resetJenisUI() {
        selectedJenis = 'all';
        jenisBtns.forEach(b => {
            b.className = b.dataset.jenis === 'all'
                ? 'jenis-btn bg-gray-900 text-white text-[11px] font-semibold px-3 py-1 rounded-lg transition cursor-pointer'
                : 'jenis-btn bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-[11px] font-medium px-3 py-1 rounded-lg transition cursor-pointer';
        });
    }

    function applyFilter() {
        const cards = document.querySelectorAll('.jadwal-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const matchRole = selectedRole === 'all' || card.dataset.role === selectedRole;
            const matchJenis = selectedRole !== 'Penguji' || selectedJenis === 'all' || card.dataset.jenis === selectedJenis;

            const isVisible = matchRole && matchJenis;
            card.classList.toggle('hidden', !isVisible);
            if (isVisible) visibleCount++;
        });

        emptyState.classList.toggle('hidden', visibleCount > 0);
    }

    peranSelect.addEventListener('change', () => {
        selectedRole = peranSelect.value;

        if (selectedRole === 'Penguji') {
            jenisFilterBox.classList.remove('hidden');
            jenisFilterBox.classList.add('flex');
        } else {
            jenisFilterBox.classList.add('hidden');
            jenisFilterBox.classList.remove('flex');
            resetJenisUI();
        }

        applyFilter();
    });

    jenisBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            selectedJenis = btn.dataset.jenis;

            jenisBtns.forEach(b => {
                b.className = 'jenis-btn bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-[11px] font-medium px-3 py-1 rounded-lg transition cursor-pointer';
            });
            btn.className = 'jenis-btn bg-gray-900 text-white text-[11px] font-semibold px-3 py-1 rounded-lg transition cursor-pointer';

            applyFilter();
        });
    });

    // Handler tombol Terima / Tolak Undangan Menguji
    document.querySelectorAll('.btn-invite-respond').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = btn.closest('.invite-action-form');
            const inviteCard = btn.closest('.invite-card');
            const decision = btn.dataset.decision;

            if (decision === 'reject' && !confirm('Tolak undangan menguji sidang ini? Admin akan diminta memilih penguji pengganti.')) {
                return;
            }

            if (form.getAttribute('action') !== '#') {
                form.querySelector('input[name="keputusan"]').value = decision;
                form.submit();
                return;
            }

            if (decision === 'accept') {
                const jenisRaw = inviteCard.dataset.jenis || '';
                const jenisKey = jenisRaw.toLowerCase().includes('skripsi') ? 'skripsi' : 'sempro';
                const clonedBoxes = inviteCard.querySelector('.grid').outerHTML;

                const newCard = document.createElement('div');
                newCard.className = 'jadwal-card bg-white rounded-2xl p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4';
                newCard.dataset.role = 'Penguji';
                newCard.dataset.jenis = jenisKey;
                newCard.innerHTML = `
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4 flex-1">
                        <div class="bg-[#FDF2E9] border border-[#F59E0B] rounded-xl px-4 py-3 text-center sm:w-36 shrink-0">
                            <p class="text-[11px] font-semibold text-[#EE7816] uppercase">${inviteCard.dataset.hari}</p>
                            <p class="text-sm font-bold text-gray-900 mt-0.5">${inviteCard.dataset.tanggal}</p>
                            <p class="text-[11px] text-gray-600 mt-0.5">${inviteCard.dataset.waktu}</p>
                        </div>
                        <div class="space-y-1 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="bg-gray-100 text-gray-800 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">${jenisRaw}</span>
                                <span class="bg-blue-100 text-blue-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">${inviteCard.dataset.posisi}</span>
                                <span class="bg-green-100 text-green-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">Baru Diterima</span>
                            </div>
                            <h3 class="text-sm font-bold text-gray-900">${inviteCard.dataset.mahasiswa} <span class="font-normal text-gray-500">(${inviteCard.dataset.nim})</span></h3>
                            <p class="text-xs text-gray-600">${inviteCard.dataset.judul}</p>
                            <p class="text-xs font-medium text-gray-700 pt-0.5">Lokasi: ${inviteCard.dataset.ruang}</p>
                            ${clonedBoxes}
                        </div>
                    </div>
                    <div class="flex items-center justify-end shrink-0">
                        <a href="{{ route('dosen.detail-penilaian') }}" class="bg-[#EE7816] hover:bg-[#d9690d] text-white text-xs font-semibold px-5 py-2.5 rounded-xl transition">Input Nilai</a>
                    </div>
                `;
                jadwalContainer.insertBefore(newCard, emptyState);
            }

            inviteCard.remove();
            const remaining = document.querySelectorAll('.invite-card').length;
            inviteCountBadge.textContent = remaining;
            if (remaining === 0) {
                inviteSection.classList.add('hidden');
            }
            applyFilter();
        });
    });
});
</script>
@endsection