<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel notifikasi untuk lonceng navbar, beserta fungsi dan trigger PostgreSQL yang
     * membuat notifikasi otomatis saat pengajuan, logbook, atau jadwal berubah.
     *
     * Trigger hanya dibuat di PostgreSQL. Setiap fungsi trigger menangkap errornya sendiri
     * (RAISE WARNING), jadi kegagalan membuat notifikasi tidak pernah membatalkan simpanan data utama.
     */
    public function up(): void
    {
        if (! Schema::hasTable('notifikasis')) {
            Schema::create('notifikasis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_pengguna')->constrained('users')->cascadeOnDelete();
                $table->string('judul', 150);
                $table->text('isi');
                $table->string('tautan')->nullable();
                $table->timestamp('dibaca_pada')->nullable();
                $table->timestamps();
                $table->index(['id_pengguna', 'dibaca_pada']);
                $table->index(['id_pengguna', 'created_at']);
            });
        }

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $zonaWaktu = str_replace("'", "''", (string) config('app.timezone', 'Asia/Jakarta'));

        DB::unprepared(<<<SQL
CREATE OR REPLACE FUNCTION buat_notifikasi(p_id_pengguna bigint, p_judul text, p_isi text, p_tautan text DEFAULT NULL)
RETURNS void
LANGUAGE plpgsql
AS \$\$
DECLARE
    waktu timestamp := now() AT TIME ZONE '{$zonaWaktu}';
BEGIN
    IF p_id_pengguna IS NULL THEN
        RETURN;
    END IF;

    INSERT INTO notifikasis (id_pengguna, judul, isi, tautan, created_at, updated_at)
    VALUES (p_id_pengguna, left(p_judul, 150), p_isi, p_tautan, waktu, waktu);
END;
\$\$;

CREATE OR REPLACE FUNCTION laras_label_jenis_pengajuan(p_jenis text)
RETURNS text
LANGUAGE sql
IMMUTABLE
AS \$\$
    SELECT CASE p_jenis
        WHEN 'pembimbing' THEN 'pengajuan pembimbing'
        WHEN 'seminar proposal' THEN 'pendaftaran seminar proposal'
        WHEN 'sidang skripsi' THEN 'pendaftaran sidang skripsi'
        ELSE coalesce('pengajuan ' || p_jenis, 'pengajuan')
    END;
\$\$;

CREATE OR REPLACE FUNCTION laras_notif_pengajuan()
RETURNS trigger
LANGUAGE plpgsql
AS \$\$
DECLARE
    v_id_pengguna_mhs bigint;
    v_nama_mhs text;
    v_judul text := coalesce(NEW.judul_penelitian, '-');
    v_label text := laras_label_jenis_pengajuan(NEW.jenis_pengajuan);
    v_isi text;
    v_peran text;
    v_id_dosen_baru bigint;
    v_id_dosen_lama bigint;
BEGIN
    BEGIN
        SELECT m.id_pengguna, m.nama_mahasiswa INTO v_id_pengguna_mhs, v_nama_mhs
        FROM mahasiswas m WHERE m.id = NEW.id_mahasiswa;

        -- Status pengajuan berubah menjadi disetujui atau ditolak: kabari mahasiswa.
        IF TG_OP = 'UPDATE'
           AND NEW.status_pengajuan IS DISTINCT FROM OLD.status_pengajuan
           AND NEW.status_pengajuan IN ('approved', 'rejected') THEN
            IF NEW.status_pengajuan = 'approved' THEN
                v_isi := 'Pengajuan "' || v_judul || '" (' || v_label || ') telah disetujui.';
                PERFORM buat_notifikasi(v_id_pengguna_mhs, 'Pengajuan disetujui', v_isi, '/mahasiswa/pengajuan');
            ELSE
                v_isi := 'Pengajuan "' || v_judul || '" (' || v_label || ') ditolak.'
                    || coalesce(' Alasan: ' || nullif(trim(NEW.alasan_penolakan), ''), '');
                PERFORM buat_notifikasi(v_id_pengguna_mhs, 'Pengajuan ditolak', v_isi, '/mahasiswa/pengajuan');
            END IF;
        END IF;

        -- Dosen baru ditugaskan sebagai pembimbing atau penguji: kabari dosen tersebut.
        FOREACH v_peran IN ARRAY ARRAY['pembimbing', 'penguji_1', 'penguji_2', 'penguji_3'] LOOP
            v_id_dosen_baru := CASE v_peran
                WHEN 'pembimbing' THEN NEW.id_pembimbing
                WHEN 'penguji_1' THEN NEW.id_penguji_1
                WHEN 'penguji_2' THEN NEW.id_penguji_2
                ELSE NEW.id_penguji_3
            END;

            IF TG_OP = 'UPDATE' THEN
                v_id_dosen_lama := CASE v_peran
                    WHEN 'pembimbing' THEN OLD.id_pembimbing
                    WHEN 'penguji_1' THEN OLD.id_penguji_1
                    WHEN 'penguji_2' THEN OLD.id_penguji_2
                    ELSE OLD.id_penguji_3
                END;
            ELSE
                v_id_dosen_lama := NULL;
            END IF;

            IF v_id_dosen_baru IS NOT NULL AND v_id_dosen_baru IS DISTINCT FROM v_id_dosen_lama THEN
                v_isi := 'Anda ditugaskan sebagai '
                    || CASE v_peran WHEN 'pembimbing' THEN 'pembimbing' ELSE 'penguji ' || right(v_peran, 1) END
                    || ' untuk ' || coalesce(v_nama_mhs, 'mahasiswa') || ': "' || v_judul || '". Mohon tinjau penugasan ini.';
                PERFORM buat_notifikasi(
                    (SELECT d.id_pengguna FROM dosens d WHERE d.id = v_id_dosen_baru),
                    'Penugasan baru',
                    v_isi,
                    '/dosen/pengajuan'
                );
            END IF;
        END LOOP;
    EXCEPTION WHEN OTHERS THEN
        RAISE WARNING 'laras_notif_pengajuan gagal untuk pengajuan %: %', NEW.id, SQLERRM;
    END;

    RETURN NULL;
END;
\$\$;

CREATE OR REPLACE FUNCTION laras_notif_konsultasi()
RETURNS trigger
LANGUAGE plpgsql
AS \$\$
DECLARE
    v_id_pengguna_mhs bigint;
    v_nama_mhs text;
    v_tanggal text := coalesce(to_char(NEW.tanggal_konsultasi, 'DD/MM/YYYY'), '-');
BEGIN
    BEGIN
        SELECT m.id_pengguna, m.nama_mahasiswa INTO v_id_pengguna_mhs, v_nama_mhs
        FROM mahasiswas m
        WHERE m.id = coalesce(NEW.id_mahasiswa, (SELECT p.id_mahasiswa FROM pengajuans p WHERE p.id = NEW.id_pengajuan));

        -- Logbook dikirim mahasiswa: kabari dosen pembimbing.
        IF NEW.status_logbook = 'submitted'
           AND (TG_OP = 'INSERT' OR OLD.status_logbook IS DISTINCT FROM 'submitted') THEN
            PERFORM buat_notifikasi(
                (SELECT d.id_pengguna FROM dosens d WHERE d.id = NEW.id_dosen),
                'Logbook menunggu review',
                coalesce(v_nama_mhs, 'Mahasiswa') || ' mengirim logbook bimbingan tanggal ' || v_tanggal || '.',
                '/dosen/bimbingan'
            );
        END IF;

        -- Logbook direview dosen: kabari mahasiswa.
        IF TG_OP = 'UPDATE'
           AND NEW.status_approval IS DISTINCT FROM OLD.status_approval
           AND NEW.status_approval IN ('approved', 'rejected') THEN
            IF NEW.status_approval = 'approved' THEN
                PERFORM buat_notifikasi(v_id_pengguna_mhs, 'Logbook disetujui',
                    'Logbook bimbingan tanggal ' || v_tanggal || ' telah disetujui dosen.', '/mahasiswa/bimbingan');
            ELSE
                PERFORM buat_notifikasi(v_id_pengguna_mhs, 'Logbook perlu perbaikan',
                    'Logbook bimbingan tanggal ' || v_tanggal || ' perlu diperbaiki.'
                        || coalesce(' Catatan dosen: ' || nullif(trim(NEW.catatan_review), ''), ''),
                    '/mahasiswa/bimbingan');
            END IF;
        END IF;
    EXCEPTION WHEN OTHERS THEN
        RAISE WARNING 'laras_notif_konsultasi gagal untuk konsultasi %: %', NEW.id, SQLERRM;
    END;

    RETURN NULL;
END;
\$\$;

CREATE OR REPLACE FUNCTION laras_notif_jadwal()
RETURNS trigger
LANGUAGE plpgsql
AS \$\$
DECLARE
    v_pengajuan pengajuans%ROWTYPE;
    v_id_pengguna_mhs bigint;
    v_judul text;
    v_isi text;
    v_tempat text;
    v_id_pengguna_dosen bigint;
BEGIN
    BEGIN
        IF TG_OP = 'UPDATE'
           AND NEW.tanggal_jadwal IS NOT DISTINCT FROM OLD.tanggal_jadwal
           AND NEW.waktu_mulai IS NOT DISTINCT FROM OLD.waktu_mulai
           AND NEW.waktu_selesai IS NOT DISTINCT FROM OLD.waktu_selesai
           AND NEW.lokasi_jadwal IS NOT DISTINCT FROM OLD.lokasi_jadwal
           AND NEW.id_ruangan IS NOT DISTINCT FROM OLD.id_ruangan THEN
            RETURN NULL;
        END IF;

        SELECT * INTO v_pengajuan FROM pengajuans p WHERE p.id = NEW.id_pengajuan;
        SELECT m.id_pengguna INTO v_id_pengguna_mhs FROM mahasiswas m WHERE m.id = v_pengajuan.id_mahasiswa;
        SELECT coalesce(nullif(trim(NEW.lokasi_jadwal), ''), r.kode_ruangan || ' (' || r.nama_gedung || ')', 'lokasi menyusul')
            INTO v_tempat FROM (SELECT 1) x LEFT JOIN ruangans r ON r.id = NEW.id_ruangan;

        v_judul := CASE WHEN TG_OP = 'INSERT' THEN 'Jadwal ditetapkan' ELSE 'Jadwal diperbarui' END;
        v_isi := initcap(laras_label_jenis_pengajuan(v_pengajuan.jenis_pengajuan)) || ' "' || coalesce(v_pengajuan.judul_penelitian, '-') || '": '
            || coalesce(to_char(NEW.tanggal_jadwal, 'DD/MM/YYYY'), 'tanggal menyusul')
            || coalesce(', ' || to_char(NEW.waktu_mulai, 'HH24:MI'), '')
            || coalesce('–' || to_char(NEW.waktu_selesai, 'HH24:MI'), '')
            || ', ' || v_tempat || '.';

        PERFORM buat_notifikasi(v_id_pengguna_mhs, v_judul, v_isi, '/mahasiswa/jadwal');

        FOR v_id_pengguna_dosen IN
            SELECT DISTINCT d.id_pengguna
            FROM dosens d
            WHERE d.id IN (NEW.id_dosen, v_pengajuan.id_pembimbing, v_pengajuan.id_penguji_1, v_pengajuan.id_penguji_2, v_pengajuan.id_penguji_3)
              AND d.id_pengguna IS NOT NULL
        LOOP
            PERFORM buat_notifikasi(v_id_pengguna_dosen, v_judul, v_isi, '/dosen/jadwal');
        END LOOP;
    EXCEPTION WHEN OTHERS THEN
        RAISE WARNING 'laras_notif_jadwal gagal untuk jadwal %: %', NEW.id, SQLERRM;
    END;

    RETURN NULL;
END;
\$\$;

DROP TRIGGER IF EXISTS trg_notif_pengajuan ON pengajuans;
CREATE TRIGGER trg_notif_pengajuan
    AFTER INSERT OR UPDATE ON pengajuans
    FOR EACH ROW EXECUTE FUNCTION laras_notif_pengajuan();

DROP TRIGGER IF EXISTS trg_notif_konsultasi ON konsultasis;
CREATE TRIGGER trg_notif_konsultasi
    AFTER INSERT OR UPDATE ON konsultasis
    FOR EACH ROW EXECUTE FUNCTION laras_notif_konsultasi();

DROP TRIGGER IF EXISTS trg_notif_jadwal ON jadwals;
CREATE TRIGGER trg_notif_jadwal
    AFTER INSERT OR UPDATE ON jadwals
    FOR EACH ROW EXECUTE FUNCTION laras_notif_jadwal();
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS trg_notif_pengajuan ON pengajuans;
DROP TRIGGER IF EXISTS trg_notif_konsultasi ON konsultasis;
DROP TRIGGER IF EXISTS trg_notif_jadwal ON jadwals;
DROP FUNCTION IF EXISTS laras_notif_pengajuan();
DROP FUNCTION IF EXISTS laras_notif_konsultasi();
DROP FUNCTION IF EXISTS laras_notif_jadwal();
DROP FUNCTION IF EXISTS laras_label_jenis_pengajuan(text);
DROP FUNCTION IF EXISTS buat_notifikasi(bigint, text, text, text);
SQL);
        }

        Schema::dropIfExists('notifikasis');
    }
};
