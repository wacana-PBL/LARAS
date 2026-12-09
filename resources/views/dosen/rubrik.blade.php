@extends('layouts.dosen')

@section('title', 'Rubrik Penilaian Dosen | LARAS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/laras-dosen-rubrik.css') }}">
@endpush

@section('content')
    @php
        $mahasiswa = collect($mahasiswa ?? [])->values();
        $kriteria = collect($kriteria ?? []);
        $totalBobot = $kriteria->sum('bobot_penilaian');
        $adaDeskripsi = $kriteria->contains(fn ($baris) => filled(data_get($baris, 'deskripsi')));
        $adaStatus = $kriteria->contains(fn ($baris) => filled(data_get($baris, 'status')));
    @endphp

    <div class="rubrik" id="rubrik">
        <header class="rubrik-intro">
            <h1>Rubrik Penilaian</h1>
            <p>Pilih mahasiswa dan mulai penilaian berdasarkan kriteria yang telah ditetapkan oleh admin.</p>
        </header>

        <section class="rubrik-panel" aria-labelledby="pilih-mahasiswa">
            <div class="rubrik-panel-head">
                <div>
                    <h2 id="pilih-mahasiswa">Pilih Mahasiswa untuk Dinilai</h2>
                    <p>Kriteria penilaian dan bobot sudah ditetapkan oleh admin. Anda hanya perlu memilih mahasiswa dan memulai penilaian.</p>
                </div>
                <div class="rubrik-badges">
                    <span class="rubrik-badge rubrik-status">{{ count($kriteria) }} kriteria aktif</span>
                    <span class="rubrik-badge">Total bobot: {{ $totalBobot }}%</span>
                </div>
            </div>

            @if ($mahasiswa->isEmpty())
                <p class="rubrik-empty">Belum ada mahasiswa yang bisa dinilai.</p>
            @else
                <div class="rubrik-picker">
                    <div>
                        <label for="mahasiswa-rubrik">Mahasiswa</label>
                        <select id="mahasiswa-rubrik">
                            @foreach ($mahasiswa as $index => $peserta)
                                <option value="{{ $index }}">{{ data_get($peserta, 'nama_mahasiswa') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rubrik-selection" id="ringkasan-mahasiswa" aria-live="polite">
                        @foreach ($mahasiswa as $index => $peserta)
                            <div data-peserta="{{ $index }}" @if (!$loop->first) hidden @endif>
                                <strong>{{ data_get($peserta, 'nama_mahasiswa') }}</strong>
                                <p>{{ data_get($peserta, 'judul_penelitian') }}</p>
                            </div>
                        @endforeach
                    </div>
                    <button class="rubrik-button" type="button" disabled aria-describedby="petunjuk-penilaian">Mulai Penilaian</button>
                </div>
                <p class="rubrik-hint" id="petunjuk-penilaian">Pilihan mahasiswa belum terhubung ke halaman Detail Penilaian.</p>
            @endif
        </section>

        <section class="rubrik-panel" aria-labelledby="judul-kriteria">
            <div class="rubrik-panel-head">
                <div>
                    <h2 id="judul-kriteria">Pratinjau Kriteria Penilaian</h2>
                    <p>Kriteria dan bobot di bawah ini sudah ditetapkan oleh admin. Anda hanya perlu memberikan skor pada halaman detail penilaian.</p>
                </div>
                <span class="rubrik-badge">Ditetapkan admin</span>
            </div>

            @if ($kriteria->isEmpty())
                <p class="rubrik-empty">Belum ada kriteria yang ditetapkan admin.</p>
            @else
                <div class="rubrik-table">
                    <table role="table" aria-labelledby="judul-kriteria" @class(['rubrik-table-complete' => $adaDeskripsi && $adaStatus])>
                        <thead role="rowgroup">
                            <tr role="row">
                                <th scope="col" role="columnheader">Kriteria Penilaian</th>
                                @if ($adaDeskripsi)
                                    <th scope="col" role="columnheader">Deskripsi Penilaian</th>
                                @endif
                                <th scope="col" role="columnheader">Bobot</th>
                                @if ($adaStatus)
                                    <th scope="col" role="columnheader">Status</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($kriteria as $baris)
                                <tr role="row">
                                    <th scope="row" role="rowheader">
                                        <strong>{{ data_get($baris, 'kriteria_penilaian') }}</strong>
                                        @if (filled(data_get($baris, 'ringkasan')))
                                            <p>{{ data_get($baris, 'ringkasan') }}</p>
                                        @endif
                                    </th>
                                    @if ($adaDeskripsi)
                                        <td class="rubrik-description" role="cell">
                                            <span class="rubrik-mobile-label" aria-hidden="true">Deskripsi Penilaian</span>
                                            {{ data_get($baris, 'deskripsi') ?: '—' }}
                                        </td>
                                    @endif
                                    <td role="cell">
                                        <span class="rubrik-mobile-label" aria-hidden="true">Bobot</span>
                                        <span class="rubrik-badge rubrik-weight">{{ data_get($baris, 'bobot_penilaian') }}%</span>
                                    </td>
                                    @if ($adaStatus)
                                        <td role="cell">
                                            <span class="rubrik-mobile-label" aria-hidden="true">Status</span>
                                            @if (filled(data_get($baris, 'status')))
                                                <span class="rubrik-badge rubrik-status">{{ data_get($baris, 'status') }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <footer class="rubrik-footer">
                <div>
                    @if ($kriteria->isNotEmpty())
                        <strong>Total bobot: {{ $totalBobot }}%</strong>
                    @endif
                </div>
                <div class="rubrik-footer-actions">
                    <a class="rubrik-button rubrik-back" href="{{ route('dosen.dashboard') }}">Kembali</a>
                    <button class="rubrik-button" type="button" disabled title="Pilihan mahasiswa belum terhubung ke Detail Penilaian">Mulai Penilaian</button>
                </div>
            </footer>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const pilihanMahasiswa = document.querySelector('#mahasiswa-rubrik');
        const ringkasanMahasiswa = document.querySelectorAll('#ringkasan-mahasiswa [data-peserta]');

        function tampilkanRingkasan() {
            for (const peserta of ringkasanMahasiswa) {
                peserta.hidden = peserta.dataset.peserta !== pilihanMahasiswa.value;
            }
        }

        if (pilihanMahasiswa) {
            tampilkanRingkasan();
            pilihanMahasiswa.addEventListener('change', tampilkanRingkasan);
        }
    </script>
@endpush
