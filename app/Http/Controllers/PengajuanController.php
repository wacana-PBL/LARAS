<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDokumenRequest;
use App\Http\Requests\StorePengajuanRequest;
use App\Http\Requests\StoreSkripsiRequest;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\JudulTawaran;
use App\Models\Konsultasi;
use App\Models\Pengajuan;
use App\Models\PenolakanPenugasan;
use App\Services\PersyaratanSempro;
use App\Services\PersyaratanSkripsi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->tidakDitolakSemuaDosen()
            ->latest()
            ->paginate(5);

        return view('admin.verifikasi', compact('pengajuans'));
    }

    public function detail(Pengajuan $pengajuan)
    {
        $pengajuan->load(['mahasiswa', ...Pengajuan::ROLE_RELATIONS, 'konsultasi', 'dokumen', 'beritaAcara']);

        // Logbook bimbingan disimpan pada pengajuan pembimbing/sempro, bukan pada pengajuan sidang.
        $konsultasi = $pengajuan->jenis_pengajuan === 'sidang skripsi'
            ? Konsultasi::where('id_mahasiswa', $pengajuan->id_mahasiswa)
                ->with('dosen')
                ->orderBy('tanggal_konsultasi')
                ->orderBy('id')
                ->get()
            : $pengajuan->konsultasi;

        $konsultasiValid = $konsultasi
            ->filter(fn (Konsultasi $catatan) => $catatan->status_approval === 'approved'
                && $catatan->status_logbook === 'approved'
                && $catatan->status_presensi !== 'tidak_hadir')
            ->count();

        return view('admin.verifikasi-detail', compact('pengajuan', 'konsultasi', 'konsultasiValid'));
    }

    public function decide(Request $request, Pengajuan $pengajuan)
    {
        $validated = $request->validate([
            'status_pengajuan' => ['required', Rule::in(['approved', 'rejected'])],
            'alasan_penolakan' => ['required_if:status_pengajuan,rejected', 'nullable', 'string', 'max:2000'],
        ]);
        $gagal = DB::transaction(function () use ($pengajuan, $validated) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
            if ($pengajuan->status_pengajuan !== 'pending') {
                return ['status_pengajuan' => 'Pengajuan ini sudah diputuskan.'];
            }
            if ($validated['status_pengajuan'] === 'approved' && $this->judulTawaranSudahDiambil($pengajuan)) {
                return ['status_pengajuan' => 'Judul tawaran ini sudah disetujui untuk mahasiswa lain.'];
            }
            $pengajuan->update([
                'status_pengajuan' => $validated['status_pengajuan'],
                'alasan_penolakan' => $validated['status_pengajuan'] === 'rejected' ? ($validated['alasan_penolakan'] ?? null) : null,
            ]);

            return null;
        });
        if ($gagal) {
            return back()->withErrors($gagal);
        }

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
     * Simpan pengajuan pembimbing yang memilih judul tawaran dosen. Judul dan dosen usulan
     * selalu diambil dari data judul di server, bukan dari isian form.
     *
     * @param  array<string, mixed>  $validated
     */
    private function simpanPengajuanJudulTawaran(array $validated): RedirectResponse
    {
        $gagal = DB::transaction(function () use ($validated) {
            $judulTawaran = JudulTawaran::tersedia()
                ->with('dosen')
                ->whereKey($validated['id_judul_tawaran'])
                ->lockForUpdate()
                ->first();

            if (! $judulTawaran || ! $judulTawaran->dosen) {
                return 'Judul tawaran yang dipilih sudah tidak tersedia. Pilih judul lain atau isi judul sendiri.';
            }

            Pengajuan::create([
                ...$validated,
                'judul_penelitian' => $judulTawaran->judul,
                'id_judul_tawaran' => $judulTawaran->id,
                'usulan_dosen_pembimbing' => [$judulTawaran->dosen->nama_dosen],
                'id_pembimbing' => $judulTawaran->dosen->id,
                'status_pembimbing' => 'pending',
            ]);

            return null;
        });

        if ($gagal) {
            return back()->withInput()->withErrors(['id_judul_tawaran' => $gagal]);
        }

        return redirect()->route('mahasiswa.pengajuan')->with('success', 'Pengajuan pembimbing berhasil dikirim dan sedang menunggu verifikasi.');
    }

    /**
     * Judul tawaran hanya boleh disetujui untuk satu mahasiswa. Kunci baris judul agar dua
     * persetujuan bersamaan tidak sama-sama lolos.
     */
    private function judulTawaranSudahDiambil(Pengajuan $pengajuan): bool
    {
        if (! $pengajuan->id_judul_tawaran) {
            return false;
        }

        $judulTawaran = JudulTawaran::whereKey($pengajuan->id_judul_tawaran)->lockForUpdate()->first();

        return $judulTawaran?->sudahDiambil($pengajuan->id) ?? false;
    }

    /**
     * Daftar pengajuan yang ditugaskan kepada dosen yang sedang masuk.
     */
    public function dosenIndex(Request $request)
    {
        $dosen = $request->user()?->dosen;

        abort_unless($dosen, 403, 'Akun ini belum terhubung ke data dosen.');

        $pengajuans = Pengajuan::with([
            'mahasiswa',
            'beritaAcara',
            'penolakanPenugasans' => fn ($query) => $query->where('id_dosen', $dosen->id)->latest('id'),
        ])
            ->where(fn ($query) => $query->forDosen($dosen->id)
                ->orWhereHas('penolakanPenugasans', fn ($penolakan) => $penolakan->where('id_dosen', $dosen->id)))
            ->latest('id')
            ->get();
        Pengajuan::muatDosenPeran($pengajuans);

        $plots = $pengajuans
            ->map(function (Pengajuan $pengajuan) use ($dosen) {
                $role = $pengajuan->roleForDosen($dosen->id);
                // Penugasan yang ditolak lalu dialihkan ke dosen lain tetap tampil sebagai "Ditolak".
                $status = $role ? ($pengajuan->statusByRole($role) ?? 'pending') : 'ditolak';
                $role ??= $pengajuan->penolakanPenugasans->first()?->peran;

                return (object) [
                    'id' => $pengajuan->id,
                    'pengajuan' => $pengajuan,
                    'role' => $role,
                    'status_plotting' => $status,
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

        $gagal = DB::transaction(function () use ($pengajuan, $dosen, $validated) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
            $role = $pengajuan->roleForDosen($dosen->id);

            abort_unless($role, 403, 'Penugasan ini bukan milik Anda.');
            abort_if($pengajuan->beritaAcara?->status === 'terbit', 409, 'Status penugasan tidak dapat diubah karena berita acara sudah terbit.');

            if ($validated['status_plotting'] === 'ditolak') {
                PenolakanPenugasan::firstOrCreate(['id_pengajuan' => $pengajuan->id, 'id_dosen' => $dosen->id, 'peran' => $role]);
            }

            if ($role === 'pembimbing' && $validated['status_plotting'] === 'diterima') {
                if ($this->judulTawaranSudahDiambil($pengajuan)) {
                    return 'Judul tawaran ini sudah disetujui untuk mahasiswa lain.';
                }
                $updates = ['status_pembimbing' => 'diterima'];
                if (! in_array($pengajuan->jenis_pengajuan, ['seminar proposal', 'sidang skripsi'], true)) {
                    $updates['status_pengajuan'] = 'approved';
                }

                $pengajuan->update($updates);

                return null;
            }

            if ($role === 'pembimbing' && $validated['status_plotting'] === 'ditolak') {
                if (in_array($pengajuan->jenis_pengajuan, ['seminar proposal', 'sidang skripsi'], true)) {
                    $pengajuan->update([
                        'status_pembimbing' => 'ditolak',
                        'status_pengajuan' => 'rejected',
                    ]);

                    return null;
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
                    // Semua dosen usulan (termasuk dosen judul tawaran) menolak: pengajuan selesai sebagai ditolak.
                    $updates['status_pembimbing'] = 'ditolak';
                    $updates['status_pengajuan'] = 'rejected';
                    $updates['alasan_penolakan'] = Pengajuan::ALASAN_DITOLAK_SEMUA_DOSEN;
                }

                $pengajuan->update($updates);

                return null;
            }

            [, $statusColumn] = Pengajuan::ROLE_COLUMNS[$role];
            $pengajuan->update([$statusColumn => $validated['status_plotting']]);

            return null;
        }, 3);

        if ($gagal) {
            return back()->withErrors(['status_plotting' => $gagal]);
        }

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
                ->with('judulTawaran.dosen:id,nama_dosen')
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
            'judulTawarans' => JudulTawaran::tersedia()->with('dosen:id,nama_dosen')->orderBy('judul')->get(),
            'semester' => old('semester', $pengajuan?->semester ?? 1),
            'tahunAjaran' => old('tahun_ajaran', $pengajuan?->tahun_ajaran ?? now()->year),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePengajuanRequest $request, PersyaratanSkripsi $persyaratanSkripsi)
    {
        $validated = $request->validated();
        if ($validated['jenis_pengajuan'] === 'sidang skripsi') {
            $mahasiswa = $request->user()->mahasiswa;
            abort_unless($request->user()->role === 'mahasiswa' && $mahasiswa, 403);
            $persyaratanSkripsi->daftarkan($mahasiswa);

            return redirect()->route('mahasiswa.pendaftaran.skripsi')->with('success', 'Pendaftaran sidang skripsi berhasil dikirim.');
        }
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
        if ($validated['jenis_pengajuan'] === 'pembimbing' && ! empty($validated['id_judul_tawaran'])) {
            return $this->simpanPengajuanJudulTawaran($validated);
        }
        unset($validated['id_judul_tawaran']);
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
                };

                $subRequest = $formRequestClass::createFrom($request);
                $subRequest->setContainer(app())->validateResolved();

                return app($controllerClass)->store($subRequest);
            });
        } elseif ($validated['jenis_pengajuan'] == 'bimbingan' ||
        $validated['jenis_pengajuan'] == 'seminar proposal') {

            if ($validated['jenis_pengajuan'] == 'seminar proposal') {
                $mahasiswa = $request->user()->mahasiswa;
                abort_unless($mahasiswa && $mahasiswa->id === (int) $validated['id_mahasiswa'], 403);
                app(PersyaratanSempro::class)->pastikanBolehDaftar($mahasiswa);
            }

            Pengajuan::create($validated);

            return redirect()->route('dashboard')->with('success', 'Pengajuan berhasil dikirim.');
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
     * Remove the specified resource from storage.
     */
    public function destroy(Pengajuan $pengajuan)
    {
        //
    }
}
