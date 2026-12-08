@extends('layouts.app')

@section('title', 'Berita Acara Sidang')

@section('content')
<x-admin-shell active="Berita Acara">
    <h1 class="my-6 text-2xl font-semibold">Berita Acara Sidang</h1>
    @if (session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif
    @error('berita_acara')
        <p role="alert">{{ $message }}</p>
    @enderror

    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr><th>Mahasiswa / Judul</th><th>Penilaian</th><th>Berita acara</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($pengajuans as $pengajuan)
                @php($hasil = $rekap[$pengajuan->id])
                @php($berita = $pengajuan->beritaAcara)
                <tr class="border-b align-top">
                    <td class="p-3">{{ $pengajuan->mahasiswa?->nama_mahasiswa }}<br>{{ $pengajuan->judul_penelitian }}</td>
                    <td class="p-3">
                        {{ $hasil['lengkap'] ? 'Lengkap' : 'Belum lengkap' }}
                        @if ($hasil['lengkap'])
                            · {{ number_format($hasil['nilai_akhir'], 2) }} · {{ ucfirst($hasil['keputusan']) }}
                        @endif
                        <details>
                            <summary>Rekap dewan penguji</summary>
                            @include('components.rekap-sidang', ['rekap' => $hasil])
                        </details>
                    </td>
                    <td class="p-3">{{ ucfirst($berita?->status ?? 'menunggu') }}<br>{{ $berita?->nomor }}</td>
                    <td class="p-3">
                        @if ($hasil['lengkap'] && $berita?->status !== 'terbit')
                            <form method="POST" action="{{ route('admin.berita-acara.draft', $pengajuan) }}">
                                @csrf
                                <button class="underline">{{ $berita ? 'Perbarui draf PDF' : 'Buat draf PDF' }}</button>
                            </form>
                            @if ($berita?->status === 'draft')
                                <form method="POST" action="{{ route('admin.berita-acara.publish', $pengajuan) }}">
                                    @csrf
                                    <button class="underline">Terbitkan</button>
                                </form>
                            @endif
                        @endif
                        @if ($berita?->file_path)
                            <a class="underline" href="{{ route('admin.berita-acara.download', $pengajuan) }}">Unduh PDF</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="p-3">Belum ada pengajuan sidang skripsi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $pengajuans->links() }}
</x-admin-shell>
@endsection
