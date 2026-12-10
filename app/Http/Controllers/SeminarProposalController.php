<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSeminar_ProposalRequest;
use App\Http\Requests\UpdateSeminar_ProposalRequest;
use App\Models\Seminar_Proposal;
use App\Services\PersyaratanSempro;
use Illuminate\Http\Request;

class SeminarProposalController extends Controller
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
    public function create(Request $request, PersyaratanSempro $persyaratan)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403);
        $bimbingan = $persyaratan->pengajuanBimbingan($mahasiswa);
        $riwayatPendaftaran = $mahasiswa->pengajuan()
            ->where('jenis_pengajuan', 'seminar proposal')
            ->with(['dokumen' => fn ($dokumen) => $dokumen->latest('id')])
            ->latest('id')
            ->get();

        return view('mahasiswa.pendaftaran-sempro', [
            'jumlahKonsultasi' => $bimbingan?->konsultasi_disetujui ?? 0,
            'minimalKonsultasi' => PersyaratanSempro::MINIMAL_KONSULTASI,
            'judul' => $bimbingan?->judul_penelitian,
            'riwayatPendaftaran' => $riwayatPendaftaran,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSeminar_ProposalRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Seminar_Proposal $seminar_Proposal)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Seminar_Proposal $seminar_Proposal)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSeminar_ProposalRequest $request, Seminar_Proposal $seminar_Proposal)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Seminar_Proposal $seminar_Proposal)
    {
        //
    }
}
