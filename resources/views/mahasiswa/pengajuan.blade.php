@extends('layouts.app')

@section('title', 'Pengajuan — LARAS')

@section('content')
    <x-flash-toast validation-message="Periksa isian pengajuan pembimbing." />

    @php
        $ditolakSemuaDosen = (bool) $pengajuan?->ditolakSemuaDosen();
        [$statusPengajuan, $statusBadge] = match ($ditolakSemuaDosen ? 'rejected' : $pengajuan?->status_pengajuan) {
            'pending' => ['Menunggu Verifikasi', 'bg-sand text-ink'],
            'approved' => ['Disetujui', 'bg-[#daffe0] text-[#067400]'],
            'rejected' => ['Ditolak', 'bg-red-50 text-red-700'],
            default => [ucfirst($pengajuan?->status_pengajuan ?? ''), 'bg-line text-ink'],
        };
    @endphp

    <x-pembimbing-shell step="pembimbing" title="Pengajuan Pembimbing" subtitle="Isi topik dan usulan dosen, lalu periksa data sebelum mengirim.">

        @if ($pengajuan)
            <section class="mt-4 rounded-[12px] border border-line bg-white p-5" aria-labelledby="pgj-status-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="m-0 text-[16px] font-semibold text-ink" id="pgj-status-title">Status Pengajuan Terakhir</h2>
                    <span class="inline-flex items-center rounded-lg px-3 py-1 text-xs font-semibold {{ $statusBadge }}">{{ $statusPengajuan }}</span>
                </div>

                <div class="mt-3 space-y-1.5 text-[14px] leading-[1.45] text-ink">
                    <p class="m-0"><strong>Judul:</strong> {{ $pengajuan->judul_penelitian }}</p>
                    @if ($pengajuan->judulTawaran)
                        <p class="m-0 text-[13px] text-muted">Judul tawaran dari {{ $pengajuan->judulTawaran->dosen?->nama_dosen ?? 'dosen' }}</p>
                    @endif
                    @if ($pengajuan->created_at)
                        <p class="m-0 text-[13px] text-muted">Dikirim pada {{ $pengajuan->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                    @endif
                    @if (count($usulan) > 0)
                        <p class="m-0"><strong>Usulan pembimbing:</strong> {{ implode(', ', $usulan) }}</p>
                    @endif
                </div>

                @if (($pengajuan->status_pengajuan === 'rejected' && filled($pengajuan->alasan_penolakan)) || $ditolakSemuaDosen)
                    <div class="mt-3 rounded-lg bg-red-50 p-3 text-[13px] leading-[1.45] text-red-800">
                        <p class="m-0 font-semibold">Alasan penolakan</p>
                        <p class="mt-1 m-0 break-words whitespace-pre-line">{{ $pengajuan->alasan_penolakan ?: \App\Models\Pengajuan::ALASAN_DITOLAK_SEMUA_DOSEN }}</p>
                    </div>
                @endif

                <p class="mt-3 m-0 text-[13px] leading-[1.45] text-muted">Pengajuan baru hanya bisa dikirim jika pengajuan ini ditolak.</p>
            </section>
        @elseif ($mahasiswa)
            <p class="mt-3 text-[14px] leading-[1.45] text-ink">Belum ada pengajuan pembimbing.</p>
        @endif

        @if (! $mahasiswa)
            <p class="mt-4 text-[14px] leading-[1.45]" role="alert">Akun ini belum memiliki data mahasiswa, jadi pengajuan belum bisa dikirim.</p>
        @endif

        @foreach ($errors->getMessages() as $field => $messages)
            @continue(in_array($field, ['judul_penelitian', 'id_judul_tawaran'], true) || str_starts_with($field, 'usulan_dosen_pembimbing.'))
            @foreach ($messages as $message)
                <p class="mt-2 text-[14px] leading-[1.45] text-red-800" role="alert">{{ $message }}</p>
            @endforeach
        @endforeach

        <form id="form-pengajuan" method="POST" action="{{ route('mahasiswa.create.pengajuan.pembimbing') }}">
            @csrf
            <input type="hidden" name="jenis_pengajuan" value="pembimbing">
            <input type="hidden" name="status_pengajuan" value="pending">
            <input type="hidden" name="id_mahasiswa" value="{{ $mahasiswa?->id }}">
            <input type="hidden" name="semester" value="{{ $semester }}">
            <input type="hidden" name="tahun_ajaran" value="{{ $tahunAjaran }}">

            <section class="mt-[18px] min-h-[136px] rounded-[12px] bg-line p-[24px_24px_3px] max-[1101px]:mt-[22px] max-[761px]:p-[20px_18px]" aria-labelledby="pgj-type">
                <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="pgj-type">Jenis Pengajuan</h2>
                <div class="mt-[25px] flex gap-[22px] max-[761px]:mt-3">
                    <p class="m-0 flex h-[57px] items-center gap-3 px-[14px] text-base leading-[1.2] max-[761px]:h-11 max-[761px]:p-0">
                        <svg class="size-4 shrink-0 text-brand" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8" />
                            <path d="M8 12.3l2.7 2.7L16 9.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Pengajuan Pembimbing
                    </p>
                </div>
                <p class="mt-1 text-[14px] leading-[1.45]">Usulan dosen pembimbing untuk topik yang kamu ajukan.</p>
            </section>

            <section class="mt-6 min-h-[376px] rounded-[12px] bg-line p-6 max-[1101px]:mt-[22px] max-[761px]:p-[20px_18px]" aria-labelledby="pgj-topic">
                <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="pgj-topic">Data Topik</h2>

                <div class="mt-[25px] flex items-start gap-4 max-[1101px]:flex-col max-[1101px]:items-stretch max-[1101px]:gap-1.5">
                    <label class="flex-[0_0_184px] pt-3 text-base font-normal leading-[1.5] max-[1101px]:flex-none max-[1101px]:text-[15px]" for="pgj-judul-tawaran">Sumber Judul</label>
                    <div class="min-w-0 flex-1">
                        <div class="relative">
                            <select class="h-12 w-full cursor-pointer appearance-none rounded-lg border border-muted bg-white pr-9 pl-[15px] text-[14px] text-ink"
                                    id="pgj-judul-tawaran" name="id_judul_tawaran" data-judul-tawaran-select
                                    @error('id_judul_tawaran') aria-invalid="true" aria-describedby="pgj-judul-tawaran-error" @enderror>
                                <option value="">Topik mandiri (isi judul sendiri)</option>
                                @foreach ($judulTawarans as $judulTawaran)
                                    <option value="{{ $judulTawaran->id }}"
                                            data-judul="{{ $judulTawaran->judul }}"
                                            data-dosen="{{ $judulTawaran->dosen?->nama_dosen }}"
                                            data-deskripsi="{{ $judulTawaran->deskripsi }}"
                                            @selected((string) old('id_judul_tawaran') === (string) $judulTawaran->id)>
                                        {{ $judulTawaran->judul }} — {{ $judulTawaran->dosen?->nama_dosen }}
                                    </option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute top-1/2 right-3 h-[7px] w-[14px] -translate-y-1/2 text-ink" viewBox="0 0 14 7" fill="none" aria-hidden="true">
                                <path d="M1 1l6 5 6-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <p class="mt-1 text-[13px] leading-[1.45] text-muted" data-judul-tawaran-info>
                            @if ($judulTawarans->isEmpty())
                                Belum ada judul yang ditawarkan dosen.
                            @else
                                Pilih judul dari dosen untuk otomatis mengusulkan dosen tersebut sebagai pembimbing.
                            @endif
                        </p>
                        @error('id_judul_tawaran')
                            <p class="mt-1 text-sm text-red-800" id="pgj-judul-tawaran-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-[25px] flex items-start gap-4 max-[1101px]:flex-col max-[1101px]:items-stretch max-[1101px]:gap-1.5">
                    <label class="flex-[0_0_184px] pt-3 text-base font-normal leading-[1.5] max-[1101px]:flex-none max-[1101px]:text-[15px]" for="pgj-judul">Judul Proposal</label>
                    <div class="min-w-0 flex-1">
                        <input class="block h-12 w-full rounded-lg border border-muted bg-white px-[15px] text-[14px] text-ink outline-offset-2 placeholder:text-ink"
                               id="pgj-judul" name="judul_penelitian" type="text" maxlength="255" required
                               value="{{ old('judul_penelitian', $pengajuan?->judul_penelitian) }}"
                               placeholder="Masukkan judul proposal"
                               @error('judul_penelitian') aria-invalid="true" aria-describedby="pgj-judul-error" @enderror>
                        @error('judul_penelitian')
                            <p class="mt-1 text-sm text-red-800" id="pgj-judul-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="mt-6 min-h-[224px] rounded-[12px] bg-line p-6 max-[1101px]:mt-[22px] max-[761px]:p-[20px_18px]" aria-labelledby="pgj-lecturers">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="m-0 text-[18px] font-semibold leading-[1.5] max-[421px]:text-[16px]" id="pgj-lecturers">Usulan Dosen Pembimbing</h2>
                    <button class="cursor-pointer border-0 bg-transparent p-0 text-[14px] font-semibold text-brand underline decoration-transparent underline-offset-4 transition-colors hover:text-brand-dark hover:decoration-current"
                            type="button" data-notif-open="notif-petunjuk-pengajuan">Petunjuk</button>
                </div>
                <p class="mt-[5px] text-[14px] leading-[1.45]">Urutkan hingga 3 usulan dosen. Pembimbing ditetapkan setelah proses persetujuan.</p>
                <p class="mt-1 text-[13px] leading-[1.45] text-muted" data-judul-tawaran-usulan hidden>Judul tawaran dipilih: usulan pembimbing otomatis dosen pemilik judul.</p>
                @if ($dosens->isEmpty())
                    <p class="mt-2 text-sm">Daftar dosen pembimbing belum tersedia.</p>
                @endif

                <div class="mt-5 grid grid-cols-[repeat(3,minmax(0,1fr))] gap-5 max-[1101px]:grid-cols-1 max-[1101px]:gap-3.5">
                    @foreach ([1, 2, 3] as $i)
                        @php($dosenField = 'usulan_dosen_pembimbing.'.($i - 1))
                        <div>
                            <label class="block text-base leading-6" for="pgj-dosen-{{ $i }}">Dosen {{ $i }}</label>
                            <div class="relative mt-[7px]">
                                <select class="h-[39px] w-full cursor-pointer appearance-none rounded-lg border border-muted bg-white pr-9 pl-[15px] text-base text-ink"
                                        id="pgj-dosen-{{ $i }}" name="usulan_dosen_pembimbing[]"
                                        @error($dosenField) aria-invalid="true" aria-describedby="pgj-dosen-{{ $i }}-error" @enderror>
                                    <option value="">Pilih dosen</option>
                                    @foreach ($dosens as $dosen)
                                        <option value="{{ $dosen->nama_dosen }}" @selected(old($dosenField, $usulan[$i - 1] ?? null) === $dosen->nama_dosen)>
                                            {{ $dosen->nama_dosen }}
                                        </option>
                                    @endforeach
                                </select>
                                <svg class="pointer-events-none absolute top-1/2 right-3 h-[7px] w-[14px] -translate-y-1/2 text-ink" viewBox="0 0 14 7" fill="none" aria-hidden="true">
                                    <path d="M1 1l6 5 6-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                            @error($dosenField)
                                <p class="mt-1 text-sm text-red-800" id="pgj-dosen-{{ $i }}-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="mt-[67px] flex justify-end gap-[42px] max-[1101px]:mt-7 max-[1101px]:gap-4">
                <button class="h-[53px] w-[181px] cursor-pointer rounded-lg border-0 btn-primary bg-brand text-base font-semibold text-ink max-[761px]:h-12 max-[761px]:w-auto max-[761px]:flex-1"
                        type="button"
                        data-notif-open="notif-konfirmasi-pengajuan"
                        data-notif-empty="notif-data-pengajuan"
                        data-notif-fields="#pgj-judul">Kirim Pengajuan</button>
            </div>
        </form>
    </x-pembimbing-shell>

    <x-notif-dialog id="notif-konfirmasi-pengajuan" title="Kirim pengajuan pembimbing?" :actions="[
        ['label' => 'Periksa kembali', 'variant' => 'secondary'],
        ['label' => 'Ya, kirim pengajuan', 'act' => 'submit:#form-pengajuan'],
    ]">
        <p class="m-0">Pastikan judul dan usulan dosen sudah sesuai.</p>
        <p class="m-0">Periksa kembali urutan dosen yang kamu usulkan.</p>
    </x-notif-dialog>

    <x-notif-dialog id="notif-data-pengajuan" title="Lengkapi data pengajuan" :actions="[
        ['label' => 'Lengkapi data'],
    ]">
        <p class="m-0">Judul proposal masih kosong.</p>
        <p class="m-0">Isi judul proposal sebelum mengirim pengajuan.</p>
    </x-notif-dialog>

    <x-notif-dialog id="notif-petunjuk-pengajuan" title="Petunjuk pengajuan pembimbing" tone="line" :actions="[
        ['label' => 'Mengerti'],
    ]">
        <p class="m-0">Topik Mandiri: ajukan topik yang kamu susun.</p>
        <p class="m-0">Topik dari Dosen: pilih topik yang ditawarkan dosen.</p>
        <p class="m-0">Isi data topik, lalu usulkan dosen pembimbing.</p>
    </x-notif-dialog>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const select = document.querySelector('[data-judul-tawaran-select]');
                const judulInput = document.getElementById('pgj-judul');
                const info = document.querySelector('[data-judul-tawaran-info]');
                const usulanNote = document.querySelector('[data-judul-tawaran-usulan]');
                const dosenSelects = document.querySelectorAll('select[name="usulan_dosen_pembimbing[]"]');

                if (!select || !judulInput) {
                    return;
                }

                const defaultInfo = info ? info.textContent.trim() : '';
                let judulMandiri = judulInput.value;

                const terapkan = () => {
                    const option = select.selectedOptions[0];
                    const dipilih = Boolean(select.value);

                    if (dipilih) {
                        if (!judulInput.readOnly) {
                            judulMandiri = judulInput.value;
                        }
                        judulInput.value = option.dataset.judul || '';
                    } else if (judulInput.readOnly) {
                        judulInput.value = judulMandiri;
                    }

                    judulInput.readOnly = dipilih;
                    dosenSelects.forEach((dosenSelect) => {
                        dosenSelect.disabled = dipilih;
                    });
                    if (usulanNote) {
                        usulanNote.hidden = !dipilih;
                    }
                    if (info) {
                        info.textContent = dipilih
                            ? `Dosen pengusul: ${option.dataset.dosen || '-'}. ${option.dataset.deskripsi || ''}`.trim()
                            : defaultInfo;
                    }
                };

                select.addEventListener('change', terapkan);
                terapkan();
            });
        </script>
    @endpush
@endsection
