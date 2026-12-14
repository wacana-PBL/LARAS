<?php

namespace App\Http\Controllers;

use App\Mail\BeritaAcaraTerbitMail;
use App\Models\Pengajuan;
use App\Services\BeritaAcaraPdf;
use App\Services\PenilaianSidang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeritaAcaraController extends Controller
{
    public function __construct(private PenilaianSidang $penilaian, private BeritaAcaraPdf $pdf) {}

    public function index(): View
    {
        $pengajuans = Pengajuan::whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
            ->with(array_diff(PenilaianSidang::RELASI, Pengajuan::ROLE_RELATIONS))->latest('id')->paginate(20);
        Pengajuan::muatDosenPeran($pengajuans->getCollection());
        $rekap = $pengajuans->getCollection()->mapWithKeys(fn (Pengajuan $pengajuan) => [
            $pengajuan->id => $this->rekapTampil($pengajuan),
        ]);

        return view('admin.berita-acara', compact('pengajuans', 'rekap'));
    }

    /**
     * Rekap untuk kartu admin. Berita acara yang sudah terbit adalah dokumen resmi, jadi nilai dan
     * keputusannya diambil dari berita acara, bukan dari hitung ulang nilai.
     *
     * @return array{lengkap: bool, nilai_akhir: ?float, keputusan: ?string, panel: Collection}
     */
    private function rekapTampil(Pengajuan $pengajuan): array
    {
        $rekap = $this->penilaian->rekap($pengajuan);
        $berita = $pengajuan->beritaAcara;
        if ($berita?->status !== 'terbit') {
            return $rekap;
        }

        return [
            ...$rekap,
            'lengkap' => true,
            'nilai_akhir' => (float) $berita->nilai_akhir,
            'keputusan' => $berita->keputusan ?? $rekap['keputusan'],
        ];
    }

    public function draft(Pengajuan $pengajuan): RedirectResponse
    {
        return $this->simpan($pengajuan, false);
    }

    public function publish(Pengajuan $pengajuan): RedirectResponse
    {
        return $this->simpan($pengajuan, true);
    }

    public function preview(Pengajuan $pengajuan): StreamedResponse
    {
        $berita = $pengajuan->beritaAcara;
        abort_unless($berita?->file_path && Storage::disk('local')->exists($berita->file_path), 404);

        return Storage::disk('local')->response($berita->file_path, $berita->nomor.'.pdf');
    }

    public function kirimEmail(Pengajuan $pengajuan): RedirectResponse
    {
        $pengajuan->loadMissing('mahasiswa.user');
        $berita = $pengajuan->beritaAcara;
        abort_unless($berita?->status === 'terbit' && $berita->file_path && Storage::disk('local')->exists($berita->file_path), 409, 'Berita acara belum terbit atau berkas PDF tidak ditemukan.');

        $tujuan = $pengajuan->mahasiswa?->user?->email;
        if (! $tujuan) {
            return back()->with('warning', 'Mahasiswa belum memiliki alamat email.');
        }

        try {
            $jenis = $pengajuan->jenis_pengajuan === 'seminar proposal' ? 'Seminar Proposal' : 'Sidang Skripsi';
            Mail::to($tujuan)->send(new BeritaAcaraTerbitMail($pengajuan, $berita, $jenis));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('warning', 'Email ke '.$tujuan.' gagal dikirim. Periksa konfigurasi MAIL_*.');
        }

        return back()->with('success', 'Email berita acara dikirim ke '.$tujuan.'.');
    }

    public function download(Pengajuan $pengajuan): StreamedResponse
    {
        $berita = $pengajuan->beritaAcara;
        abort_unless($berita?->file_path && Storage::disk('local')->exists($berita->file_path), 404);

        return Storage::disk('local')->download($berita->file_path, $berita->nomor.'.pdf', ['Content-Type' => 'application/pdf']);
    }

    private function simpan(Pengajuan $pengajuan, bool $terbit): RedirectResponse
    {
        $disk = Storage::disk('local');
        $path = 'berita-acara/'.Str::uuid().'.pdf';
        try {
            $hasil = DB::transaction(function () use ($pengajuan, $terbit, $disk, $path) {
                $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail()->load(['jadwal.dosen', ...PenilaianSidang::RELASI]);
                abort_unless(in_array($pengajuan->jenis_pengajuan, ['seminar proposal', 'sidang skripsi'], true), 404);
                $berita = $pengajuan->beritaAcara;
                if ($berita?->status === 'terbit') {
                    abort_unless($terbit, 409, 'Berita acara sudah terbit dan tidak dapat diubah kembali menjadi draf.');

                    return ['lama' => null, 'berita' => $berita, 'kirim' => false, 'jenis' => null];
                }

                $rekap = $this->penilaian->rekap($pengajuan);
                if (! $rekap['lengkap']) {
                    throw ValidationException::withMessages(['berita_acara' => 'Penilaian seluruh dewan penguji harus lengkap.']);
                }
                if ($terbit && $berita?->status !== 'draft') {
                    throw ValidationException::withMessages(['berita_acara' => 'Buat draf berita acara terlebih dahulu.']);
                }
                $sempro = $pengajuan->jenis_pengajuan === 'seminar proposal';
                $awalan = $sempro ? 'BA-SEMPRO-' : 'BA-SIDANG-';
                $nomor = $berita?->nomor ?? $awalan.now()->year.'-'.$pengajuan->id;
                $tanggal = $pengajuan->jadwal?->tanggal_jadwal?->locale('id');
                $penguji1 = $pengajuan->penguji1 ?? $pengajuan->pengujiUtamaFallback()?->dosen;
                $data = [
                    'status' => $terbit ? 'terbit' : 'draft',
                    'kode' => $sempro ? 'F3' : 'F5',
                    'judul' => $sempro ? 'BERITA ACARA PROPOSAL SKRIPSI' : 'BERITA ACARA SIDANG SKRIPSI',
                    'kegiatan' => $sempro ? 'penilaian proposal skripsi' : 'Sidang skripsi',
                    'pelaksana' => $sempro ? 'Bertindak sebagai pelaksana :' : 'Bertindak sebagai pelaksana sidang :',
                    'mahasiswa' => $pengajuan->mahasiswa?->nama_mahasiswa ?? '-',
                    'nim' => $pengajuan->mahasiswa?->nim ?? '-',
                    'program_studi' => $pengajuan->mahasiswa?->program_studi ?: 'TI / TMD / TMJ *',
                    'judul_skripsi' => $pengajuan->judul_penelitian ?: '-',
                    'hari' => $tanggal?->translatedFormat('l') ?? '..........',
                    'tanggal' => $tanggal?->translatedFormat('j') ?? '.....',
                    'bulan' => $tanggal?->translatedFormat('F') ?? '..........',
                    'tahun' => $tanggal?->translatedFormat('Y') ?? '.....',
                    'kota_tanggal' => 'Depok, '.($tanggal?->translatedFormat('j F Y') ?? '........................'),
                    'dewan' => [
                        ['label' => 'Ketua / Penguji - 1', 'nama' => $penguji1?->nama_dosen],
                        ['label' => 'Penguji - 2', 'nama' => $pengajuan->penguji2?->nama_dosen],
                        ['label' => 'Penguji - 3', 'nama' => $pengajuan->penguji3?->nama_dosen],
                        ['label' => $sempro ? 'Pembimbing - 1' : 'Pembimbing', 'nama' => $pengajuan->pembimbing?->nama_dosen],
                    ],
                    'ketua' => $penguji1?->nama_dosen ?? '-',
                    'nip_ketua' => $penguji1?->nidn ?? '',
                ];

                abort_unless($disk->put($path, $this->pdf->render($data)), 500);
                $tersimpan = $pengajuan->beritaAcara()->updateOrCreate([], [
                    'nomor' => $nomor,
                    'status' => $terbit ? 'terbit' : 'draft',
                    'keputusan' => $rekap['keputusan'],
                    'nilai_akhir' => $rekap['nilai_akhir'],
                    'file_path' => $path,
                    'published_at' => $terbit ? now() : null,
                ]);

                return [
                    'lama' => $berita?->file_path,
                    'berita' => $tersimpan,
                    'kirim' => $terbit,
                    'jenis' => $sempro ? 'Seminar Proposal' : 'Sidang Skripsi',
                ];
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        if ($hasil['lama']) {
            $disk->delete($hasil['lama']);
        }

        $pesan = $terbit ? 'Berita acara terbit.' : 'Draf berita acara tersedia.';

        if (! $hasil['kirim']) {
            return back()->with('success', $pesan);
        }

        $pengajuan->loadMissing('mahasiswa.user');
        $tujuan = $pengajuan->mahasiswa?->user?->email;

        if (! $tujuan) {
            return back()->with('success', $pesan)
                ->with('warning', 'Berita acara terbit, tetapi mahasiswa belum memiliki alamat email.');
        }

        try {
            Mail::to($tujuan)->send(new BeritaAcaraTerbitMail($pengajuan, $hasil['berita'], $hasil['jenis']));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('success', $pesan)
                ->with('warning', 'Berita acara terbit, tetapi email ke '.$tujuan.' gagal dikirim. Periksa konfigurasi MAIL_*.');
        }

        return back()->with('success', $pesan.', Email berita acara dikirim ke '.$tujuan.'.');
    }
}
