<?php

namespace App\Http\Controllers;

use App\Services\NeonRealtimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NeonRealtimeController extends Controller
{
    public function __construct(private NeonRealtimeService $realtime) {}

    public function seal(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $columns = 'id, id_mahasiswa, jenis_pengajuan, judul_penelitian, status_pengajuan, is_active';

        if ($user->role === 'admin') {
            $sql = "SELECT {$columns} FROM pengajuans WHERE is_active = $1 ORDER BY id DESC LIMIT 50";
            $params = [true];
        } elseif ($user->role === 'mahasiswa') {
            $mahasiswa = $user->mahasiswa;
            abort_unless($mahasiswa, 403, 'Profil mahasiswa belum terhubung.');

            $sql = "SELECT {$columns} FROM pengajuans WHERE id_mahasiswa = $1 ORDER BY id DESC LIMIT 50";
            $params = [(int) $mahasiswa->id];
        } elseif ($user->role === 'dosen') {
            $dosen = $user->dosen;
            abort_unless($dosen, 403, 'Profil dosen belum terhubung.');

            $sql = "SELECT {$columns} FROM pengajuans WHERE id_pembimbing = $1 OR id_penguji_1 = $2 OR id_penguji_2 = $3 OR id_penguji_3 = $4 ORDER BY id DESC LIMIT 50";
            $id = (int) $dosen->id;
            $params = [$id, $id, $id, $id];
        } else {
            abort(403);
        }

        return response()->json($this->realtime->seal($sql, $params));
    }
}
