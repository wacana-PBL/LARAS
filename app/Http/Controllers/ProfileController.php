<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Jadwal;
use App\Models\Pengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Admin dashboard.
     */
    public function index(): View
    {
        $counts = [
            'pending' => Pengajuan::where('is_active', true)->where('status_pengajuan', 'pending')->tidakDitolakSemuaDosen()->count(),
            'approved' => Pengajuan::siapDijadwalkan()->count(),
            'today' => Jadwal::whereDate('tanggal_jadwal', Jadwal::hariIni())->count(),
        ];

        $activities = Pengajuan::with('mahasiswa')
            ->latest('id')
            ->take(5)
            ->get()
            ->map(function (Pengajuan $pengajuan) {
                $name = $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa';

                return [
                    'name' => $name,
                    'text' => sprintf('%s mengirim pengajuan %s.', $name, Str::headline($pengajuan->jenis_pengajuan)),
                    'time' => $pengajuan->created_at?->diffForHumans() ?? '-',
                ];
            })
            ->all();

        $agenda = $this->upcomingAgenda();
        $kelulusanDashboard = Pengajuan::ringkasKelulusan();

        return view('admin.dashboard', compact('counts', 'activities', 'agenda', 'kelulusanDashboard'));
    }

    /**
     * Display the profile of the authenticated user, shaped by their role.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'mahasiswa' && $user->mahasiswa) {
            $mahasiswa = $user->mahasiswa;

            $pengajuan = Pengajuan::with([
                ...Pengajuan::ROLE_RELATIONS,
                'seminar_proposal',
                'skripsi',
                'jadwal',
            ])
                ->where('id_mahasiswa', $mahasiswa->id)
                ->where('is_active', true)
                ->latest('id')
                ->first();

            return view('mahasiswa.profile', compact('user', 'mahasiswa', 'pengajuan'));
        }

        if ($user->role === 'dosen' && $user->dosen) {
            $dosen = $user->dosen;
            $bimbinganAktif = $dosen->pengajuanPembimbingAktif()
                ->where('pengajuans.status_pembimbing', 'diterima')
                ->distinct()
                ->count('pengajuans.id_mahasiswa');

            return view('dosen.profil', compact('user', 'dosen', 'bimbinganAktif'));
        }

        return view('admin.profil', compact('user'));
    }

    /**
     * Update the authenticated user's account and role profile.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated) {
            $user->email = $validated['email'];

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($user->role === 'mahasiswa' && $user->mahasiswa) {
                $user->mahasiswa->update(Arr::only($validated, [
                    'nama_mahasiswa',
                    'program_studi',
                    'no_hp',
                    'kontak_darurat',
                    'alamat',
                ]));
            }

            if ($user->role === 'dosen' && $user->dosen) {
                $user->dosen->update(Arr::only($validated, [
                    'nama_dosen',
                    'nidn',
                    'kuota_bimbingan',
                    'no_hp',
                    'alamat',
                    'keahlian',
                ]));
            }
        });

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Agenda terdekat diambil dari tabel jadwals, sumber yang sama dengan halaman Jadwal admin.
     *
     * @return array<int, array{time: string, room: ?string, name: string, kind: string, accent: bool}>
     */
    private function upcomingAgenda(): array
    {
        return Jadwal::with('pengajuan.mahasiswa')
            ->whereDate('tanggal_jadwal', '>=', Jadwal::hariIni())
            ->orderBy('tanggal_jadwal')
            ->orderBy('waktu_mulai')
            ->take(4)
            ->get()
            ->values()
            ->map(fn (Jadwal $jadwal, int $index) => [
                'time' => $this->timeRange($jadwal->waktu_mulai, $jadwal->waktu_selesai),
                'room' => $jadwal->lokasi_jadwal,
                'name' => $jadwal->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                'kind' => Str::headline($jadwal->pengajuan?->jenis_pengajuan ?? 'Jadwal')
                    .' · '.$jadwal->tanggal_jadwal->locale('id')->translatedFormat('d M Y'),
                'accent' => $index === 0,
            ])
            ->all();
    }

    private function timeRange(?string $start, ?string $end): string
    {
        return $this->clock($start).' - '.$this->clock($end);
    }

    private function clock(?string $value): string
    {
        if (! $value) {
            return '--:--';
        }

        try {
            return Carbon::parse($value)->format('H:i');
        } catch (\Throwable) {
            return substr($value, 0, 5);
        }
    }
}
