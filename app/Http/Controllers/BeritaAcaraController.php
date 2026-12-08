<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Services\BeritaAcaraPdf;
use App\Services\PenilaianSidang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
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
        $pengajuans = Pengajuan::where('jenis_pengajuan', 'sidang skripsi')->with(PenilaianSidang::RELASI)->latest('id')->paginate(20);
        $rekap = $pengajuans->getCollection()->mapWithKeys(fn (Pengajuan $pengajuan) => [
            $pengajuan->id => $this->penilaian->rekap($pengajuan),
        ]);

        return view('admin.berita-acara', compact('pengajuans', 'rekap'));
    }

    public function draft(Pengajuan $pengajuan): RedirectResponse
    {
        return $this->simpan($pengajuan, false);
    }

    public function publish(Pengajuan $pengajuan): RedirectResponse
    {
        return $this->simpan($pengajuan, true);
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
            $pathLama = DB::transaction(function () use ($pengajuan, $terbit, $disk, $path) {
                $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail()->load(PenilaianSidang::RELASI);
                abort_unless($pengajuan->jenis_pengajuan === 'sidang skripsi', 404);
                $berita = $pengajuan->beritaAcara;
                if ($berita?->status === 'terbit') {
                    abort_unless($terbit, 409, 'Berita acara sudah terbit.');

                    return null;
                }

                $rekap = $this->penilaian->rekap($pengajuan);
                if (! $rekap['lengkap']) {
                    throw ValidationException::withMessages(['berita_acara' => 'Penilaian seluruh dewan penguji harus lengkap.']);
                }
                if ($terbit && $berita?->status !== 'draft') {
                    throw ValidationException::withMessages(['berita_acara' => 'Buat draf berita acara terlebih dahulu.']);
                }
                $nomor = $berita?->nomor ?? 'BA-'.now()->year.'-'.$pengajuan->id;
                $baris = [
                    'BERITA ACARA SIDANG SKRIPSI',
                    ($terbit ? 'Terbit' : 'DRAF').' | Nomor '.$nomor,
                    'Mahasiswa: '.$pengajuan->mahasiswa?->nama_mahasiswa.' | NIM: '.$pengajuan->mahasiswa?->nim,
                    'Judul: '.$pengajuan->judul_penelitian,
                    'Tanggal sidang: '.($pengajuan->jadwal?->tanggal_jadwal?->format('d-m-Y') ?? '-'),
                    'Nilai akhir: '.number_format($rekap['nilai_akhir'], 2),
                    'Keputusan: '.$rekap['keputusan'],
                    '',
                ];
                foreach ($rekap['panel'] as $role => $anggota) {
                    $baris[] = ucfirst($role).' - '.$anggota['dosen'].': '.number_format($anggota['nilai'], 2);
                    if (filled($anggota['catatan'])) {
                        $baris[] = 'Catatan revisi: '.$anggota['catatan'];
                    }
                }

                abort_unless($disk->put($path, $this->pdf->render($baris)), 500);
                $pengajuan->beritaAcara()->updateOrCreate([], [
                    'nomor' => $nomor,
                    'status' => $terbit ? 'terbit' : 'draft',
                    'keputusan' => $rekap['keputusan'],
                    'nilai_akhir' => $rekap['nilai_akhir'],
                    'file_path' => $path,
                    'published_at' => $terbit ? now() : null,
                ]);

                return $berita?->file_path;
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        if ($pathLama) {
            $disk->delete($pathLama);
        }

        return back()->with('success', $terbit ? 'Berita acara terbit.' : 'Draf berita acara tersedia.');
    }
}
