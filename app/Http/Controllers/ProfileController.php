<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Jadwal;
use App\Models\Pengajuan;
use App\Models\Seminar_Proposal;
use App\Models\Skripsi;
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
            'pending' => Pengajuan::where('is_active', true)->where('status_pengajuan', 'pending')->count(),
            'approved' => Pengajuan::where('is_active', true)->where('status_pengajuan', 'approved')
                ->whereDoesntHave('jadwal')->whereDoesntHave('seminar_proposal')->whereDoesntHave('skripsi')->count(),
            'today' => Jadwal::whereDate('tanggal_jadwal', now()->toDateString())->count()
                + Seminar_Proposal::whereDate('tanggal_sidang', now()->toDateString())->count()
                + Skripsi::whereDate('tanggal_sidang', now()->toDateString())->count(),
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

        return view('admin.dashboard', compact('counts', 'activities', 'agenda'));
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
                'plotting_dosen_pengajuan.dosen',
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
            $bimbinganAktif = $dosen->plottingPembimbingAktif()
                ->where('status_plotting', 'diterima')
                ->count();

            return view('dosen.profil', compact('user', 'dosen', 'bimbinganAktif'));
        }

        return view('profile.edit', ['user' => $user]);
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
     * Nearest scheduled seminar/sidang for the admin dashboard.
     *
     * @return array<int, array{time: string, room: string, name: string, kind: string, accent: bool}>
     */
    private function upcomingAgenda(): array
    {
        $today = Carbon::today();

        $items = collect();

        Jadwal::with('pengajuan.mahasiswa')
            ->whereDate('tanggal_jadwal', '>=', $today)
            ->get()
            ->each(function (Jadwal $jadwal) use ($items) {
                $items->push([
                    'at' => $this->scheduledAt($jadwal->tanggal_jadwal, $jadwal->waktu_mulai),
                    'time' => $this->timeRange($jadwal->waktu_mulai, $jadwal->waktu_selesai),
                    'room' => $jadwal->lokasi_jadwal,
                    'name' => $jadwal->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                    'kind' => Str::headline($jadwal->pengajuan?->jenis_pengajuan ?? 'Jadwal'),
                ]);
            });

        Seminar_Proposal::with('pengajuan.mahasiswa')
            ->whereDate('tanggal_sidang', '>=', $today)
            ->get()
            ->each(function (Seminar_Proposal $seminar) use ($items) {
                $items->push([
                    'at' => $this->scheduledAt($seminar->tanggal_sidang, $seminar->waktu_mulai),
                    'time' => $this->timeRange($seminar->waktu_mulai, $seminar->waktu_selesai),
                    'room' => $seminar->lokasi_ruangan,
                    'name' => $seminar->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                    'kind' => 'Seminar Proposal',
                ]);
            });

        Skripsi::with('pengajuan.mahasiswa')
            ->whereDate('tanggal_sidang', '>=', $today)
            ->get()
            ->each(function (Skripsi $skripsi) use ($items) {
                $items->push([
                    'at' => $this->scheduledAt($skripsi->tanggal_sidang, $skripsi->waktu_mulai),
                    'time' => $this->timeRange($skripsi->waktu_mulai, $skripsi->waktu_selesai),
                    'room' => $skripsi->lokasi_ruangan,
                    'name' => $skripsi->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                    'kind' => 'Sidang Skripsi',
                ]);
            });

        return $items
            ->sortBy('at')
            ->take(4)
            ->values()
            ->map(fn (array $item, int $index) => [
                'time' => $item['time'],
                'room' => $item['room'],
                'name' => $item['name'],
                'kind' => $item['kind'],
                'accent' => $index === 0,
            ])
            ->all();
    }

    private function scheduledAt(Carbon $date, ?string $time): Carbon
    {
        $at = $date->copy()->startOfDay();

        if ($time) {
            try {
                $at->setTimeFromTimeString(Carbon::parse($time)->format('H:i:s'));
            } catch (\Throwable) {
                // Keep the date at midnight when the stored time is unreadable.
            }
        }

        return $at;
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
