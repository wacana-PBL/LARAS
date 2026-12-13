@extends('layouts.app')

@section('title', 'Rubrik Penilaian — LARAS')

@section('content')
    @php
        $rubrik = [
            ['name' => 'Kualitas Konsep & Metodologi', 'text' => 'Kekuatan ide, relevansi teori, dan konsistensi metodologi penelitian.', 'desc' => 'Dinilai dari kejelasan tujuan, keterkaitan teori, dan konsistensi metode.', 'weight' => '30%'],
            ['name' => 'Kemampuan Analisis & Interpretasi', 'text' => 'Kemampuan menganalisis data, menarik kesimpulan, dan menghubungkan hasil dengan tujuan penelitian.', 'desc' => 'Dinilai dari kedalaman analisis, ketepatan interpretasi, dan konsistensi kesimpulan.', 'weight' => '25%'],
            ['name' => 'Sistematika & Penulisan', 'text' => 'Keteraturan struktur, kejelasan kalimat, dan penerapan pedoman penulisan yang konsisten.', 'desc' => 'Dinilai dari keteraturan bab, kejelasan kalimat, dan konsistensi format penulisan.', 'weight' => '20%'],
            ['name' => 'Presentasi & Jawaban Pertanyaan', 'text' => 'Kemampuan menyampaikan hasil, menjawab pertanyaan, dan menunjukkan penguasaan materi.', 'desc' => 'Dinilai dari kejelasan presentasi, ketepatan jawaban, dan kesiapan menghadapi pertanyaan.', 'weight' => '25%'],
        ];
    @endphp

    <x-admin-shell active="Manajemen Data" padding-bottom="pb-[73px]">
        <section class="mt-6 rounded-[15px] bg-line px-7 py-5 max-[1101px]:p-[18px_22px] max-[761px]:p-[16px_18px] max-[421px]:p-[14px_16px]"
                 aria-label="Rubrik penilaian">
            <h1 class="m-0 text-[24px] font-medium leading-[1.5] text-ink max-[1101px]:text-[21px] max-[761px]:text-[19px] max-[421px]:text-[17px]">Rubrik Penilaian Sidang Skripsi</h1>
            <p class="mt-2 text-[16px] font-normal leading-[1.5] text-ink max-[1101px]:text-[15px] max-[761px]:text-[14px] max-[421px]:text-[13px]">Tambahkan kriteria penilaian sesuai kebutuhan. Total bobot dihitung otomatis agar penilaian tetap konsisten.</p>
        </section>

        <section class="mt-8 rounded-[12px] bg-white p-6 shadow-[inset_0_0_0_1px_#e5e7eb] max-[1101px]:p-5 max-[761px]:p-4" aria-labelledby="rub-title">
            <div class="flex h-[55px] items-start justify-between gap-6 max-[1101px]:h-auto max-[1101px]:flex-col max-[1101px]:gap-3.5">
                <div class="min-w-0">
                    <h2 class="m-0 text-[20px] font-semibold leading-[1.5] text-[#1a1a1a] max-[1101px]:text-[18px]" id="rub-title">Kriteria Penilaian</h2>
                    <p class="mt-1 text-[14px] font-normal leading-[1.5] text-slate">Kriteria yang dipakai dosen penguji saat menilai sidang.</p>
                </div>

                <div class="mt-2.5 flex shrink-0 gap-3 max-[1101px]:mt-0 max-[1101px]:flex-wrap">
                    <span class="inline-flex h-[34px] items-center rounded-lg bg-[#fff7ed] px-3 text-[13px] font-semibold leading-[1.5] whitespace-nowrap text-brand shadow-[inset_0_0_0_1px_#ed7a1c]">4 Kriteria aktif</span>
                    <span class="inline-flex h-[34px] items-center rounded-lg bg-line px-3 text-[13px] font-normal leading-[1.5] whitespace-nowrap text-slate">Total bobot: 100%</span>
                </div>
            </div>

            <div class="mt-6 overflow-x-auto">
                <div class="grid h-[21px] grid-cols-[minmax(0,1fr)_220px_100px_90px] items-center gap-4 rounded-lg bg-line px-6 text-[14px] font-semibold leading-[1.5] text-muted max-[1101px]:w-max max-[1101px]:min-w-full max-[1101px]:grid-cols-[300px_220px_100px_90px] max-[1101px]:px-4 max-[761px]:hidden">
                    <span>Kriteria Penilaian</span>
                    <span>Deskripsi Penilaian</span>
                    <span>Bobot</span>
                    <span>Aksi</span>
                </div>

                @foreach ($rubrik as $row)
                    <div class="mt-6 grid min-h-[60px] grid-cols-[minmax(0,1fr)_220px_100px_90px] items-center gap-4 rounded-[2px] bg-white px-6 shadow-[inset_0_0_0_1px_#e5e7eb] max-[1101px]:w-max max-[1101px]:min-w-full max-[1101px]:grid-cols-[300px_220px_100px_90px] max-[1101px]:px-4 max-[1101px]:py-3 max-[761px]:w-full max-[761px]:grid-cols-[minmax(0,1fr)_auto] max-[761px]:gap-y-2.5 max-[761px]:p-[14px]">
                        <div class="min-w-0">
                            <p class="m-0 text-base font-medium leading-[1.5] text-[#1a1a1a]">{{ $row['name'] }}</p>
                            <p class="mt-1 text-[13px] font-normal leading-[1.5] text-slate">{{ $row['text'] }}</p>
                        </div>

                        <p class="m-0 text-[13px] font-normal leading-[1.5] text-[#1a1a1a] max-[761px]:col-span-full">{{ $row['desc'] }}</p>

                        <div class="flex max-[761px]:col-start-1">
                            <span class="inline-flex h-[37px] items-center justify-center rounded-lg bg-line px-3 text-[14px] font-medium leading-[1.5] text-[#1a1a1a]">{{ $row['weight'] }}</span>
                        </div>

                        <div class="flex max-[761px]:col-start-2">
                            <button class="h-9 cursor-pointer rounded-lg border border-[#b8b8b8] bg-white px-3 text-[13px] font-medium leading-[1.5] text-slate"
                                    type="button">Edit</button>
                        </div>
                    </div>
                @endforeach

                <div class="mt-6 grid min-h-12 grid-cols-[minmax(0,1fr)_220px_100px_90px] items-center gap-4 rounded-lg bg-brand-soft px-6 shadow-[inset_0_0_0_1px_#ed7a1c] max-[1101px]:w-max max-[1101px]:min-w-full max-[1101px]:grid-cols-[300px_220px_100px_90px] max-[1101px]:px-4 max-[1101px]:py-3 max-[761px]:w-full max-[761px]:grid-cols-[minmax(0,1fr)_auto] max-[761px]:gap-y-2.5 max-[761px]:p-[14px]">
                    <div class="min-w-0">
                        <p class="m-0 text-base font-medium leading-[1.5] text-[#1a1a1a]">Tambah Kriteria Baru</p>
                        <p class="mt-1 text-[13px] font-normal leading-[1.5] text-slate">Tambahkan kriteria penilaian lain untuk dosen penguji.</p>
                    </div>

                    <p class="m-0 text-[13px] font-normal leading-[1.5] text-slate max-[761px]:col-span-full">Deskripsi penilaian akan muncul di rubrik.</p>

                    <div class="flex max-[761px]:col-start-1">
                        <span class="inline-flex h-[37px] items-center justify-center rounded-lg bg-white px-3 text-[14px] font-medium leading-[1.5] text-[#1a1a1a] shadow-[inset_0_0_0_1px_#b8b8b8]">0%</span>
                    </div>

                    <div class="flex max-[761px]:col-start-2">
                        <button class="h-9 cursor-pointer rounded-lg border-0 btn-primary bg-brand px-3 text-[13px] font-semibold leading-[1.5] text-ink"
                                type="button">Tambah</button>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex h-[78px] items-center justify-between gap-6 rounded-lg bg-line px-6 max-[1101px]:h-auto max-[1101px]:flex-col max-[1101px]:items-start max-[1101px]:gap-3.5 max-[1101px]:p-[18px_20px]">
                <div>
                    <p class="m-0 text-base font-medium leading-[1.5] text-ink">Total bobot: 100%</p>
                    <p class="mt-0.5 text-[13px] font-normal leading-[1.5] text-muted">Perubahan akan diterapkan setelah Anda menyimpan rubrik.</p>
                </div>

                <div class="flex shrink-0 gap-4 max-[1101px]:w-full max-[1101px]:justify-end">
                    <button class="h-10 cursor-pointer rounded-lg border border-[#b8b8b8] bg-white px-5 text-base font-medium leading-[1.5] text-muted max-[761px]:flex-1 max-[761px]:px-3 max-[761px]:text-[14px]"
                            type="button">Batal</button>
                    <button class="h-10 cursor-pointer rounded-lg border-0 btn-primary bg-brand px-5 text-base font-semibold leading-[1.5] text-ink max-[761px]:flex-1 max-[761px]:px-3 max-[761px]:text-[14px]"
                            type="button">Simpan Rubrik</button>
                </div>
            </div>
        </section>
    </x-admin-shell>
@endsection
