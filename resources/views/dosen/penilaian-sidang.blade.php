@extends('layouts.app')

@section('title', 'Penilaian Sidang Skripsi')

@section('content')
<main class="mx-auto max-w-5xl space-y-6 p-6">
    <x-navbar active="Penilaian" />
    <h1 class="text-2xl font-semibold">Penilaian Sidang Skripsi</h1>

    @isset($pengajuans)
        <ul class="divide-y">
            @forelse ($pengajuans as $sidang)
                <li class="py-3">
                    <a class="underline" href="{{ route('dosen.penilaian.show', $sidang) }}">
                        {{ $sidang->mahasiswa?->nama_mahasiswa }} · {{ $sidang->judul_penelitian }}
                    </a>
                </li>
            @empty
                <li>Belum ada penugasan penilaian sidang.</li>
            @endforelse
        </ul>
        {{ $pengajuans->links() }}
    @else
        <p>{{ $pengajuan->mahasiswa?->nama_mahasiswa }} · {{ $pengajuan->judul_penelitian }}</p>

        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @foreach ($errors->all() as $error)
            <p role="alert">{{ $error }}</p>
        @endforeach

        @if ($pengajuan->beritaAcara?->status !== 'terbit')
            <form class="space-y-3" method="POST" action="{{ route('dosen.penilaian.update', $pengajuan) }}">
                @csrf
                @method('PUT')
                @foreach ($rubrik as $id => $item)
                    <label class="flex flex-wrap items-center gap-3">
                        <span>{{ $item['kriteria'] }} ({{ $item['bobot'] }}%)</span>
                        <input type="number" name="scores[{{ $id }}]" min="0" max="100" required
                               value="{{ old('scores.'.$id, $item['nilai']?->nilai_skor) }}">
                    </label>
                @endforeach
                <label class="block">Keputusan
                    <select name="keputusan" required>
                        <option value="">Pilih keputusan</option>
                        @foreach ($keputusan as $status)
                            <option value="{{ $status }}" @selected(old('keputusan', $rubrik->first()['nilai']?->status_kelulusan) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">Catatan revisi
                    <textarea name="catatan_revisi" maxlength="255">{{ old('catatan_revisi', $rubrik->first()['nilai']?->catatan_revisi) }}</textarea>
                </label>
                <x-primary-button>Simpan penilaian</x-primary-button>
            </form>
        @endif

        <section class="space-y-3">
            <h2 class="text-lg font-semibold">Rekap dewan penguji</h2>
            <p>{{ $rekap['lengkap'] ? 'Lengkap' : 'Belum lengkap' }}</p>
            @if ($rekap['lengkap'])
                <p>Nilai akhir {{ number_format($rekap['nilai_akhir'], 2) }} · {{ ucfirst($rekap['keputusan']) }}</p>
            @endif
            @include('components.rekap-sidang')
        </section>
    @endisset
</main>
@endsection
