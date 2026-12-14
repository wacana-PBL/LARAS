<?php

namespace App\Models;

use Database\Factories\PengajuanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Pengajuan extends Model
{
    /** @use HasFactory<PengajuanFactory> */
    use HasFactory;

    public const ROLE_COLUMNS = [
        'pembimbing' => ['id_pembimbing', 'status_pembimbing'],
        'penguji 1' => ['id_penguji_1', 'status_penguji_1'],
        'penguji 2' => ['id_penguji_2', 'status_penguji_2'],
        'penguji 3' => ['id_penguji_3', 'status_penguji_3'],
    ];

    public const ROLE_RELATIONS = ['pembimbing', 'penguji1', 'penguji2', 'penguji3'];

    public const ALASAN_DITOLAK_SEMUA_DOSEN = 'Semua dosen usulan menolak pengajuan ini. Silakan kirim pengajuan baru dengan judul atau dosen lain.';

    protected $fillable = [
        'semester', 'status_pengajuan', 'status_kelulusan', 'tanggal_lulus',
        'judul_penelitian', 'jenis_pengajuan',
        'id_mahasiswa', 'tahun_ajaran', 'usulan_dosen_pembimbing',
        'alasan_penolakan', 'is_active', 'id_judul_tawaran',
        'id_pembimbing', 'status_pembimbing',
        'id_penguji_1', 'status_penguji_1',
        'id_penguji_2', 'status_penguji_2',
        'id_penguji_3', 'status_penguji_3',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lulus' => 'date',
            'usulan_dosen_pembimbing' => 'array',
        ];
    }

    public function Detail_penilaian(): HasMany
    {
        return $this->hasMany(Detail_Penilaian::class, 'id_pengajuan', 'id');
    }

    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'id_pengajuan', 'id');
    }

    public function jadwal(): HasOne
    {
        return $this->hasOne(Jadwal::class, 'id_pengajuan', 'id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function seminar_proposal(): HasOne
    {
        return $this->hasOne(Seminar_Proposal::class, 'id_pengajuan', 'id');
    }

    public function skripsi(): HasOne
    {
        return $this->hasOne(Skripsi::class, 'id_pengajuan', 'id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'id_pengajuan', 'id');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_pengajuan');
    }

    public function beritaAcara(): HasOne
    {
        return $this->hasOne(BeritaAcara::class, 'id_pengajuan');
    }

    public function penolakanPenugasans(): HasMany
    {
        return $this->hasMany(PenolakanPenugasan::class, 'id_pengajuan');
    }

    public function judulTawaran(): BelongsTo
    {
        return $this->belongsTo(JudulTawaran::class, 'id_judul_tawaran', 'id');
    }

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_pembimbing', 'id');
    }

    public function penguji1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_penguji_1', 'id');
    }

    public function penguji2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_penguji_2', 'id');
    }

    public function penguji3(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_penguji_3', 'id');
    }

    /**
     * Isi relasi pembimbing dan penguji 1-3 untuk banyak pengajuan dengan satu query dosen,
     * menggantikan empat query terpisah dari eager loading ROLE_RELATIONS.
     *
     * @param  iterable<int, Pengajuan|null>  $pengajuans
     * @param  EloquentCollection<int, Dosen>|null  $dosens  dosen yang sudah dimuat, bila ada
     */
    public static function muatDosenPeran(iterable $pengajuans, ?EloquentCollection $dosens = null): void
    {
        $pengajuans = collect($pengajuans)->filter();
        $kolom = array_column(self::ROLE_COLUMNS, 0);
        if ($dosens === null) {
            $ids = $pengajuans->flatMap(function (Pengajuan $pengajuan) use ($kolom) {
                $roleIds = array_map(fn ($column) => $pengajuan->{$column}, $kolom);
                if ($pengajuan->relationLoaded('jadwal') && $pengajuan->jadwal?->id_dosen) {
                    $roleIds[] = $pengajuan->jadwal->id_dosen;
                }

                return $roleIds;
            })->filter()->unique()->values();
            $dosens = $ids->isEmpty() ? new EloquentCollection : Dosen::whereKey($ids->all())->get();
        }
        $dosens = $dosens->keyBy('id');

        foreach ($pengajuans as $pengajuan) {
            foreach (self::ROLE_RELATIONS as $index => $relation) {
                $pengajuan->setRelation($relation, $dosens->get($pengajuan->{$kolom[$index]}));
            }

            if ($pengajuan->relationLoaded('jadwal') && $pengajuan->jadwal && ! $pengajuan->jadwal->relationLoaded('dosen')) {
                $pengajuan->jadwal->setRelation('dosen', $dosens->get($pengajuan->jadwal->id_dosen));
            }
        }
    }

    public function dosenByRole(string $role): ?Dosen
    {
        $relation = match ($role) {
            'pembimbing' => 'pembimbing',
            'penguji 1' => 'penguji1',
            'penguji 2' => 'penguji2',
            'penguji 3' => 'penguji3',
            default => null,
        };

        return $relation ? $this->{$relation} : null;
    }

    public function dosenIdByRole(string $role): ?int
    {
        if (! isset(self::ROLE_COLUMNS[$role])) {
            return null;
        }

        [$idColumn] = self::ROLE_COLUMNS[$role];

        return $this->{$idColumn} !== null ? (int) $this->{$idColumn} : null;
    }

    public function statusByRole(string $role): ?string
    {
        if (! isset(self::ROLE_COLUMNS[$role])) {
            return null;
        }

        [, $statusColumn] = self::ROLE_COLUMNS[$role];

        return $this->{$statusColumn};
    }

    public function roleForDosen(int $dosenId): ?string
    {
        foreach (self::ROLE_COLUMNS as $role => [$idColumn]) {
            if ((int) ($this->{$idColumn} ?? 0) === $dosenId) {
                return $role;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, object{role: string, id_dosen: int, status_plotting: string, dosen: ?Dosen}>
     */
    public function assignedRoles(bool $excludeRejected = true): Collection
    {
        $items = collect();

        foreach (self::ROLE_COLUMNS as $role => [$idColumn, $statusColumn]) {
            $dosenId = $this->{$idColumn};
            if ($dosenId === null) {
                continue;
            }

            $status = $this->{$statusColumn} ?? 'pending';
            if ($excludeRejected && $status === 'ditolak') {
                continue;
            }

            $items->push((object) [
                'role' => $role,
                'id_dosen' => (int) $dosenId,
                'status_plotting' => $status,
                'dosen' => $this->dosenByRole($role),
            ]);
        }

        return $items;
    }

    /**
     * Penguji utama dari jadwal lama yang belum tersinkron ke kolom id_penguji_1.
     * Tidak dipakai jika Penguji 1 sudah terisi aktif atau dosen tersebut sudah memegang peran lain.
     *
     * @return ?object{role: string, id_dosen: int, status_plotting: string, dosen: ?Dosen}
     */
    public function pengujiUtamaFallback(): ?object
    {
        $penguji1Aktif = $this->id_penguji_1 !== null && ($this->status_penguji_1 ?? 'pending') !== 'ditolak';
        if ($penguji1Aktif) {
            return null;
        }

        $jadwal = $this->jadwal;
        if (! $jadwal || ! $jadwal->id_dosen) {
            return null;
        }

        $dosenId = (int) $jadwal->id_dosen;
        if ($this->roleForDosen($dosenId) !== null) {
            return null;
        }

        return (object) [
            'role' => 'penguji 1',
            'id_dosen' => $dosenId,
            'status_plotting' => 'pending',
            'dosen' => $jadwal->dosen,
        ];
    }

    /**
     * Ringkasan status kelulusan skripsi untuk kartu "Status Akhir Skripsi" di dashboard admin dan dosen.
     *
     * @param  EloquentCollection<int, Pengajuan>|null  $pengajuans  data yang sudah dimuat, agar tidak menambah query
     * @return array{jumlah: array<string, int>, mahasiswa: array<int, array{nama_mahasiswa: string, status_kelulusan: string}>}
     */
    public static function ringkasKelulusan(?int $idPembimbing = null, ?EloquentCollection $pengajuans = null): array
    {
        $rows = $pengajuans ?? static::with('mahasiswa')
            ->where('jenis_pengajuan', 'sidang skripsi')
            ->where('is_active', true)
            ->where('status_pengajuan', '!=', 'rejected')
            ->when($idPembimbing, fn (Builder $query) => $query->where('id_pembimbing', $idPembimbing))
            ->latest('id')
            ->get();

        $rows = $rows
            ->filter(fn (Pengajuan $row) => $row->jenis_pengajuan === 'sidang skripsi'
                && (bool) $row->is_active
                && $row->status_pengajuan !== 'rejected')
            ->unique('id_mahasiswa')
            ->values();

        $jumlah = ['belum lulus' => 0, 'lulus' => 0, 'selesai' => 0];
        $mahasiswa = [];

        foreach ($rows as $row) {
            $status = $row->status_kelulusan ?: 'belum lulus';
            $jumlah[$status] = ($jumlah[$status] ?? 0) + 1;
            $mahasiswa[] = [
                'nama_mahasiswa' => $row->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                'status_kelulusan' => $status,
            ];
        }

        return ['jumlah' => $jumlah, 'mahasiswa' => $mahasiswa];
    }

    /**
     * Buang pengajuan pembimbing yang sudah ditolak semua dosen usulan. Data lama bisa masih
     * berstatus pending karena dulu penolakan terakhir tidak mengubah status pengajuan.
     */
    public function scopeTidakDitolakSemuaDosen(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('status_pembimbing')->orWhere('status_pembimbing', '!=', 'ditolak'));
    }

    /**
     * Semua dosen usulan menolak (status pengajuan bisa masih pending pada data lama).
     */
    public function ditolakSemuaDosen(): bool
    {
        return in_array($this->jenis_pengajuan, ['pembimbing', 'bimbingan'], true) && $this->status_pembimbing === 'ditolak';
    }

    public function scopeForDosen(Builder $query, int $dosenId, bool $excludeRejected = false): Builder
    {
        return $query->where(function (Builder $outer) use ($dosenId, $excludeRejected) {
            foreach (self::ROLE_COLUMNS as [$idColumn, $statusColumn]) {
                $outer->orWhere(function (Builder $q) use ($idColumn, $statusColumn, $dosenId, $excludeRejected) {
                    $q->where($idColumn, $dosenId);
                    if ($excludeRejected) {
                        $q->where(fn (Builder $sq) => $sq->whereNull($statusColumn)->orWhere($statusColumn, '!=', 'ditolak'));
                    }
                });
            }
        });
    }

    public function scopeForExaminer(Builder $query, int $dosenId, bool $excludeRejected = true): Builder
    {
        return $query->where(function (Builder $outer) use ($dosenId, $excludeRejected) {
            foreach (['penguji 1', 'penguji 2', 'penguji 3'] as $role) {
                [$idColumn, $statusColumn] = self::ROLE_COLUMNS[$role];
                $outer->orWhere(function (Builder $q) use ($idColumn, $statusColumn, $dosenId, $excludeRejected) {
                    $q->where($idColumn, $dosenId);
                    if ($excludeRejected) {
                        $q->where(fn (Builder $sq) => $sq->whereNull($statusColumn)->orWhere($statusColumn, '!=', 'ditolak'));
                    }
                });
            }

            $outer->orWhere(function (Builder $fallback) use ($dosenId) {
                $fallback->where(fn (Builder $empty) => $empty->whereNull('id_penguji_1')->orWhere('status_penguji_1', 'ditolak'))
                    ->where(fn (Builder $q) => $q->whereNull('id_penguji_1')->orWhere('id_penguji_1', '!=', $dosenId))
                    ->where(fn (Builder $q) => $q->whereNull('id_pembimbing')->orWhere('id_pembimbing', '!=', $dosenId))
                    ->where(fn (Builder $q) => $q->whereNull('id_penguji_2')->orWhere('id_penguji_2', '!=', $dosenId))
                    ->where(fn (Builder $q) => $q->whereNull('id_penguji_3')->orWhere('id_penguji_3', '!=', $dosenId))
                    ->whereHas('jadwal', fn (Builder $jadwal) => $jadwal->where('id_dosen', $dosenId));
            });
        });
    }

    public function scopeSiapDijadwalkan(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
            ->where('status_pengajuan', 'approved')
            ->whereDoesntHave('jadwal')
            ->whereDoesntHave('seminar_proposal')
            ->whereDoesntHave('skripsi');
    }

    public function scopeWithActivePembimbing(Builder $query, ?int $dosenId = null): Builder
    {
        if ($dosenId !== null) {
            $query->where('id_pembimbing', $dosenId);
        } else {
            $query->whereNotNull('id_pembimbing');
        }

        return $query->where(fn (Builder $q) => $q->whereNull('status_pembimbing')->orWhere('status_pembimbing', '!=', 'ditolak'));
    }
}
