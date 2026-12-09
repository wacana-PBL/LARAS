<?php

namespace App\Http\Controllers;

use App\Models\Detail_Penilaian;
use App\Models\Pengajuan;
use Illuminate\Support\Facades\Auth;

class Dashboard extends Controller
{
    public function mahasiswa(){
        $id = Auth::user()->mahasiswa?->id;
        $penilaian = Detail_Penilaian::where('id_mahasiswa', $id)->get('nilai_skor')->first();
        $pengajuan = Pengajuan::leftJoin('jadwals', 'pengajuans.id', '=', 'jadwals.id_pengajuan')
        ->where('pengajuans.id_mahasiswa', $id)
        ->select('pengajuans.status_pengajuan', 'jadwals.tanggal_jadwal')
        ->first();

        $status = $pengajuan?->status_pengajuan;
        $jadwal = $pengajuan?->tanggal_jadwal;

        $penguji = Detail_Penilaian::leftJoin('penilaians', 'detail_penilaians.id_penilaian', '=', 'penilaians.id')
        ->where('detail_penilaians.id_mahasiswa', $id)
        ->select('id_penguji_1', 'id_penguji_2', 'id_penguji_3')
        ->first();

        $penguji_1 = $penguji?->id_penguji_1;
        $penguji_2 = $penguji?->id_penguji_2;
        $penguji_3 = $penguji?->id_penguji_3;
        return view('mahasiswa.dashboard', compact('penilaian', 'status', 'jadwal', 'penguji_1', 'penguji_2', 'penguji_3'))->with('200', 'dashboard berhasil dibuat!');

    }

    public function admin(){

    }

    public function dosen(){
    $id = Auth::user()->dosen?->id;
    }
}
