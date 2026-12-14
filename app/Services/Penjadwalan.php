<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Pengajuan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Penjadwalan
{
    public function simpan(array $data, ?Jadwal $existing = null): Jadwal
    {
        return DB::transaction(function () use ($data, $existing) {
            $pengajuan = Pengajuan::whereKey($data['id_pengajuan'])->lockForUpdate()->firstOrFail();
            abort_if($pengajuan->beritaAcara?->status === 'terbit', 409, 'Jadwal tidak dapat diubah karena berita acara sudah terbit.');
            if (empty($data['id_dosen'])) {
                $activeByRole = $pengajuan->assignedRoles()->pluck('id_dosen', 'role');
                $data['id_dosen'] = $activeByRole->get('penguji 1')
                    ?? $activeByRole->get('penguji 2')
                    ?? $activeByRole->get('penguji 3')
                    ?? $activeByRole->get('pembimbing');
            }
            if (empty($data['id_dosen'])) {
                throw ValidationException::withMessages([
                    'id_dosen' => 'Dosen penguji utama belum ditetapkan. Silakan plotting penguji terlebih dahulu atau pilih penguji utama.',
                ]);
            }
            $this->sinkronkanPengujiUtama($pengajuan, (int) $data['id_dosen']);
            $jadwal = $existing ? Jadwal::whereKey($existing->id)->lockForUpdate()->firstOrFail() : new Jadwal;
            if ($jadwal->exists && (int) $jadwal->id_pengajuan !== (int) $pengajuan->id) {
                $pengajuanLama = $jadwal->pengajuan()->lockForUpdate()->first();
                abort_if($pengajuanLama?->beritaAcara?->status === 'terbit', 409, 'Jadwal tidak dapat diubah karena berita acara sudah terbit.');
            }
            if (! empty($data['id_ruangan'])) {
                $room = DB::table('ruangans')->where('id', $data['id_ruangan'])->lockForUpdate()->firstOrFail();
            } else {
                $rawLokasi = trim((string) ($data['lokasi_jadwal'] ?? ''));
                if ($rawLokasi === '') {
                    throw ValidationException::withMessages([
                        'lokasi_jadwal' => 'Ruangan sidang wajib dipilih atau diisi secara manual.',
                    ]);
                }

                $normalized = mb_strtolower($rawLokasi);
                $room = DB::table('ruangans')
                    ->whereRaw('LOWER(kode_ruangan) = ?', [$normalized])
                    ->lockForUpdate()
                    ->first();

                if (! $room) {
                    $now = now();
                    DB::table('ruangans')->insertOrIgnore([
                        'kode_ruangan' => $rawLokasi,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $room = DB::table('ruangans')
                        ->whereRaw('LOWER(kode_ruangan) = ?', [$normalized])
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }
            $data['id_ruangan'] = $room->id;
            $data['lokasi_jadwal'] = $room->kode_ruangan;
            $data['pembimbing_hadir'] = (bool) ($data['pembimbing_hadir'] ?? $jadwal->pembimbing_hadir ?? false);
            foreach (['waktu_mulai', 'waktu_selesai'] as $field) {
                $data[$field] = substr($data[$field], 0, 5).':00';
            }
            $jadwal->fill($data);
            $roles = $pengajuan->assignedRoles()->pluck('id_dosen', 'role');
            $this->periksa($jadwal, $pengajuan, $roles);
            if (Jadwal::where('id_pengajuan', $pengajuan->id)->when($jadwal->exists, fn ($q) => $q->whereKeyNot($jadwal->id))->exists()) {
                throw ValidationException::withMessages(['id_pengajuan' => 'Pengajuan ini sudah memiliki jadwal.']);
            }
            $jadwal->save();
            foreach ([$pengajuan, $pengajuanLama ?? null] as $sidang) {
                if ($sidang?->jenis_pengajuan === 'sidang skripsi' && $sidang->penilaians()->exists()) {
                    app(PenilaianSidang::class)->simpanRekap($sidang);
                }
            }

            return $jadwal;
        }, 3);
    }

    /**
     * Penguji utama pada jadwal harus juga tercatat sebagai penguji di plotting. Tanpa ini penguji utama hanya
     * terlihat di jadwal, tetapi tidak bisa mengisi nilai karena otorisasi penilaian membaca panel plotting.
     */
    private function sinkronkanPengujiUtama(Pengajuan $pengajuan, int $dosenId): void
    {
        if (! in_array($pengajuan->jenis_pengajuan, ['seminar proposal', 'sidang skripsi'], true)) {
            return;
        }

        $sudahDiplot = $pengajuan->assignedRoles()->contains(fn ($plot) => (int) $plot->id_dosen === $dosenId);
        if ($sudahDiplot || (int) ($pengajuan->id_pembimbing ?? 0) === $dosenId) {
            return;
        }

        foreach (['penguji 1', 'penguji 2', 'penguji 3'] as $role) {
            [$idColumn, $statusColumn] = Pengajuan::ROLE_COLUMNS[$role];

            if ($pengajuan->{$idColumn} === null || $pengajuan->{$statusColumn} === 'ditolak') {
                $pengajuan->update([$idColumn => $dosenId, $statusColumn => 'pending']);

                return;
            }
        }

        throw ValidationException::withMessages([
            'id_dosen' => 'Penguji utama harus salah satu dosen yang sudah di-plotting. Plotting dosen ini dulu, lalu buat jadwal.',
        ]);
    }

    public function periksa(Jadwal $jadwal, Pengajuan $pengajuan, Collection $roles): void
    {
        if ($roles->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['assignments' => 'Satu dosen hanya dapat mengisi satu peran.']);
        }
        if (($pengajuan->jenis_pengajuan === 'seminar proposal' && ! $jadwal->pembimbing_hadir)
            || ($jadwal->pembimbing_hadir && ! $roles->has('pembimbing'))) {
            throw ValidationException::withMessages(['pembimbing_hadir' => 'Tetapkan pembimbing dan konfirmasi kehadirannya untuk jadwal ini.']);
        }

        $participants = $this->peserta($jadwal, $roles);
        Dosen::whereKey($participants->all())->orderBy('id')->lockForUpdate()->get();
        $overlaps = Jadwal::where('tanggal_jadwal', $jadwal->tanggal_jadwal)
            ->where('waktu_mulai', '<', $jadwal->waktu_selesai)
            ->where('waktu_selesai', '>', $jadwal->waktu_mulai)
            ->when($jadwal->exists, fn ($q) => $q->whereKeyNot($jadwal->id))
            ->with(['pengajuan'])
            ->lockForUpdate()->get();

        foreach ($overlaps as $other) {
            $sameRoom = ($jadwal->id_ruangan !== null && $other->id_ruangan !== null)
                ? (int) $other->id_ruangan === (int) $jadwal->id_ruangan
                : (filled($jadwal->lokasi_jadwal) && filled($other->lokasi_jadwal)
                    && mb_strtolower(trim((string) $other->lokasi_jadwal)) === mb_strtolower(trim((string) $jadwal->lokasi_jadwal)));

            if ($sameRoom) {
                throw ValidationException::withMessages(['id_ruangan' => 'Ruangan sudah digunakan pada rentang waktu tersebut.']);
            }
            $otherRoles = $other->pengajuan->assignedRoles()->pluck('id_dosen', 'role');
            if ($participants->intersect($this->peserta($other, $otherRoles))->isNotEmpty()) {
                throw ValidationException::withMessages(['id_dosen' => 'Dosen sudah memiliki jadwal pada rentang waktu tersebut.']);
            }
        }
    }

    private function peserta(Jadwal $jadwal, Collection $roles): Collection
    {
        $ids = $roles->values()->push($jadwal->id_dosen);
        if ($jadwal->pembimbing_hadir === false) {
            $ids = $ids->reject(fn ($id) => $id == $roles->get('pembimbing'));
        }

        return $ids->filter()->unique()->values();
    }
}
