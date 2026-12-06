<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Http\Requests\StoreDokumenRequest;
use App\Http\Requests\UpdateDokumenRequest;
use App\Models\Pengajuan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDokumenRequest $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403);
        $pengajuan = Pengajuan::firstOrCreate(
            ['id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'seminar proposal'],
            ['judul_penelitian' => $request->string('judul_penelitian'), 'semester' => 'aktif', 'tahun_ajaran' => now()->year, 'status_pengajuan' => 'pending'],
        );
        $file = $request->file('file');
        $path = $file->store('dokumen/sempro', 'public');
        $dokumen = $pengajuan->dokumen()->create([
            'pengunggah' => $request->user()->name,
            'kategori_dokumen' => 'seminar_proposal',
            'status_verifikasi' => 'belum diverifikasi',
            'file_path' => $path,
            'versi_dokumen' => $request->string('versi_dokumen'),
            'nama_file' => $file->getClientOriginalName(),
        ]);
        return response()->json(['data' => $dokumen], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Dokumen $dokumen)
    {
        return response()->download(Storage::disk('public')->path($dokumen->file_path), $dokumen->nama_file);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Dokumen $dokumen)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDokumenRequest $request, Dokumen $dokumen)
    {
        return $this->verify($request, $dokumen);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Dokumen $dokumen)
    {
        Storage::disk('public')->delete($dokumen->file_path);
        $dokumen->delete();
        return response()->noContent();
    }

    public function verify(UpdateDokumenRequest $request, Dokumen $dokumen)
    {
        $dokumen->update([
            'status_verifikasi' => $request->string('status_verifikasi'),
            'alasan_verifikasi' => $request->input('alasan_verifikasi'),
        ]);
        return response()->json(['data' => $dokumen->fresh()]);
    }
}
