<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePenilaianRequest;
use App\Models\Pengajuan;
use App\Services\PenilaianSidang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenilaianController extends Controller
{
    public function __construct(private PenilaianSidang $penilaian) {}

    public function index(Request $request)
    {
        $dosenId = $request->user()->dosen?->id;
        abort_unless($dosenId, 403);
        $pengajuans = Pengajuan::where('jenis_pengajuan', 'sidang skripsi')
            ->where(function ($query) use ($dosenId) {
                $query->whereHas('plotting_dosen_pengajuan', fn ($plot) => $plot->where('id_dosen', $dosenId)
                    ->where('status_plotting', '!=', 'ditolak')->whereIn('role', ['penguji 1', 'penguji 2', 'penguji 3']))
                    ->orWhere(fn ($query) => $query->whereHas('jadwal', fn ($jadwal) => $jadwal->where('pembimbing_hadir', true))
                        ->whereHas('plotting_dosen_pengajuan', fn ($plot) => $plot->where('id_dosen', $dosenId)
                            ->where('status_plotting', '!=', 'ditolak')->where('role', 'pembimbing')));
            })
            ->with('mahasiswa')->latest('id')->paginate(20);

        return view('dosen.penilaian-sidang', compact('pengajuans'));
    }

    public function show(Request $request, Pengajuan $pengajuan)
    {
        $pengajuan->load(PenilaianSidang::RELASI);
        $dosenId = $request->user()->dosen?->id;
        $this->otorisasi($pengajuan, $dosenId);

        $rubrik = $this->penilaian->rubrik($pengajuan)->map(fn ($item) => [
            'kriteria' => $item->kriteria_penilaian,
            'bobot' => $item->bobot_penilaian,
            'nilai' => $item->details->where('id_dosen', $dosenId)->sortByDesc('id')->first(),
        ]);
        $rekap = $this->penilaian->rekap($pengajuan);
        $keputusan = PenilaianSidang::KEPUTUSAN;

        if ($request->expectsJson()) {
            return response()->json(['data' => ['pengajuan' => $pengajuan->withoutRelations(), 'rubrik' => $rubrik, 'rekap' => $rekap]]);
        }

        return view('dosen.penilaian-sidang', compact('pengajuan', 'rubrik', 'rekap', 'keputusan'));
    }

    public function update(StorePenilaianRequest $request, Pengajuan $pengajuan)
    {
        $dosenId = $request->user()->dosen?->id;
        $data = $request->validated();
        $rekap = DB::transaction(function () use ($pengajuan, $dosenId, $data) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail()->load(PenilaianSidang::RELASI);
            $this->otorisasi($pengajuan, $dosenId);
            abort_if($pengajuan->beritaAcara?->status === 'terbit', 409, 'Berita acara sudah terbit.');

            $rubrik = $this->penilaian->rubrik($pengajuan);
            $scores = collect($data['scores']);
            $bawaan = $this->penilaian->rubrikBawaan();
            if ($rubrik->keys()->diff($scores->keys())->isNotEmpty()
                && $scores->keys()->sort()->values()->all() === $bawaan->keys()->all()
                && $rubrik->pluck('kriteria_penilaian')->all() === $bawaan->pluck('kriteria_penilaian')->all()
                && $rubrik->pluck('bobot_penilaian')->all() === $bawaan->pluck('bobot_penilaian')->all()) {
                $scores = $rubrik->keys()->combine($bawaan->keys()->map(fn ($id) => $scores[$id]));
            }
            if ($rubrik->keys()->diff($scores->keys())->isNotEmpty()
                || $scores->count() !== $rubrik->count()
                || (int) $rubrik->sum('bobot_penilaian') !== 100) {
                throw ValidationException::withMessages(['scores' => 'Lengkapi rubrik yang berlaku dengan total bobot 100%.']);
            }

            foreach ($rubrik as $id => $item) {
                $kriteria = $item;
                if (is_string($id)) {
                    $kriteria = $pengajuan->penilaians()->create([
                        'kriteria_penilaian' => $item->kriteria_penilaian,
                        'bobot_penilaian' => $item->bobot_penilaian,
                        'id_jadwal' => $pengajuan->jadwal?->id,
                    ]);
                } elseif ($kriteria->id_pengajuan === null) {
                    $kriteria->update(['id_pengajuan' => $pengajuan->id]);
                }
                $kriteria->details()->updateOrCreate(['id_dosen' => $dosenId], [
                    'nilai_skor' => $scores[$id],
                    'id_pengajuan' => $pengajuan->id,
                    'jenis_penilaian' => 'a',
                    'status_kelulusan' => $data['keputusan'],
                    'catatan_revisi' => $data['catatan_revisi'] ?? '',
                ]);
            }

            return $this->penilaian->simpanRekap($pengajuan);
        }, 3);

        return $request->expectsJson() ? response()->json(['data' => $rekap])
            : back()->with('success', 'Penilaian berhasil disimpan.');
    }

    /**
     * Form penilaian sempro untuk dosen (dari branch c29).
     */
    public function detailSempro(Request $request, ?Pengajuan $pengajuan = null)
    {
        if (! $pengajuan || ! $pengajuan->exists) {
            return view('dosen.detail-penilaian');
        }

        $pengajuan->load(['mahasiswa', 'penilaians.details']);
        $dosenId = $request->user()?->dosen?->id;

        if ($request->wantsJson()) {
            $rubrik = $pengajuan->penilaians()->with('details')->get();

            return response()->json(['data' => ['pengajuan' => $pengajuan, 'rubrik' => $rubrik]]);
        }

        return view('dosen.detail-penilaian', compact('pengajuan', 'dosenId'));
    }

    /**
     * Simpan nilai sempro dari dosen (dari branch c29).
     */
    public function updateSempro(StorePenilaianRequest $request, Pengajuan $pengajuan)
    {
        abort_unless($request->user()?->role === 'dosen', 403);
        $validated = $request->validated();
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403);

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

        $statusKelulusan = $weighted >= 60 ? 'lulus' : 'tidak lulus';
        $pengajuan->penilaians()->update([
            'nilai_akhir' => $weighted,
            'status_kelulusan' => $statusKelulusan,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'data' => [
                    'nilai_akhir' => round($weighted, 2),
                    'status_kelulusan' => $statusKelulusan,
                ],
            ]);
        }

        return redirect()
            ->route('dosen.detail-penilaian.form', $pengajuan->id)
            ->with('success', 'Penilaian berhasil dikirim! Nilai akhir: '.number_format($weighted, 2, ',', '.'));
    }

    private function otorisasi(Pengajuan $pengajuan, ?int $dosenId): void
    {
        abort_unless($pengajuan->jenis_pengajuan === 'sidang skripsi' && $dosenId
            && $this->penilaian->panel($pengajuan)->contains(fn ($plot) => $plot?->id_dosen === $dosenId), 404);
    }
}
