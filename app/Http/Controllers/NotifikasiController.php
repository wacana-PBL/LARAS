<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    /**
     * Buka satu notifikasi: tandai dibaca lalu arahkan ke tautannya.
     */
    public function buka(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->id_pengguna === $request->user()->id, 404);

        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->update(['dibaca_pada' => now()]);
        }

        return redirect($notifikasi->tautanAman());
    }

    /**
     * Tandai semua notifikasi milik pengguna yang login sebagai dibaca.
     */
    public function bacaSemua(Request $request): JsonResponse|RedirectResponse
    {
        $jumlah = Notifikasi::query()
            ->where('id_pengguna', $request->user()->id)
            ->belumDibaca()
            ->update(['dibaca_pada' => now()]);

        return $request->expectsJson()
            ? response()->json(['ditandai' => $jumlah])
            : back();
    }
}
