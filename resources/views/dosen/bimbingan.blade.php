@extends('layouts.dosen')

@section('title', 'Review Logbook — LARAS')

@section('content')
<x-flash-toast validation-message="Periksa isian bimbingan." />

<section class="rounded-[15px] bg-line p-6"><h1 class="text-2xl font-semibold">Review Logbook Mahasiswa</h1><p class="mt-2 text-sm">Periksa catatan, beri keputusan, dan catat presensi sesi bimbingan.</p></section>
        @if ($errors->any())<div class="mt-5 rounded-lg bg-red-50 p-4 text-red-800" role="alert"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <x-pagination :paginator="$logbooks" label="logbook" />

        <section class="mt-4 space-y-4">
            @forelse ($logbooks as $logbook)
                <article class="rounded-2xl border border-gray-200 p-5">
                    @php
                        $presensiLabel = $logbook->status_presensi === 'hadir' ? 'Hadir' : ($logbook->status_presensi === 'tidak_hadir' ? 'Tidak hadir' : 'Menunggu');
                        $presensiBadge = $logbook->status_presensi === 'hadir'
                            ? 'bg-sand text-ink'
                            : ($logbook->status_presensi === 'tidak_hadir' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700');
                    @endphp
                    <div class="flex flex-wrap justify-between gap-3">
                        <div>
                            <h2 class="font-semibold">{{ $logbook->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}</h2>
                            <p class="text-sm text-gray-600">{{ $logbook->pengajuan?->judul_penelitian }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                <span>{{ $logbook->tanggal_konsultasi->format('d M Y') }} · {{ ucfirst($logbook->metode_konsultasi) }} · {{ ucfirst($logbook->status_logbook) }}</span>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $presensiBadge }}">Presensi: {{ $presensiLabel }}</span>
                            </div>
                        </div>
                        @if ($logbook->file_draft)<a class="text-brand underline" href="{{ route('dosen.logbook.download', $logbook) }}">Unduh lampiran</a>@endif
                    </div>
                    <p class="mt-4 whitespace-pre-line">{{ $logbook->catatan_progress }}</p>
                    @if ($logbook->status_logbook === 'submitted' && $logbook->status_approval === 'pending')
                        <form class="mt-5 grid gap-3 rounded-lg bg-line p-4" method="POST" action="{{ route('dosen.logbook.review', $logbook) }}">
                            @csrf @method('PATCH')
                            <label class="text-sm font-medium">Presensi
                                <select class="mt-1 block rounded border bg-white p-2 font-normal" name="status_presensi">
                                    <option value="" @selected(! in_array($logbook->status_presensi, ['hadir', 'tidak_hadir'], true))>— Pilih presensi (opsional) —</option>
                                    <option value="hadir" @selected($logbook->status_presensi === 'hadir')>Hadir</option>
                                    <option value="tidak_hadir" @selected($logbook->status_presensi === 'tidak_hadir')>Tidak hadir</option>
                                </select>
                            </label>
                            <label class="text-sm font-medium">Catatan review<textarea class="mt-1 w-full rounded border bg-white p-3" name="catatan_review" rows="3" placeholder="Wajib diisi jika meminta revisi"></textarea></label>
                            <button id="submit-approve-logbook-{{ $logbook->id }}" type="submit" name="status_approval" value="approved" hidden></button>
                            <div class="flex flex-wrap gap-3"><button class="cursor-pointer rounded-lg bg-green-100 px-4 py-2 font-medium transition hover:bg-green-200" type="button" data-notif-open="notif-konfirmasi-setujui-logbook" data-notif-target="#submit-approve-logbook-{{ $logbook->id }}" data-notif-subject="{{ $logbook->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }} ({{ $logbook->tanggal_konsultasi->format('d M Y') }})">Setujui</button><button class="cursor-pointer rounded-lg bg-red-100 px-4 py-2 font-medium transition hover:bg-red-200" name="status_approval" value="rejected">Minta Revisi</button></div>
                        </form>
                    @elseif ($logbook->catatan_review)
                        <p class="mt-3 rounded-lg bg-amber-50 p-3"><strong>Catatan review:</strong> {{ $logbook->catatan_review }}</p>
                    @endif
                    @if ($logbook->status_logbook !== 'draft' && ! ($logbook->status_logbook === 'submitted' && $logbook->status_approval === 'pending'))
                        <form class="mt-4 flex flex-wrap items-end gap-3" method="POST" action="{{ route('dosen.logbook.presensi', $logbook) }}">
                            @csrf @method('PATCH')
                            <label class="text-sm font-medium">Presensi
                                <select class="mt-1 block rounded border bg-white p-2" name="status_presensi" required>
                                    <option value="" disabled @selected(! in_array($logbook->status_presensi, ['hadir', 'tidak_hadir'], true))>— Pilih presensi —</option>
                                    <option value="hadir" @selected($logbook->status_presensi === 'hadir')>Hadir</option>
                                    <option value="tidak_hadir" @selected($logbook->status_presensi === 'tidak_hadir')>Tidak hadir</option>
                                </select>
                            </label>
                            <button class="cursor-pointer rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-ink transition hover:border-brand hover:bg-brand/10 hover:text-brand" type="submit">Simpan Presensi</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="rounded-xl bg-line p-5">Belum ada logbook yang ditugaskan kepada Anda.</p>
            @endforelse
        </section>

<x-notif-dialog id="notif-konfirmasi-setujui-logbook" title="Setujui logbook bimbingan?" :actions="[
    ['label' => 'Batal', 'variant' => 'secondary'],
    ['label' => 'Ya, setujui', 'act' => 'submit:dynamic'],
]">
    <p class="m-0">Catatan logbook <strong data-notif-subject-target></strong> akan disetujui.</p>
    <p class="m-0">Pastikan isi catatan bimbingan sudah diperiksa.</p>
</x-notif-dialog>
@endsection
