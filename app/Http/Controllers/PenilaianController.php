<?php

namespace App\Http\Controllers;

use App\Models\Penilaian;
use App\Http\Requests\StorePenilaianRequest;
use App\Http\Requests\UpdatePenilaianRequest;
use App\Models\Dosen;
use App\Models\Pengajuan;
use Illuminate\Http\Request;

class PenilaianController extends Controller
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
        return view('admin.penilaian.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePenilaianRequest $request)
    {
        Penilaian::create($request->validated());
        return redirect()->back()->with('success', 'Penilaian berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Pengajuan $pengajuan)
    {
        $rubrik = $pengajuan->penilaians()->with('details')->get();
        return response()->json(['data' => ['pengajuan' => $pengajuan, 'rubrik' => $rubrik]]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Penilaian $penilaian)
    {

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StorePenilaianRequest $request, Pengajuan $pengajuan)
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403);
        $validated = $request->validated();
        foreach ($validated['scores'] as $criterionId => $score) {
            $criterion = $pengajuan->penilaians()->findOrFail($criterionId);
            $criterion->details()->updateOrCreate(['id_dosen' => $dosen->id], [
                'nilai_skor' => $score,
                'id_pengajuan' => $pengajuan->id,
                'jenis_penilaian' => 'a',
                'status_kelulusan' => 'lulus',
                'catatan_revisi' => $validated['catatan_revisi'] ?? null,
            ]);
        }
        $details = $pengajuan->detail_penilaian()->get();
        $weighted = $pengajuan->penilaians()->get()->sum(function ($criterion) use ($details) {
            $average = $details->where('id_penilaian', $criterion->id)->avg('nilai_skor') ?? 0;
            return $average * ((float) $criterion->bobot_penilaian / 100);
        });
        $pengajuan->penilaians()->update(['nilai_akhir' => $weighted, 'status_kelulusan' => $weighted >= 60 ? 'lulus' : 'tidak lulus']);
        return response()->json(['data' => ['nilai_akhir' => round($weighted, 2), 'status_kelulusan' => $weighted >= 60 ? 'lulus' : 'tidak lulus']]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Penilaian $penilaian)
    {
        $penilaian->delete();
        return redirect()->back()->with('success', 'Penilaian berhasil dihapus.');
    }
}
