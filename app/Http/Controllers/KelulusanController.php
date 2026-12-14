<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelulusanController extends Controller
{
    /**
     * Mahasiswa uploads the final skripsi after the admin sets the status to lulus.
     */
    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = Mahasiswa::where('id_pengguna', $request->user()->id)->firstOrFail();

        $pengajuan = Pengajuan::where('id_mahasiswa', $mahasiswa->id)
            ->where('is_active', true)
            ->latest('id')
            ->firstOrFail();

        if ($pengajuan->status_kelulusan !== 'lulus') {
            return back()->withErrors([
                'file_skripsi' => 'Skripsi final bisa diunggah setelah admin menetapkan status lulus.',
            ]);
        }

        $validated = $request->validate([
            'file_skripsi' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'bukti_revisi' => ['nullable', 'file', 'mimes:pdf,zip', 'max:10240'],
        ]);

        $versi = 'v'.($pengajuan->dokumen()
            ->where('kategori_dokumen', 'skripsi')
            ->distinct()
            ->count('versi_dokumen') + 1);

        $pengajuan->dokumen()->where('kategori_dokumen', 'skripsi')->update(['is_final' => false]);

        $fileSkripsi = $request->file('file_skripsi');
        $pengajuan->dokumen()->create([
            'pengunggah' => $mahasiswa->nama_mahasiswa,
            'kategori_dokumen' => 'skripsi',
            'status_verifikasi' => 'belum diverifikasi',
            'is_final' => true,
            'file_path' => $fileSkripsi->store('skripsi-final', 'local'),
            'versi_dokumen' => $versi,
            'nama_file' => $fileSkripsi->getClientOriginalName(),
        ]);

        if ($request->hasFile('bukti_revisi')) {
            $bukti = $request->file('bukti_revisi');
            $pengajuan->dokumen()->create([
                'pengunggah' => $mahasiswa->nama_mahasiswa,
                'kategori_dokumen' => 'skripsi',
                'status_verifikasi' => 'belum diverifikasi',
                'is_final' => false,
                'file_path' => $bukti->store('skripsi-final/revisi', 'local'),
                'versi_dokumen' => $versi,
                'nama_file' => 'Bukti Revisi — '.$bukti->getClientOriginalName(),
            ]);
        }

        return back()->with('success', 'Skripsi final berhasil diunggah dan menunggu verifikasi admin.');
    }

    /**
     * Admin sets the final status (lulus) after the berita acara is issued.
     */
    public function tetapkan(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'status_kelulusan' => ['required', Rule::in(['belum lulus', 'lulus'])],
        ]);

        $lulus = $validated['status_kelulusan'] === 'lulus';

        $error = DB::transaction(function () use ($pengajuan, $validated, $lulus): ?string {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)
                ->with('beritaAcara')
                ->lockForUpdate()
                ->firstOrFail();

            if ($pengajuan->jenis_pengajuan !== 'sidang skripsi') {
                return 'Status kelulusan hanya dapat ditetapkan pada pengajuan sidang skripsi.';
            }

            if ($pengajuan->status_pengajuan !== 'approved') {
                return 'Status kelulusan hanya bisa ditetapkan pada pengajuan yang sudah disetujui.';
            }

            if ($pengajuan->status_kelulusan === 'selesai') {
                return 'Alur skripsi sudah selesai. Status kelulusan tidak bisa diubah lagi.';
            }

            if ($lulus && ! $this->beritaAcaraMengizinkanLulus($pengajuan)) {
                return 'Status lulus hanya bisa ditetapkan setelah berita acara sidang terbit dengan keputusan lulus atau lulus bersyarat.';
            }

            if (! $lulus && $pengajuan->status_kelulusan !== 'lulus') {
                return 'Status kelulusan hanya dapat dibatalkan saat berstatus lulus.';
            }

            $pengajuan->update([
                'status_kelulusan' => $validated['status_kelulusan'],
                'tanggal_lulus' => $lulus ? ($pengajuan->tanggal_lulus ?? now()->toDateString()) : null,
            ]);

            return null;
        }, 3);

        if ($error !== null) {
            return back()->withErrors(['status_kelulusan' => $error]);
        }

        return back()->with('success', $lulus
            ? 'Status lulus ditetapkan. Mahasiswa sekarang bisa mengunggah skripsi final.'
            : 'Status kelulusan dikembalikan ke belum lulus.');
    }

    /**
     * Sidang skripsi hanya boleh ditutup setelah berita acara resmi terbit dan menyatakan lulus.
     */
    private function beritaAcaraMengizinkanLulus(Pengajuan $pengajuan): bool
    {
        if ($pengajuan->jenis_pengajuan !== 'sidang skripsi') {
            return false;
        }

        $berita = $pengajuan->beritaAcara;

        return $berita?->status === 'terbit'
            && in_array($berita->keputusan, ['lulus', 'lulus bersyarat'], true);
    }

    /**
     * Admin accepts or rejects an uploaded document.
     */
    public function verifikasi(Request $request, Dokumen $dokumen): RedirectResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => ['required', Rule::in(['diterima', 'ditolak'])],
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000', 'required_if:status_verifikasi,ditolak'],
        ]);

        $dokumen->update([
            'status_verifikasi' => $validated['status_verifikasi'],
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
        ]);

        if ($dokumen->is_final && $dokumen->pengajuan) {
            $pengajuan = $dokumen->pengajuan;

            if ($validated['status_verifikasi'] === 'diterima') {
                $pengajuan->update(['status_kelulusan' => 'selesai']);
            } elseif ($pengajuan->status_kelulusan === 'selesai') {
                $pengajuan->update(['status_kelulusan' => 'lulus']);
            }
        }

        return back()->with('success', $validated['status_verifikasi'] === 'diterima'
            ? 'Dokumen diterima.'
            : 'Dokumen ditolak. Mahasiswa bisa mengunggah ulang.');
    }

    /**
     * Download an uploaded document for the owner, the admin, or an assigned dosen.
     */
    public function download(Request $request, Dokumen $dokumen): StreamedResponse
    {
        $user = $request->user();
        $pengajuan = $dokumen->pengajuan?->loadMissing('jadwal');

        $isOwner = $user->role === 'mahasiswa'
            && $user->mahasiswa !== null
            && $pengajuan !== null
            && (int) $pengajuan->id_mahasiswa === (int) $user->mahasiswa->id;

        $isAssignedDosen = $user->role === 'dosen'
            && $user->dosen !== null
            && $pengajuan !== null
            && ($pengajuan->roleForDosen($user->dosen->id) !== null
                || $pengajuan->pengujiUtamaFallback()?->id_dosen === $user->dosen->id);

        abort_unless($user->role === 'admin' || $isOwner || $isAssignedDosen, 403);
        abort_unless($dokumen->file_path && Storage::disk('local')->exists($dokumen->file_path), 404);

        $namaFile = $dokumen->nama_file ?: basename($dokumen->file_path);

        return Storage::disk('local')->download($dokumen->file_path, Str::ascii($namaFile));
    }
}
