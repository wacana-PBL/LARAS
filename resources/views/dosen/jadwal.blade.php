@extends('layouts.dosen')

@section('content')
    <div class="mt-2 space-y-6">

        <!-- Header Banner -->
        <div
            class="bg-[#DFE2E6] rounded-2xl px-6 py-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-gray-900">Jadwal Sidang & Seminar</h1>
                <p class="text-xs sm:text-sm text-gray-700 mt-1">Jadwal pengujian dan pendampingan sidang skripsi mahasiswa.
                </p>
            </div>
            <a href="{{ route('dosen.detail-penilaian') }}"
                class="bg-black hover:bg-gray-800 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition shrink-0 text-center">
                Buka Form Penilaian Sidang
            </a>
        </div>

        <!-- Filter Peran Dosen -->
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs text-gray-600 mr-1">Peran Anda:</span>
            <button type="button" data-role="all"
                class="role-filter bg-[#EE7816] text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition cursor-pointer">
                Semua Jadwal
            </button>
            <button type="button" data-role="Pembimbing"
                class="role-filter bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-xs font-medium px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                Dosen Pembimbing
            </button>
            <button type="button" data-role="Penguji"
                class="role-filter bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-xs font-medium px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                Dosen Penguji
            </button>
        </div>

        <!-- Tabel / Kartu Jadwal -->
        <div class="bg-[#DFE2E6] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            @php
                $dosen = $dosen ?? \App\Models\Dosen::where('id_pengguna', auth()->id())->first();
                $urlPenilaian = $urlPenilaian ?? collect();
                $daftarJadwal = ($jadwals ?? collect())->map(function ($j) use ($dosen, $urlPenilaian) {
                    $tgl = $j->tanggal_jadwal ? \Carbon\Carbon::parse($j->tanggal_jadwal)->locale('id') : null;
                    $plottingDosen = $j->pengajuan?->assignedRoles()
                        ->firstWhere('id_dosen', $dosen?->id);
                    $peran = ($plottingDosen && strtolower($plottingDosen->role) === 'pembimbing')
                        ? 'Pembimbing'
                        : 'Penguji';
                    $ruang = $j->ruangan
                        ? $j->ruangan->kode_ruangan . ($j->ruangan->nama_gedung ? ' (' . $j->ruangan->nama_gedung . ')' : '')
                        : ($j->lokasi_jadwal ?? '-');
                    $sudahDinilai = $dosen && $j->pengajuan?->Detail_penilaian?->where('id_dosen', $dosen->id)->isNotEmpty();

                    return [
                        'id_pengajuan' => $j->id_pengajuan,
                        'hari' => $tgl ? $tgl->translatedFormat('l') : '-',
                        'tanggal' => $tgl ? $tgl->translatedFormat('d M Y') : '-',
                        'waktu' => substr($j->waktu_mulai ?? '', 0, 5) . ' - ' . substr($j->waktu_selesai ?? '', 0, 5) . ' WIB',
                        'ruang' => $ruang,
                        'mahasiswa' => $j->pengajuan->mahasiswa->nama_mahasiswa ?? 'Mahasiswa',
                        'nim' => $j->pengajuan->mahasiswa->nim ?? '-',
                        'judul' => $j->pengajuan->judul_penelitian ?? '-',
                        'jenis' => ucwords($j->pengajuan->jenis_pengajuan ?? 'Sidang'),
                        'peran' => $peran,
                        'sudah_dinilai' => $sudahDinilai,
                        'url_penilaian' => $urlPenilaian->get($j->id),
                    ];
                });
            @endphp

            @forelse($daftarJadwal as $jadwal)
                <div class="jadwal-card bg-white rounded-2xl p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                    data-role="{{ $jadwal['peran'] }}">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <!-- Kotak Tanggal -->
                        <div class="bg-[#FDF2E9] border border-[#F59E0B] rounded-xl px-4 py-3 text-center sm:w-36 shrink-0">
                            <p class="text-[11px] font-semibold text-[#EE7816] uppercase">{{ $jadwal['hari'] }}</p>
                            <p class="text-sm font-bold text-gray-900 mt-0.5">{{ $jadwal['tanggal'] }}</p>
                            <p class="text-[11px] text-gray-600 mt-0.5">{{ $jadwal['waktu'] }}</p>
                        </div>

                        <!-- Detail Mahasiswa & Ruangan -->
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="bg-gray-100 text-gray-800 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                    {{ $jadwal['jenis'] }}
                                </span>
                                <span
                                    class="{{ $jadwal['peran'] === 'Pembimbing' ? 'bg-[#FDE4CE] text-[#EE7816]' : 'bg-blue-100 text-blue-700' }} text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                    {{ $jadwal['peran'] }}
                                </span>
                                @if ($jadwal['sudah_dinilai'])
                                    <span class="border border-emerald-200 bg-emerald-50 text-emerald-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                        Sudah Dinilai
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-sm font-bold text-gray-900">{{ $jadwal['mahasiswa'] }} <span
                                    class="font-normal text-gray-500">({{ $jadwal['nim'] }})</span></h3>
                            <p class="text-xs text-gray-600">{{ $jadwal['judul'] }}</p>
                            <p class="text-xs font-medium text-gray-700 pt-0.5">Lokasi: {{ $jadwal['ruang'] }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end shrink-0">
                        @if ($jadwal['url_penilaian'])
                        <a href="{{ $jadwal['url_penilaian'] }}"
                            class="{{ $jadwal['sudah_dinilai'] ? 'bg-gray-100 hover:bg-gray-200 text-gray-800 border border-gray-300' : 'bg-[#EE7816] hover:bg-[#d9690d] text-white' }} text-xs font-semibold px-5 py-2.5 rounded-xl transition">
                            {{ $jadwal['sudah_dinilai'] ? 'Lihat Nilai' : 'Input Nilai' }}
                        </a>
                        @else
                        <span class="text-xs font-medium text-gray-500">Anda tidak termasuk penilai jadwal ini</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-6 text-center text-xs text-gray-500">
                    Belum ada jadwal sidang atau seminar proposal untuk Anda.
                </div>
            @endforelse
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const roleBtns = document.querySelectorAll('.role-filter');
            const cards = document.querySelectorAll('.jadwal-card');

            roleBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const role = btn.dataset.role;
                    roleBtns.forEach(b => {
                        b.className = 'role-filter bg-white border border-gray-200 text-gray-600 hover:border-[#EE7816] text-xs font-medium px-3.5 py-1.5 rounded-lg transition cursor-pointer';
                    });
                    btn.className = 'role-filter bg-[#EE7816] text-white text-xs font-semibold px-4 py-1.5 rounded-lg transition cursor-pointer';

                    cards.forEach(card => {
                        card.classList.toggle('hidden', role !== 'all' && card.dataset.role !== role);
                    });
                });
            });
        });
    </script>
@endsection