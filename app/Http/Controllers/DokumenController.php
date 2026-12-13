<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDokumenRequest;
use App\Http\Requests\UpdateDokumenRequest;
use App\Models\Dokumen;
use App\Models\Pengajuan;
use App\Services\PersyaratanSempro;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    public function __construct(private PersyaratanSempro $persyaratan) {}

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
        $bimbingan = $this->persyaratan->pastikanBolehDaftar($mahasiswa);

        $file = $request->file('file');
        $path = $file ? $file->store('dokumen/sempro', 'local') : null;
        if ($file) {
            abort_unless($path, 500);
        }

        try {
            $result = DB::transaction(function () use ($mahasiswa, $bimbingan, $request, $file, $path) {
                $mahasiswa->newQuery()->whereKey($mahasiswa->id)->lockForUpdate()->firstOrFail();
                $pengajuan = Pengajuan::firstOrCreate(
                    ['id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'seminar proposal', 'is_active' => true],
                    [
                        'judul_penelitian' => $request->validated('judul_penelitian'),
                        'semester' => $bimbingan->semester,
                        'tahun_ajaran' => $bimbingan->tahun_ajaran,
                        'status_pengajuan' => 'pending',
                        'usulan_dosen_pembimbing' => $bimbingan->usulan_dosen_pembimbing,
                        'id_pembimbing' => $bimbingan->id_pembimbing,
                        'status_pembimbing' => $bimbingan->id_pembimbing ? 'pending' : null,
                    ],
                );

                if (! $file) {
                    return $pengajuan;
                }

                return $pengajuan->dokumen()->create([
                    'pengunggah' => $mahasiswa->nama_mahasiswa,
                    'kategori_dokumen' => 'seminar_proposal',
                    'status_verifikasi' => 'belum diverifikasi',
                    'file_path' => $path,
                    'versi_dokumen' => $request->string('versi_dokumen'),
                    'nama_file' => $file->getClientOriginalName(),
                ]);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        if (! $request->expectsJson()) {
            return back()->with('success', 'Pendaftaran seminar proposal berhasil dikirim.');
        }

        return response()->json(['data' => $result], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Dokumen $dokumen)
    {
        abort_unless(filled($dokumen->file_path), 404);

        $disk = match (true) {
            Storage::disk('local')->exists($dokumen->file_path) => 'local',
            Storage::disk('public')->exists($dokumen->file_path) => 'public',
            default => null,
        };

        abort_if($disk === null, 404);

        return Storage::disk($disk)->download(
            $dokumen->file_path,
            $dokumen->nama_file ?: basename($dokumen->file_path)
        );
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
        $disk = Storage::disk('local')->exists($dokumen->file_path) ? 'local' : 'public';
        Storage::disk($disk)->delete($dokumen->file_path);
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
