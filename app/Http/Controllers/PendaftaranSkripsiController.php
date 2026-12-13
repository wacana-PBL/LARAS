<?php

namespace App\Http\Controllers;

use App\Services\PersyaratanSkripsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranSkripsiController extends Controller
{
    public function create(Request $request, PersyaratanSkripsi $persyaratan): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403);
        $kesiapan = $persyaratan->periksa($mahasiswa);
        $sempro = $kesiapan['sempro'];

        return view('mahasiswa.pendaftaran-skripsi', [
            'mahasiswa' => $mahasiswa,
            'syarat' => $kesiapan['syarat'],
            'judul' => $sempro?->judul_penelitian,
            'pembimbing' => $sempro?->pembimbing?->nama_dosen,
            'jadwal' => $kesiapan['pengajuan_aktif']?->jadwal,
            'riwayatPendaftaran' => $mahasiswa->pengajuan()->where('jenis_pengajuan', 'sidang skripsi')->latest('id')->get(),
        ]);
    }

    public function store(Request $request, PersyaratanSkripsi $persyaratan): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($request->user()->role === 'mahasiswa' && $mahasiswa, 403);
        $persyaratan->daftarkan($mahasiswa);

        return redirect()->route('mahasiswa.pendaftaran.skripsi')->with('success', 'Pendaftaran sidang skripsi berhasil dikirim.');
    }
}
