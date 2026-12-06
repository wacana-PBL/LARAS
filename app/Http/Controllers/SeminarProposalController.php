<?php

namespace App\Http\Controllers;

use App\Models\Seminar_Proposal;
use App\Http\Requests\StoreSeminar_ProposalRequest;
use App\Http\Requests\UpdateSeminar_ProposalRequest;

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
    public function create()
    {
        return view('mahasiswa.pendaftaran-sempro');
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
