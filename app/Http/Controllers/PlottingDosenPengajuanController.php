<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Services\PenilaianSidang;
use App\Services\Penjadwalan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlottingDosenPengajuanController extends Controller
{
    public function index(Request $request)
    {
        $roles = ['pembimbing' => 'Pembimbing', 'penguji 1' => 'Penguji 1', 'penguji 2' => 'Penguji 2', 'penguji 3' => 'Penguji 3'];
        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $rawJenis = $request->query('jenis');
        $jenis = is_string($rawJenis) && in_array($rawJenis, ['all', 'bimbingan', 'seminar proposal', 'sidang skripsi'], true) ? $rawJenis : 'all';
        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) && in_array($rawStatus, ['all', 'unassigned', 'approved', 'pending', 'rejected'], true) ? $rawStatus : 'all';
        $rawSort = $request->query('sort');
        $sort = is_string($rawSort) && in_array($rawSort, ['default', 'unassigned-first', 'approved-first', 'nama-asc'], true) ? $rawSort : 'default';

        $filters = [
            'q' => $search,
            'jenis' => $jenis,
            'status' => $status,
            'sort' => $sort,
        ];

        $unassignedCondition = collect(Pengajuan::ROLE_COLUMNS)
            ->map(fn (array $columns) => "({$columns[0]} IS NULL OR {$columns[1]} = 'ditolak')")
            ->implode(' AND ');

        $query = Pengajuan::with(['mahasiswa', 'beritaAcara'])
            ->where('is_active', true)
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $query) use ($like) {
                    $query->whereRaw('LOWER(judul_penelitian) LIKE ?', [$like])
                        ->orWhereHas('mahasiswa', fn (Builder $student) => $student
                            ->whereRaw('LOWER(nama_mahasiswa) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(nim) LIKE ?', [$like]));
                });
            })
            ->when($jenis !== 'all', function (Builder $query) use ($jenis) {
                match ($jenis) {
                    'bimbingan' => $query->whereIn('jenis_pengajuan', ['pembimbing', 'bimbingan']),
                    'seminar proposal' => $query->where('jenis_pengajuan', 'seminar proposal'),
                    'sidang skripsi' => $query->whereIn('jenis_pengajuan', ['sidang skripsi', 'skripsi']),
                };
            })
            ->when($status !== 'all', function (Builder $query) use ($status) {
                if ($status === 'unassigned') {
                    foreach (Pengajuan::ROLE_COLUMNS as [$idColumn, $statusColumn]) {
                        $query->where(fn (Builder $roleQuery) => $roleQuery
                            ->whereNull($idColumn)
                            ->orWhere($statusColumn, 'ditolak'));
                    }

                    return;
                }

                $query->where('status_pengajuan', $status);
            });

        match ($sort) {
            'unassigned-first' => $query->orderByRaw("CASE WHEN {$unassignedCondition} THEN 0 ELSE 1 END")
                ->latest('created_at')
                ->orderByDesc('id'),
            'approved-first' => $query->orderByRaw("CASE status_pengajuan WHEN 'approved' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
                ->latest('created_at')
                ->orderByDesc('id'),
            'nama-asc' => $query->orderBy(
                Mahasiswa::selectRaw('LOWER(nama_mahasiswa)')
                    ->whereColumn('mahasiswas.id', 'pengajuans.id_mahasiswa')
                    ->limit(1)
            )->orderByDesc('id'),
            default => $query->latest('created_at')->orderByDesc('id'),
        };

        $pengajuans = $query->paginate(10)->withQueryString();
        $dosens = Dosen::withCount('pengajuanPembimbingAktif')->orderBy('nama_dosen')->get();
        Pengajuan::muatDosenPeran($pengajuans->getCollection(), $dosens);

        return view('admin.plotting', compact('pengajuans', 'dosens', 'roles', 'filters'));
    }

    public function dosens()
    {
        $roles = ['pembimbing' => 'Pembimbing', 'penguji 1' => 'Penguji 1', 'penguji 2' => 'Penguji 2', 'penguji 3' => 'Penguji 3'];
        $dosens = Dosen::withCount('pengajuanPembimbingAktif')
            ->with([
                'pengajuanPembimbing.mahasiswa',
                'pengajuanPenguji1.mahasiswa',
                'pengajuanPenguji2.mahasiswa',
                'pengajuanPenguji3.mahasiswa',
            ])
            ->orderBy('nama_dosen')->get();

        return view('admin.dosen', compact('dosens', 'roles'));
    }

    public function rubrik()
    {
        return app(RubrikController::class)->index();
    }

    public function update(Request $request, Pengajuan $pengajuan)
    {
        $roles = array_keys(Pengajuan::ROLE_COLUMNS);
        $validated = $request->validate([
            'assignments' => ['present', 'array'],
            'assignments.*' => ['nullable', 'integer', 'distinct', Rule::exists('dosens', 'id')],
        ], [
            'assignments.*.distinct' => 'Satu dosen tidak dapat mengisi lebih dari satu peran pada pengajuan yang sama.',
            'assignments.*.exists' => 'Dosen yang dipilih tidak ditemukan.',
        ]);

        $assignments = collect($validated['assignments'])
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id);

        if ($assignments->count() !== $assignments->unique()->count()) {
            throw ValidationException::withMessages([
                'assignments' => 'Satu dosen tidak dapat mengisi lebih dari satu peran pada pengajuan yang sama.',
            ]);
        }

        try {
            DB::transaction(function () use ($pengajuan, $assignments, $roles) {
                $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
                abort_if($pengajuan->beritaAcara?->status === 'terbit', 409, 'Penugasan tidak dapat diubah karena berita acara sidang sudah terbit.');

                $jadwal = $pengajuan->jadwal()->lockForUpdate()->first();
                if ($jadwal) {
                    app(Penjadwalan::class)->periksa($jadwal, $pengajuan, $assignments->only($roles));
                }

                $updates = [];

                foreach ($roles as $role) {
                    [$idColumn, $statusColumn] = Pengajuan::ROLE_COLUMNS[$role];
                    $dosenId = $assignments->get($role);

                    if ($dosenId === null) {
                        $updates[$idColumn] = null;
                        $updates[$statusColumn] = null;

                        continue;
                    }

                    $dosen = Dosen::whereKey($dosenId)->lockForUpdate()->firstOrFail();

                    if ($role === 'pembimbing') {
                        $used = Pengajuan::where('id_pembimbing', $dosen->id)
                            ->where('is_active', true)
                            ->where('id', '!=', $pengajuan->id)
                            ->where(fn ($q) => $q->whereNull('status_pembimbing')->orWhere('status_pembimbing', '!=', 'ditolak'))
                            ->count();

                        if ($used >= $dosen->kuota_bimbingan) {
                            throw ValidationException::withMessages([
                                "assignments.$role" => "Kuota pembimbing {$dosen->nama_dosen} sudah penuh ({$used}/{$dosen->kuota_bimbingan}).",
                            ]);
                        }
                    }

                    $unchanged = (int) ($pengajuan->{$idColumn} ?? 0) === $dosen->id;
                    $updates[$idColumn] = $dosen->id;
                    $updates[$statusColumn] = ($unchanged && filled($pengajuan->{$statusColumn}))
                        ? $pengajuan->{$statusColumn}
                        : 'pending';
                }

                $pengajuan->update($updates);

                if ($pengajuan->jenis_pengajuan === 'sidang skripsi' && $pengajuan->penilaians()->exists()) {
                    app(PenilaianSidang::class)->simpanRekap($pengajuan);
                }
            }, 3);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return back()->withErrors($exception->errors())->withInput();
        }

        return back()->with('success', 'Penugasan dosen berhasil disimpan.');
    }
}
