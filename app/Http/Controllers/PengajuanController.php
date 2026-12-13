<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDokumenRequest;
use App\Http\Requests\StoreJadwalRequest;
use App\Http\Requests\StorePengajuanRequest;
use App\Http\Requests\StoreSkripsiRequest;
use App\Http\Requests\UpdateDokumenRequest;
use App\Http\Requests\UpdateJadwalRequest;
use App\Http\Requests\UpdatePengajuanRequest;
use App\Http\Requests\UpdateSkripsiRequest;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Konsultasi;
use App\Models\Pengajuan;
use App\Services\PersyaratanSempro;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    public function queue()
    {
        $pengajuans = Pengajuan::with(['mahasiswa', ...Pengajuan::ROLE_RELATIONS, 'konsultasi'])
            ->where('is_active', true)
            ->where('status_pengajuan', 'pending')
            ->where(function ($query) {
                $query->where('jenis_pengajuan', '!=', 'seminar proposal')
                    ->orWhereNull('id_pembimbing')
                    ->orWhere('status_pembimbing', 'diterima');
            })
            ->latest()
            ->paginate(5);

        return view('admin.verifikasi', compact('pengajuans'));
    }

    public function detail(Pengajuan $pengajuan)
    {
        $pengajuan->load(['mahasiswa', ...Pengajuan::ROLE_RELATIONS, 'konsultasi', 'dokumen']);

        return view('admin.verifikasi-detail', compact('pengajuan'));
    }

    public function decide(Request $request, Pengajuan $pengajuan)
    {
        $validated = $request->validate([
            'status_pengajuan' => ['required', Rule::in(['approved', 'rejected'])],
            'alasan_penolakan' => ['required_if:status_pengajuan,rejected', 'nullable', 'string', 'max:2000'],
        ]);
        if ($pengajuan->status_pengajuan !== 'pending') {
            return back()->withErrors(['status_pengajuan' => 'Pengajuan ini sudah diputuskan.']);
        }
        $pengajuan->update([
            'status_pengajuan' => $validated['status_pengajuan'],
            'alasan_penolakan' => $validated['status_pengajuan'] === 'rejected' ? ($validated['alasan_penolakan'] ?? null) : null,
        ]);

        if ($validated['status_pengajuan'] === 'approved' && in_array($pengajuan->jenis_pengajuan, ['seminar proposal', 'sidang skripsi'], true)) {
            return redirect()
                ->route('admin.create.jadwal.form', ['pengajuan' => $pengajuan->id])
                ->with('success', 'Pengajuan disetujui. Silakan tentukan jadwal sidang.');
        }

        return redirect()->route('admin.verifikasi')->with('success', 'Keputusan verifikasi berhasil disimpan.');
    }

    /**
     * Ambil usulan pembimbing dari pengajuan bimbingan mahasiswa.
     */
    private function usulanPembimbing(Request $request): array
    {
        $mahasiswa = $request->user()?->mahasiswa;
        if (! $mahasiswa) {
            return [];
        }

        $usulan = Pengajuan::where('id_mahasiswa', $mahasiswa->id)
            ->whereIn('jenis_pengajuan', ['pembimbing', 'bimbingan'])
            ->latest('id')
            ->value('usulan_dosen_pembimbing');

        if (is_string($usulan)) {
            return array_values(array_filter(array_map('trim', explode(',', $usulan))));
        }

        return is_array($usulan) ? $usulan : [];
    }

    /**
     * Cek apakah mahasiswa masih punya pengajuan pembimbing yang pending atau disetujui.
     * Pengajuan yang ditolak admin atau ditolak semua dosen usulan tidak menghalangi pengajuan ulang.
     */
    private function masihPunyaPengajuanPembimbing(int $mahasiswaId): bool
    {
        return Pengajuan::where('id_mahasiswa', $mahasiswaId)
            ->whereIn('jenis_pengajuan', ['pembimbing', 'bimbingan'])
            ->where('is_active', true)
            ->whereIn('status_pengajuan', ['pending', 'approved'])
            ->where(fn ($query) => $query->whereNull('status_pembimbing')->orWhere('status_pembimbing', '!=', 'ditolak'))
            ->exists();
    }

    /**
     * Display a listing of the resource.
     */
    public function pending()
    {
        $pengajuan = Pengajuan::select('lokasi_ruangan', 'waktu_mulai', 'tanggal')
            ->where('status_pengajuan', 'pending')->get();
        if (Auth::user()->role == 'admin') {
            return view('admin.pengajuan', compact('pengajuan'));
        }

        return redirect()->route('mahasiswa.pengajuan');
    }

    /**
     * Daftar pengajuan yang ditugaskan kepada dosen yang sedang masuk.
     */
    public function dosenIndex(Request $request)
    {
        $dosen = $request->user()?->dosen;

        abort_unless($dosen, 403, 'Akun ini belum terhubung ke data dosen.');

        $plots = Pengajuan::with(['mahasiswa', 'beritaAcara', ...Pengajuan::ROLE_RELATIONS])
            ->forDosen($dosen->id)
            ->latest('id')
            ->get()
            ->map(function (Pengajuan $pengajuan) use ($dosen) {
                $role = $pengajuan->roleForDosen($dosen->id);

                return (object) [
                    'id' => $pengajuan->id,
                    'pengajuan' => $pengajuan,
                    'role' => $role,
                    'status_plotting' => $pengajuan->statusByRole($role) ?? 'pending',
                ];
            })
            ->values();

        return view('dosen.pengajuan', [
            'dosen' => $dosen,
            'plots' => $plots,
            'roles' => ['pembimbing' => 'Pembimbing', 'penguji 1' => 'Penguji 1', 'penguji 2' => 'Penguji 2', 'penguji 3' => 'Penguji 3'],
        ]);
    }

    /**
     * Dosen menerima atau menolak penugasan pada satu pengajuan.
     */
    public function decidePlotting(Request $request, Pengajuan $pengajuan)
    {
        $validated = $request->validate([
            'status_plotting' => ['required', Rule::in(['diterima', 'ditolak'])],
        ]);

        $dosen = $request->user()?->dosen;
        abort_unless($dosen, 403, 'Penugasan ini bukan milik Anda.');

        DB::transaction(function () use ($pengajuan, $dosen, $validated) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
            $role = $pengajuan->roleForDosen($dosen->id);

            abort_unless($role, 403, 'Penugasan ini bukan milik Anda.');
            abort_if($pengajuan->beritaAcara?->status === 'terbit', 409, 'Status penugasan tidak dapat diubah karena berita acara sudah terbit.');

            if ($role === 'pembimbing' && $validated['status_plotting'] === 'diterima') {
                $updates = ['status_pembimbing' => 'diterima'];
                if (! in_array($pengajuan->jenis_pengajuan, ['seminar proposal', 'sidang skripsi'], true)) {
                    $updates['status_pengajuan'] = 'approved';
                }

                $pengajuan->update($updates);

                return;
            }

            if ($role === 'pembimbing' && $validated['status_plotting'] === 'ditolak') {
                if (in_array($pengajuan->jenis_pengajuan, ['seminar proposal', 'sidang skripsi'], true)) {
                    $pengajuan->update([
                        'status_pembimbing' => 'ditolak',
                        'status_pengajuan' => 'rejected',
                    ]);

                    return;
                }

                $usulan = array_values(array_filter((array) ($pengajuan->usulan_dosen_pembimbing ?? [])));
                $remaining = array_values(array_filter($usulan, fn ($nama) => $nama !== $dosen->nama_dosen));
                $nextDosen = $remaining !== []
                    ? (Dosen::where('nama_dosen', $remaining[0])->first() ?? Dosen::whereIn('nama_dosen', $remaining)->first())
                    : null;

                $updates = ['usulan_dosen_pembimbing' => $remaining];
                if ($nextDosen) {
                    $updates['id_pembimbing'] = $nextDosen->id;
                    $updates['status_pembimbing'] = 'pending';
                } else {
                    $updates['status_pembimbing'] = 'ditolak';
                }

                $pengajuan->update($updates);

                return;
            }

            [, $statusColumn] = Pengajuan::ROLE_COLUMNS[$role];
            $pengajuan->update([$statusColumn => $validated['status_plotting']]);
        }, 3);

        return back()->with('success', $validated['status_plotting'] === 'diterima'
            ? 'Penugasan berhasil diterima.'
            : 'Penugasan berhasil ditolak.');
    }

    public function index() {}

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        if ($request->routeIs('pendaftaran.sidang.form')) {
            $data = Jadwal::with('pengajuan')
                ->whereHas('pengajuan', function ($query) {
                    $query->where('jenis_pengajuan', 'sidang skripsi');
                })
                ->get();

            $isFullBatch = $data->count() >= 30;

            $data->transform(function ($jadwal) use ($isFullBatch) {
                if ($isFullBatch && $jadwal->waktu_mulai) {
                    $jadwal->waktu_mulai = Carbon::parse($jadwal->waktu_mulai)
                        ->addDay()
                        ->format('H:i:s');
                }

                return $jadwal;
            });

            return view('mahasiswa.pendaftaran-sidang', compact('data'));
        }

        $mahasiswa = $request->user()->mahasiswa;

        $pengajuan = $mahasiswa
            ? Pengajuan::where('id_mahasiswa', $mahasiswa->id)
                ->whereIn('jenis_pengajuan', ['pembimbing', 'bimbingan'])
                ->latest('id')
                ->first()
            : null;

        $usulan = collect($pengajuan?->usulan_dosen_pembimbing ?? [])
            ->map(fn ($nama) => is_string($nama) ? trim($nama) : '')
            ->filter()
            ->values()
            ->all();

        return view('mahasiswa.pengajuan', [
            'mahasiswa' => $mahasiswa,
            'pengajuan' => $pengajuan,
            'usulan' => $usulan,
            'dosens' => Dosen::orderBy('nama_dosen')->get(['id', 'nama_dosen']),
            'semester' => old('semester', $pengajuan?->semester ?? 1),
            'tahunAjaran' => old('tahun_ajaran', $pengajuan?->tahun_ajaran ?? now()->year),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePengajuanRequest $request)
    {
        $validated = $request->validated();
        $usulan = $validated['usulan_dosen_pembimbing'] ?? null;
        $usulan = is_array($usulan) ? $usulan : (is_string($usulan) ? explode(',', $usulan) : []);
        $usulan = array_values(array_unique(array_filter(array_map(
            fn ($nama) => is_string($nama) ? trim($nama) : '',
            $usulan,
        ))));
        $validated['usulan_dosen_pembimbing'] = $usulan ?: $this->usulanPembimbing($request);
        if ($validated['jenis_pengajuan'] === 'pembimbing' && $this->masihPunyaPengajuanPembimbing((int) $validated['id_mahasiswa'])) {
            return back()->withInput()->withErrors([
                'pengajuan' => 'Kamu masih punya pengajuan pembimbing yang sedang diproses atau sudah disetujui. Pengajuan baru hanya bisa dikirim jika pengajuan sebelumnya ditolak.',
            ]);
        }
        if ($validated['jenis_pengajuan'] === 'pembimbing' && ! empty($validated['usulan_dosen_pembimbing'])) {
            $usulanList = $validated['usulan_dosen_pembimbing'];
            $dosen = Dosen::where('nama_dosen', $usulanList[0])->first()
                ?? Dosen::whereIn('nama_dosen', $usulanList)->first();
            if ($dosen) {
                $validated['id_pembimbing'] = $dosen->id;
                $validated['status_pembimbing'] = 'pending';
            }
        }
        if ($validated['jenis_pengajuan'] == 'dokumen' || $validated['jenis_pengajuan'] == 'skripsi') {
            return DB::transaction(function () use ($request, $validated) {
                $pengajuan = Pengajuan::create($validated);

                $request->merge([
                    'id_pengajuan' => $pengajuan->id,
                ]);

                [$formRequestClass, $controllerClass] = match ($validated['jenis_pengajuan']) {
                    'dokumen' => [StoreDokumenRequest::class, DokumenController::class],
                    'skripsi' => [StoreSkripsiRequest::class, SkripsiController::class],
                    default => [StoreJadwalRequest::class, JadwalController::class],
                };

                $subRequest = $formRequestClass::createFrom($request);
                $subRequest->setContainer(app())->validateResolved();

                return app($controllerClass)->store($subRequest);
            });
        } elseif ($validated['jenis_pengajuan'] == 'bimbingan' ||
        $validated['jenis_pengajuan'] == 'sidang skripsi' ||
        $validated['jenis_pengajuan'] == 'seminar proposal') {

            if ($validated['jenis_pengajuan'] == 'seminar proposal') {
                $mahasiswa = $request->user()->mahasiswa;
                abort_unless($mahasiswa && $mahasiswa->id === (int) $validated['id_mahasiswa'], 403);
                app(PersyaratanSempro::class)->pastikanBolehDaftar($mahasiswa);
            } elseif ($validated['jenis_pengajuan'] == 'sidang skripsi') {

                $konsultasi = Konsultasi::where('id_mahasiswa', Auth::user()->mahasiswa->id)
                    ->where('status_approval', 'approved')
                    ->where('status_logbook', 'approved')
                    ->where(fn ($query) => $query->whereNull('status_presensi')->orWhere('status_presensi', '!=', 'tidak_hadir'))
                    ->count() >= 13;
                if ($konsultasi) {
                    return DB::transaction(function () use ($request, $validated) {
                        $pengajuan = Pengajuan::create($validated);

                        $request->merge([
                            'id_pengajuan' => $pengajuan->id,
                        ]);

                        $jadwalRequest = StoreJadwalRequest::createFrom($request);
                        $jadwalRequest->setContainer(app())->validateResolved();

                        $jadwalController = app(JadwalController::class);

                        return $jadwalController->store($jadwalRequest);
                    });
                } else {
                    return redirect()->back()->withErrors([
                        'konsultasi' => 'Minimal 13 konsultasi yang disetujui dan tidak berstatus tidak hadir diperlukan untuk mendaftar sidang skripsi.',
                    ]);
                }
            }

            if (! $request->filled('tanggal_jadwal')) {
                Pengajuan::create($validated);

                return redirect()->route('dashboard')->with('success', 'Pengajuan berhasil dikirim.');
            }

            return DB::transaction(function () use ($request, $validated) {
                $pengajuan = Pengajuan::create($validated);

                $request->merge([
                    'id_pengajuan' => $pengajuan->id,
                ]);

                $jadwalRequest = StoreJadwalRequest::createFrom($request);
                $jadwalRequest->setContainer(app())->validateResolved();

                $jadwalController = app(JadwalController::class);

                return $jadwalController->store($jadwalRequest);
            });
        }

        Pengajuan::create($validated);

        if ($validated['jenis_pengajuan'] === 'pembimbing') {
            return redirect()->route('mahasiswa.pengajuan')->with('success', 'Pengajuan pembimbing berhasil dikirim dan sedang menunggu verifikasi.');
        }

        return redirect()->route('dashboard')->with('success', 'Pengajuan berhasil dikirim.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Pengajuan $pengajuan) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Pengajuan $pengajuan)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePengajuanRequest $request, Pengajuan $pengajuan)
    {
        $validated = $request->validated();
        if ($validated['jenis_pengajuan'] == 'dokumen' || $validated['jenis_pengajuan'] == 'skripsi') {
            return DB::transaction(function () use ($validated, $request, $pengajuan) {
                $pengajuan->update($validated);

                $request->merge([
                    'id_pengajuan' => $pengajuan->id,
                ]);
                [$formRequestClass, $controllerClass, $relationName] = match ($validated['jenis_pengajuan']) {
                    'dokumen' => [UpdateDokumenRequest::class, DokumenController::class, 'dokumen'],
                    'skripsi' => [UpdateSkripsiRequest::class, SkripsiController::class, 'skripsi'],
                };
                $subRequest = $formRequestClass::createFrom($request);
                $subRequest->setContainer(app())->validateResolved();

                $secParameter = $pengajuan->$relationName;

                return app($controllerClass)->update($subRequest, $secParameter);

            });
        } elseif ($validated['jenis_pengajuan'] == 'bimbingan' ||
        $validated['jenis_pengajuan'] == 'sidang skripsi' ||
        $validated['jenis_pengajuan'] == 'seminar proposal') {

            return DB::transaction(function () use ($validated, $request, $pengajuan) {
                $pengajuan->update($validated);

                $request->merge([
                    'id_pengajuan' => $pengajuan->id,
                ]);

                $jadwalRequest = UpdateJadwalRequest::createFrom($request);
                $jadwalRequest->setContainer(app())->validateResolved();

                $jadwal = $pengajuan->jadwal;

                $jadwalController = app(JadwalController::class);

                return $jadwalController->update($jadwalRequest, $jadwal);
            });
        } elseif ($validated['jenis_pengajuan'] == 'dosen pembimbing') {
            if ($validated['status_pengajuan'] == 'approved') {
                Dosen::whereIn('nama_dosen', $pengajuan->usulan_dosen_pembimbing)->increment('kuota_bimbingan', 1, ['role_1' => 'pembimbing']);
            }
            $pengajuan->update($validated);

            return redirect()->back()->with('200', 'pengajuan berhasil di update!');
        } elseif ($validated['jenis_pengajuan'] == 'dosen penguji') {
            if ($validated['status_pengajuan'] == 'approved') {
                Dosen::whereIn('nama_dosen', $pengajuan->usulan_dosen_pembimbing)->update(['role_2' => 'Penguji']);
            }
            $pengajuan->update($validated);

            return redirect()->back()->with('200', 'pengajuan berhasil di update!');
        }

        return redirect()->back()->with('400', 'pengajuan gagal di update');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Pengajuan $pengajuan)
    {
        //
    }
}
