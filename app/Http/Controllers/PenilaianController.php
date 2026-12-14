<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePenilaianRequest;
use App\Models\Pengajuan;
use App\Services\PenilaianSidang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenilaianController extends Controller
{
    public function __construct(private PenilaianSidang $penilaian) {}

    public function index(Request $request)
    {
        $dosenId = $request->user()->dosen?->id;
        abort_unless($dosenId, 403);
        $pengajuans = Pengajuan::whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
            ->where(function ($query) use ($dosenId) {
                $query->forExaminer($dosenId)
                    ->orWhere(fn ($query) => $query->where('jenis_pengajuan', 'sidang skripsi')
                        ->whereHas('jadwal', fn ($jadwal) => $jadwal->where('pembimbing_hadir', true))
                        ->withActivePembimbing($dosenId));
            })
            ->with(['mahasiswa', 'beritaAcara', 'penilaians.details'])->latest('id')->paginate(20);

        return view('dosen.penilaian-sidang', compact('pengajuans'));
    }

    public function show(Request $request, Pengajuan $pengajuan)
    {
        $pengajuan->load(['jadwal.dosen', ...PenilaianSidang::RELASI]);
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

    /**
     * Kirim nilai sidang skripsi. Penilaian bersifat final: sekali dikirim tidak dapat diubah,
     * sehingga hanya ada aksi simpan (store), tanpa update.
     */
    public function store(StorePenilaianRequest $request, Pengajuan $pengajuan)
    {
        $dosenId = $request->user()->dosen?->id;
        $data = $request->validated();
        $rekap = DB::transaction(function () use ($pengajuan, $dosenId, $data) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail()->load(['jadwal.dosen', ...PenilaianSidang::RELASI]);
            $this->otorisasi($pengajuan, $dosenId);
            abort_if($pengajuan->beritaAcara?->status === 'terbit', 409, 'Penilaian tidak dapat diubah karena berita acara sudah terbit.');
            if ($pengajuan->Detail_penilaian()->where('id_dosen', $dosenId)->exists()) {
                return null;
            }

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

        if ($rekap === null) {
            return ($request->expectsJson() || $request->wantsJson())
                ? response()->json(['message' => 'Penilaian sudah dikirim dan tidak dapat diubah lagi.'], 409)
                : back()->with('error', 'Penilaian sudah dikirim dan tidak dapat diubah lagi.');
        }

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

        $dosenId = $request->user()?->dosen?->id;
        abort_unless($pengajuan->jenis_pengajuan === 'seminar proposal' && $this->penilaian->bolehMenilai($pengajuan, $dosenId), 404);

        $pengajuan->load(['mahasiswa', 'beritaAcara', 'jadwal.dosen', 'jadwal.penilaian.details', 'penilaians.details']);
        $rubrik = $this->penilaian->rubrik($pengajuan);
        $sudahDinilai = $pengajuan->Detail_penilaian()->where('id_dosen', $dosenId)->exists();

        if ($request->wantsJson()) {
            return response()->json(['data' => ['pengajuan' => $pengajuan, 'rubrik' => $rubrik->values(), 'sudah_dinilai' => $sudahDinilai]]);
        }

        return view('dosen.detail-penilaian', compact('pengajuan', 'dosenId', 'rubrik', 'sudahDinilai'));
    }

    /**
     * Kirim nilai sempro dari dosen. Sama seperti sidang, nilai final setelah dikirim.
     */
    public function storeSempro(Request $request, Pengajuan $pengajuan)
    {
        abort_unless($request->user()?->role === 'dosen', 403);
        $validated = $request->validate([
            'scores' => ['required', 'array', 'min:1'],
            'scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'keputusan' => ['nullable', Rule::in(PenilaianSidang::KEPUTUSAN)],
            'catatan_revisi' => ['nullable', 'string', 'max:255'],
        ]);
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403);

        $pengajuan->load(['jadwal.dosen', 'jadwal.penilaian.details', 'penilaians.details']);
        $rubrik = $this->penilaian->rubrik($pengajuan);

        $result = DB::transaction(function () use ($pengajuan, $dosen, $validated, $rubrik) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail()->load(['jadwal.dosen']);
            abort_unless($pengajuan->jenis_pengajuan === 'seminar proposal' && $this->penilaian->bolehMenilai($pengajuan, $dosen->id), 404);
            abort_if($pengajuan->beritaAcara?->status === 'terbit', 409, 'Penilaian tidak dapat diubah karena berita acara sudah terbit.');
            if ($pengajuan->Detail_penilaian()->where('id_dosen', $dosen->id)->exists()) {
                return null;
            }

            foreach ($validated['scores'] as $criterionId => $score) {
                if ($rubrik->has($criterionId) && ! $pengajuan->penilaians->contains('id', (int) $criterionId)) {
                    $template = $rubrik->get($criterionId);
                    $criterion = $pengajuan->penilaians()->firstOrCreate(
                        ['kriteria_penilaian' => $template->kriteria_penilaian],
                        [
                            'bobot_penilaian' => $template->bobot_penilaian,
                            'id_jadwal' => $pengajuan->jadwal?->id,
                        ],
                    );
                } else {
                    $criterion = $pengajuan->penilaians()->findOrFail($criterionId);
                }

                $criterion->details()->updateOrCreate(['id_dosen' => $dosen->id], [
                    'nilai_skor' => $score,
                    'id_pengajuan' => $pengajuan->id,
                    'jenis_penilaian' => 'a',
                    'status_kelulusan' => $validated['keputusan'] ?? 'lulus',
                    'catatan_revisi' => $validated['catatan_revisi'] ?? '',
                ]);
            }

            $criteria = $pengajuan->penilaians()->get();
            // Nilai lama dari dosen di luar panel (mis. pembimbing sempro) tetap tersimpan, tetapi tidak dihitung.
            $panelIds = $this->penilaian->panel($pengajuan)->filter()->pluck('id_dosen');
            $details = $pengajuan->detail_penilaian()->whereIn('id_dosen', $panelIds)->get();
            $weighted = $criteria->sum(function ($criterion) use ($details) {
                $average = $details->where('id_penilaian', $criterion->id)->avg('nilai_skor') ?? 0;

                return $average * ((float) $criterion->bobot_penilaian / 100);
            });
            $nilaiDosen = $criteria->sum(function ($criterion) use ($details, $dosen) {
                $score = $details->where('id_penilaian', $criterion->id)
                    ->where('id_dosen', $dosen->id)
                    ->sortByDesc('id')
                    ->first()?->nilai_skor ?? 0;

                return $score * ((float) $criterion->bobot_penilaian / 100);
            });
            $jumlahPenilai = $details->pluck('id_dosen')->filter()->unique()->count();

            $statusKelulusan = $validated['keputusan'] ?? ($weighted >= 60 ? 'lulus' : 'tidak lulus');
            $pengajuan->penilaians()->update([
                'nilai_akhir' => $weighted,
                'status_kelulusan' => $statusKelulusan,
            ]);
            $pengajuan->Detail_penilaian()
                ->where('id_dosen', $dosen->id)
                ->update(['status_kelulusan' => $statusKelulusan]);

            return [$weighted, $nilaiDosen, $jumlahPenilai, $statusKelulusan];
        }, 3);

        if ($result === null) {
            return ($request->expectsJson() || $request->wantsJson())
                ? response()->json(['message' => 'Penilaian sudah dikirim dan tidak dapat diubah lagi.'], 409)
                : redirect()
                    ->route('dosen.detail-penilaian.form', $pengajuan->id)
                    ->with('error', 'Penilaian sudah dikirim dan tidak dapat diubah lagi.');
        }

        [$weighted, $nilaiDosen, $jumlahPenilai, $statusKelulusan] = $result;

        if ($request->wantsJson()) {
            return response()->json([
                'data' => [
                    'nilai_dosen' => round($nilaiDosen, 2),
                    'nilai_akhir' => round($weighted, 2),
                    'status_kelulusan' => $statusKelulusan,
                ],
            ]);
        }

        $pesan = $jumlahPenilai > 1
            ? 'Penilaian berhasil dikirim! Nilai Anda: '.number_format($nilaiDosen, 2, ',', '.').' (rata-rata sementara '.$jumlahPenilai.' penilai: '.number_format($weighted, 2, ',', '.').')'
            : 'Penilaian berhasil dikirim! Nilai Anda: '.number_format($nilaiDosen, 2, ',', '.');

        return redirect()
            ->route('dosen.detail-penilaian.form', $pengajuan->id)
            ->with('success', $pesan);
    }

    private function otorisasi(Pengajuan $pengajuan, ?int $dosenId): void
    {
        abort_unless($pengajuan->jenis_pengajuan === 'sidang skripsi' && $this->penilaian->bolehMenilai($pengajuan, $dosenId), 404);
    }
}
