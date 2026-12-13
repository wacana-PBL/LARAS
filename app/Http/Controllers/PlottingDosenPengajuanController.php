<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Pengajuan;
use App\Services\PenilaianSidang;
use App\Services\Penjadwalan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlottingDosenPengajuanController extends Controller
{
    public function index(Request $request)
    {
        $roles = ['pembimbing' => 'Pembimbing', 'penguji 1' => 'Penguji 1', 'penguji 2' => 'Penguji 2', 'penguji 3' => 'Penguji 3'];
        $pengajuans = Pengajuan::with(['mahasiswa', 'beritaAcara', ...Pengajuan::ROLE_RELATIONS])
            ->where('is_active', true)
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = $request->string('q')->toString();
                $query->where(function ($query) use ($term) {
                    $query->where('judul_penelitian', 'like', "%{$term}%")
                        ->orWhereHas('mahasiswa', fn ($student) => $student->where('nama_mahasiswa', 'like', "%{$term}%")
                            ->orWhere('nim', 'like', "%{$term}%"));
                });
            })
            ->latest()
            ->paginate(10);
        $dosens = Dosen::withCount('pengajuanPembimbingAktif')
            ->with([
                'pengajuanPembimbing.mahasiswa',
                'pengajuanPenguji1.mahasiswa',
                'pengajuanPenguji2.mahasiswa',
                'pengajuanPenguji3.mahasiswa',
            ])
            ->orderBy('nama_dosen')->get();

        return view('admin.plotting', compact('pengajuans', 'dosens', 'roles'));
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
