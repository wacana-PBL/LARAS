@extends('layouts.app')

@section('title', 'Detail Verifikasi — LARAS')

@section('content')
    <x-admin-shell active="Verifikasi" padding-bottom="pb-[151px]">
        <section class="mt-10 rounded-lg border border-line bg-white p-6">
            <a class="text-brand hover:underline" href="{{ route('admin.verifikasi') }}">← Kembali ke antrean</a>
            <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="m-0 text-2xl font-semibold text-ink">{{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}</h1>
                    <p class="mt-1 text-slate">{{ $pengajuan->mahasiswa?->nim }} · {{ $pengajuan->mahasiswa?->program_studi }}</p>
                </div>
                <span class="rounded-lg bg-sand px-3 py-1 capitalize">{{ $pengajuan->jenis_pengajuan }} · {{ $pengajuan->status_pengajuan }}</span>
            </div>

            <dl class="mt-7 grid gap-5 md:grid-cols-2">
                <div><dt class="font-medium text-slate">Judul penelitian</dt><dd class="mt-1 text-ink">{{ $pengajuan->judul_penelitian }}</dd></div>
                <div><dt class="font-medium text-slate">Usulan dosen pembimbing</dt><dd class="mt-1 text-ink">{{ is_array($pengajuan->usulan_dosen_pembimbing) ? implode(', ', $pengajuan->usulan_dosen_pembimbing) : $pengajuan->usulan_dosen_pembimbing }}</dd></div>
                <div><dt class="font-medium text-slate">Semester / Tahun ajaran</dt><dd class="mt-1 text-ink">{{ $pengajuan->semester }} / {{ $pengajuan->tahun_ajaran }}</dd></div>
                <div><dt class="font-medium text-slate">Tanggal pengajuan</dt><dd class="mt-1 text-ink">{{ $pengajuan->created_at?->format('d M Y H:i') ?? '—' }}</dd></div>
            </dl>

            <h2 class="mt-8 text-lg font-semibold text-ink">Dosen dan konsultasi</h2>
            @forelse ($pengajuan->assignedRoles(false) as $plotting)
                <p class="mt-2 text-ink">{{ $plotting->dosen?->nama_dosen ?? 'Dosen' }} · {{ $plotting->role }} · {{ $plotting->status_plotting }}</p>
            @empty
                <p class="mt-2 text-slate">Belum ada dosen yang ditugaskan.</p>
            @endforelse
            @if ($pengajuan->jenis_pengajuan === 'sidang skripsi')
                <p class="mt-2 font-medium text-ink">{{ $konsultasiValid }} bimbingan valid dari {{ $konsultasi->count() }} catatan konsultasi.</p>
            @endif
            @forelse ($konsultasi as $catatan)
                <p class="mt-2 text-ink">Konsultasi {{ $catatan->tanggal_konsultasi?->format('d M Y') ?? '—' }} · {{ $catatan->metode_konsultasi }} · {{ $catatan->status_approval }}: {{ $catatan->catatan_progress }}</p>
            @empty
                <p class="mt-2 text-slate">Belum ada catatan konsultasi.</p>
            @endforelse

            <h2 class="mt-8 text-lg font-semibold text-ink">Dokumen</h2>
            @forelse ($pengajuan->dokumen as $dokumen)
                <p class="mt-2 text-ink">{{ $dokumen->nama_file }} · {{ $dokumen->kategori_dokumen }} · {{ $dokumen->status_verifikasi }}</p>
            @empty
                <p class="mt-2 text-slate">Belum ada dokumen yang dilampirkan.</p>
            @endforelse

            @if ($pengajuan->alasan_penolakan)
                <div class="mt-6 rounded-lg bg-red-50 p-4 text-red-700"><strong>Alasan penolakan:</strong> {{ $pengajuan->alasan_penolakan }}</div>
            @endif

            @if ($pengajuan->status_pengajuan === 'pending')
                <div class="mt-8 flex flex-wrap justify-end gap-3">
                    <form method="POST" action="{{ route('admin.verifikasi.decide', $pengajuan) }}" class="flex flex-wrap justify-end gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status_pengajuan" value="rejected">
                        <label class="sr-only" for="alasan-penolakan">Alasan penolakan</label>
                        <textarea id="alasan-penolakan" name="alasan_penolakan" required maxlength="2000" rows="2" placeholder="Tulis alasan reject / revisi" class="min-w-[280px] rounded-lg border border-line px-3 py-2"></textarea>
                        <button class="rounded-lg border border-red-600 px-5 py-2 text-red-600" type="submit">Tolak / Revisi</button>
                    </form>
                    <form id="form-approve-pengajuan-{{ $pengajuan->id }}" method="POST" action="{{ route('admin.verifikasi.decide', $pengajuan) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status_pengajuan" value="approved">
                        <button class="cursor-pointer rounded-lg bg-brand px-5 py-2 font-semibold text-white"
                                type="button"
                                data-notif-open="notif-konfirmasi-setujui"
                                data-notif-target="#form-approve-pengajuan-{{ $pengajuan->id }}"
                                data-notif-subject="{{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }} — {{ $pengajuan->judul_penelitian }}">Setujui</button>
                    </form>
                </div>
            @endif

            <h2 class="mt-8 text-lg font-semibold text-ink">Penutupan alur</h2>
            <p class="mt-2 text-ink">Status kelulusan:
                <span class="rounded-lg bg-sand px-3 py-1 capitalize">{{ $pengajuan->status_kelulusan }}</span>
                @if ($pengajuan->tanggal_lulus)
                    <span class="ml-2 text-slate">Tanggal lulus {{ $pengajuan->tanggal_lulus->format('d M Y') }}</span>
                @endif
            </p>

            @if ($errors->any())
                <div role="alert" class="mt-3 rounded-lg bg-red-50 p-3 text-red-700">{{ $errors->first() }}</div>
            @endif

            @php
                $beritaSidang = $pengajuan->beritaAcara;
                $isSidangSkripsi = $pengajuan->jenis_pengajuan === 'sidang skripsi';
                $bolehTetapkanLulus = $isSidangSkripsi
                    && $beritaSidang?->status === 'terbit'
                    && in_array($beritaSidang?->keputusan, ['lulus', 'lulus bersyarat'], true);
                $alurSelesai = $pengajuan->status_kelulusan === 'selesai';
                $sudahLulus = $pengajuan->status_kelulusan === 'lulus';
            @endphp

            @if (! $isSidangSkripsi)
                <p class="mt-2 text-slate">Penutupan alur kelulusan hanya berlaku untuk pengajuan sidang skripsi.</p>
            @elseif ($alurSelesai)
                <p class="mt-2 text-slate">Alur skripsi sudah selesai. Status kelulusan tidak bisa diubah lagi.</p>
            @elseif ($pengajuan->status_pengajuan !== 'approved')
                <p class="mt-2 text-slate">Status lulus hanya bisa ditetapkan setelah pengajuan disetujui.</p>
            @elseif ($sudahLulus)
                <div class="mt-4 flex flex-wrap gap-3">
                    <form id="form-batalkan-lulus-{{ $pengajuan->id }}" method="POST" action="{{ route('admin.kelulusan.tetapkan', $pengajuan) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status_kelulusan" value="belum lulus">
                        <button class="cursor-pointer rounded-lg border border-line px-5 py-2 text-ink"
                                type="button"
                                data-notif-open="notif-konfirmasi-batalkan-lulus"
                                data-notif-target="#form-batalkan-lulus-{{ $pengajuan->id }}"
                                data-notif-subject="{{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}">Batalkan Lulus</button>
                    </form>
                </div>
            @elseif ($bolehTetapkanLulus)
                <div class="mt-4 flex flex-wrap gap-3">
                    <form id="form-tetapkan-lulus-{{ $pengajuan->id }}" method="POST" action="{{ route('admin.kelulusan.tetapkan', $pengajuan) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status_kelulusan" value="lulus">
                        <button class="cursor-pointer rounded-lg bg-brand px-5 py-2 font-semibold text-white"
                                type="button"
                                data-notif-open="notif-konfirmasi-tetapkan-lulus"
                                data-notif-target="#form-tetapkan-lulus-{{ $pengajuan->id }}"
                                data-notif-subject="{{ $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa' }}">Tetapkan Lulus</button>
                    </form>
                </div>
            @else
                <div class="mt-4 flex flex-wrap gap-3">
                    <button class="cursor-not-allowed rounded-lg bg-line px-5 py-2 font-semibold text-slate" type="button" disabled>Tetapkan Lulus</button>
                </div>
                <p class="mt-2 text-slate">Status lulus hanya bisa ditetapkan setelah berita acara sidang terbit dengan keputusan lulus atau lulus bersyarat.</p>
            @endif

            <h3 class="mt-6 text-base font-semibold text-ink">Dokumen skripsi final</h3>
            @forelse ($pengajuan->dokumen->where('kategori_dokumen', 'skripsi')->sortByDesc('id') as $dokumen)
                <div class="mt-3 rounded-lg border border-line p-4">
                    <p class="text-ink">
                        {{ $dokumen->nama_file }} · {{ $dokumen->versi_dokumen }} ·
                        <span class="capitalize">{{ $dokumen->status_verifikasi }}</span>
                        @if ($dokumen->is_final)
                            <span class="rounded bg-sand px-2 py-0.5 text-sm">final</span>
                        @endif
                    </p>
                    @if ($dokumen->catatan_verifikasi)
                        <p class="mt-1 text-sm text-slate">{{ $dokumen->catatan_verifikasi }}</p>
                    @endif
                    <a class="mt-2 inline-block text-brand hover:underline" href="{{ route('admin.dokumen.unduh', $dokumen) }}">Unduh berkas →</a>
                    @if ($dokumen->status_verifikasi === 'belum diverifikasi')
                        <form method="POST" action="{{ route('admin.dokumen.verifikasi', $dokumen) }}" class="mt-3 flex flex-wrap items-center gap-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status_verifikasi" value="ditolak">
                            <input name="catatan_verifikasi" required maxlength="2000" placeholder="Alasan tolak / revisi" class="min-w-[240px] rounded-lg border border-line px-3 py-2">
                            <button class="rounded-lg border border-red-600 px-4 py-2 text-red-600" type="submit">Tolak</button>
                        </form>
                        <form id="form-terima-dokumen-{{ $dokumen->id }}" method="POST" action="{{ route('admin.dokumen.verifikasi', $dokumen) }}" class="mt-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status_verifikasi" value="diterima">
                            <button class="cursor-pointer rounded-lg bg-brand px-4 py-2 font-semibold text-white"
                                    type="button"
                                    data-notif-open="notif-konfirmasi-terima-dokumen"
                                    data-notif-target="#form-terima-dokumen-{{ $dokumen->id }}"
                                    data-notif-subject="{{ $dokumen->nama_file }}">Terima</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="mt-2 text-slate">Belum ada skripsi final yang diunggah.</p>
            @endforelse
        </section>
    </x-admin-shell>

    <x-notif-dialog id="notif-konfirmasi-setujui" title="Setujui pengajuan ini?" :actions="[
        ['label' => 'Batal', 'variant' => 'secondary'],
        ['label' => 'Ya, setujui', 'act' => 'submit:dynamic'],
    ]">
        <p class="m-0">Pengajuan dari <strong data-notif-subject-target></strong> akan disetujui.</p>
        <p class="m-0">Pastikan data mahasiswa dan usulan dosen sudah sesuai sebelum melanjutkan.</p>
    </x-notif-dialog>

    <x-notif-dialog id="notif-konfirmasi-terima-dokumen" title="Terima dokumen skripsi final?" :actions="[
        ['label' => 'Batal', 'variant' => 'secondary'],
        ['label' => 'Ya, terima dokumen', 'act' => 'submit:dynamic'],
    ]">
        <p class="m-0">Dokumen <strong data-notif-subject-target></strong> akan ditandai diterima.</p>
        <p class="m-0">Pastikan berkas yang diunggah mahasiswa sudah sesuai.</p>
    </x-notif-dialog>

    <x-notif-dialog id="notif-konfirmasi-tetapkan-lulus" title="Tetapkan status lulus?" :actions="[
        ['label' => 'Batal', 'variant' => 'secondary'],
        ['label' => 'Ya, tetapkan lulus', 'act' => 'submit:dynamic'],
    ]">
        <p class="m-0">Mahasiswa <strong data-notif-subject-target></strong> akan ditandai lulus.</p>
        <p class="m-0">Pastikan berita acara sidang sudah terbit sesuai keputusan dewan penguji.</p>
    </x-notif-dialog>

    <x-notif-dialog id="notif-konfirmasi-batalkan-lulus" title="Batalkan status lulus?" :actions="[
        ['label' => 'Batal', 'variant' => 'secondary'],
        ['label' => 'Ya, batalkan lulus', 'act' => 'submit:dynamic'],
    ]">
        <p class="m-0">Status kelulusan <strong data-notif-subject-target></strong> akan dikembalikan ke belum lulus.</p>
        <p class="m-0">Mahasiswa tidak dapat mengunggah skripsi final sampai status lulus ditetapkan kembali.</p>
    </x-notif-dialog>
@endsection
