@extends('layouts.dosen')

@section('title', 'Pengajuan — LARAS')

@section('content')
    @php
        $total = $plots->count();
        $menunggu = $plots->where('status_plotting', 'pending')->count();
        $diterima = $plots->where('status_plotting', 'diterima')->count();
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

            @forelse ($plots as $plot)
                @php
                    $pengajuan = $plot->pengajuan;
                    $mahasiswa = $pengajuan->mahasiswa;
                @endphp

                <div class="bg-white rounded-2xl p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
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
                            <form method="POST" action="{{ route('dosen.pengajuan.keputusan', $plot) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_plotting" value="ditolak">
                                <button type="submit"
                                    class="bg-white border border-red-300 hover:bg-red-50 text-red-600 text-xs font-semibold px-4 py-2 rounded-xl transition cursor-pointer">
                                    Tolak
                                </button>
                            </form>
                            <form method="POST" action="{{ route('dosen.pengajuan.keputusan', $plot) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_plotting" value="diterima">
                                <button type="submit"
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
        </div>

    </div>
@endsection
