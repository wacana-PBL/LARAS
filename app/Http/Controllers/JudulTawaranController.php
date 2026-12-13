<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\JudulTawaran;
use Illuminate\Http\Request;

class JudulTawaranController extends Controller
{
    /**
     * Daftar judul tawaran milik dosen yang sedang masuk, beserta form tambah.
     */
    public function index(Request $request)
    {
        return $this->tampilkan($this->dosenAktif($request));
    }

    public function store(Request $request)
    {
        $dosen = $this->dosenAktif($request);

        $dosen->judulTawarans()->create([...$this->validasi($request), 'is_active' => true]);

        return redirect()->route('dosen.judul-tawaran')->with('success', 'Judul tawaran berhasil ditambahkan.');
    }

    public function edit(Request $request, JudulTawaran $judulTawaran)
    {
        $dosen = $this->dosenAktif($request);
        $this->pastikanMilik($dosen, $judulTawaran);

        return $this->tampilkan($dosen, $judulTawaran);
    }

    public function update(Request $request, JudulTawaran $judulTawaran)
    {
        $dosen = $this->dosenAktif($request);
        $this->pastikanMilik($dosen, $judulTawaran);

        $judulTawaran->update($this->validasi($request));

        return redirect()->route('dosen.judul-tawaran')->with('success', 'Judul tawaran berhasil diperbarui.');
    }

    /**
     * Nonaktifkan atau aktifkan kembali judul tawaran. Judul tidak pernah dihapus agar
     * pengajuan yang sudah merujuknya tetap utuh.
     */
    public function status(Request $request, JudulTawaran $judulTawaran)
    {
        $dosen = $this->dosenAktif($request);
        $this->pastikanMilik($dosen, $judulTawaran);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $judulTawaran->update(['is_active' => (bool) $validated['is_active']]);

        return redirect()->route('dosen.judul-tawaran')->with('success', $judulTawaran->is_active
            ? 'Judul tawaran diaktifkan kembali.'
            : 'Judul tawaran dinonaktifkan dan tidak lagi ditawarkan ke mahasiswa.');
    }

    private function tampilkan(Dosen $dosen, ?JudulTawaran $judulDiubah = null)
    {
        $juduls = $dosen->judulTawarans()
            ->with(['pengajuanDisetujui.mahasiswa'])
            ->latest('id')
            ->get();

        return view('dosen.judul-tawaran', [
            'dosen' => $dosen,
            'juduls' => $juduls,
            'judulDiubah' => $judulDiubah,
        ]);
    }

    /**
     * @return array{judul: string, deskripsi: ?string}
     */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function dosenAktif(Request $request): Dosen
    {
        $dosen = $request->user()?->dosen;
        abort_unless($dosen, 403, 'Akun ini belum terhubung ke data dosen.');

        return $dosen;
    }

    private function pastikanMilik(Dosen $dosen, JudulTawaran $judulTawaran): void
    {
        abort_unless((int) $judulTawaran->id_dosen === (int) $dosen->id, 403, 'Judul tawaran ini bukan milik Anda.');
    }
}
