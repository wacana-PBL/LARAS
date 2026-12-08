<?php

namespace App\Http\Controllers;

use App\Models\Detail_Penilaian;
use App\Http\Requests\StoreDetail_PenilaianRequest;
use App\Http\Requests\UpdateDetail_PenilaianRequest;

class DetailPenilaianController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $penilaian = Detail_Penilaian::get();
        return view('admin.detail_penilaian', compact('penilaian'));

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.detail_penilaian.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDetail_PenilaianRequest $request)
    {
        Detail_Penilaian::create($request->validated());
        return redirect()->back()->with('success', 'Detail Penilaian berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Detail_Penilaian $detail_Penilaian)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Detail_Penilaian $detail_Penilaian)
    {
        $penilaian = Detail_Penilaian::where('id', $detail_Penilaian->id)
        ->get()
        ->firstOrFail();
        return view('admin.detail_penilaian.edit', compact('penilaian'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDetail_PenilaianRequest $request, Detail_Penilaian $detail_Penilaian)
    {
        $detail_Penilaian->update($request->validated());
        return redirect()->back()->with('success', 'Detail Penilaian berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Detail_Penilaian $detail_Penilaian)
    {
        $penilaian = Detail_Penilaian::where('id', $detail_Penilaian->id)
        ->get()
        ->firstOrFail();
        $penilaian->delete();
        return redirect()->back()->with('success', 'Detail Penilaian berhasil dihapus.');
    }
}
