# Deploy Server Produksi LARAS

Ringkasan cara deploy, rollback, dan lokasi backup untuk https://sistemlaras.my.id.
Dokumen ini sengaja tidak memuat kredensial; semua rahasia ada di environment Coolify.

## Arsitektur singkat

- Server: VPS dengan Coolify (akses SSH root memakai kunci tim).
- Aplikasi Coolify: **LARAS Production** (build pack `dockerfile`, Dockerfile inline).
  Jangan tertukar dengan app **LARAS Laravel** (lama, tidak dipakai) atau app beranda.
- Dockerfile inline melakukan `git fetch` ke **hash commit tetap** dari `wacana-PBL/LARAS`,
  lalu `npm run build` dan `composer install --no-dev`. Mendorong ke `main` saja **tidak** men-deploy.
- Database: Neon Postgres **Singapura** (`ap-southeast-1`), endpoint `ep-young-feather-…` (host langsung, tanpa `-pooler`),
  database **`laras_production`**. Connection string di env `DB_URL` Coolify. `.env.production` lokal tidak sama dengan server.
  Database `neondb` di project yang sama dipakai untuk pengembangan lokal: **jangan** arahkan produksi ke sana,
  dan jangan arahkan `.env` lokal ke `laras_production`.
- Database lama: Neon US (`us-east-2`), endpoint `ep-nameless-queen-…`, database `neondb`. Tidak dipakai sejak
  2026-12-13 18:24 UTC, tetapi **jangan dihapus atau diubah**: itu cadangan rollback (lihat bagian Rollback).
- Volume persisten hanya `/app/storage/app`. Sesi (`storage/framework/sessions`) hilang saat redeploy,
  jadi pengguna perlu login ulang setelah deploy.
- Container **tidak** menjalankan migrasi saat start; migrasi dijalankan manual setelah deploy.

## Email produksi

Integrasi API HTTPS Resend Free, prasyarat DNS/secret, verifikasi satu email uji, dan rollback dijelaskan pada [email-resend-production.md](email-resend-production.md). Default mailer tetap log sampai konfigurasi lengkap.

## Env penting

| Key | Nilai | Catatan |
| --- | --- | --- |
| `SESSION_DRIVER` | `file` | sejak 2026-12-13 (sebelumnya `database`) |
| `CACHE_STORE` | `file` | sejak 2026-12-13 (sebelumnya `database`) |
| `QUEUE_CONNECTION` | `database` | tidak berubah |

## Cara deploy

1. Merge perubahan ke `main` (lewat PR) dan catat hash commit baru (`git rev-parse origin/main`).
2. Backup DB dulu (lihat bagian Backup).
3. Di Coolify, buka app **LARAS Production** → Configuration → Dockerfile, ganti hash di baris
   `git fetch --depth=1 origin <hash>` dengan hash baru, simpan, lalu klik **Deploy**.
   Simpan salinan Dockerfile lama sebelum mengubah.
4. Setelah deploy selesai, di terminal container baru:
   ```sh
   php artisan migrate:status
   php artisan migrate --pretend --force   # periksa: tidak ada drop/truncate
   php artisan migrate --force
   ```
   Jangan pernah `migrate:fresh` / `migrate:refresh` / `db:seed` penuh di produksi.
   Seeder yang aman (idempoten, tanpa akun): `RuanganSeeder`, `RubrikKriteriaSeeder`
   (`php artisan db:seed --class=... --force`). `DosenSeeder` membuat akun berpassword default,
   jadi jangan dijalankan di produksi; buat akun dosen dengan password acak.
5. Verifikasi: `/` → 302 ke `/login`, `/login` → 200, asset `build/assets/app-*.css|js` → 200,
   `storage/logs/laravel.log` tidak berisi error baru.

## Rollback

1. Coolify → LARAS Production → Dockerfile: kembalikan hash commit sebelumnya
   (salinan Dockerfile lama ada di folder backup server), lalu Deploy.
2. Bila perlu, kembalikan env `SESSION_DRIVER` dan `CACHE_STORE` ke nilai lama, lalu Deploy/Restart.
3. Migrasi `rubrik_kriterias` bersifat tambahan; kode lama tidak memakainya, jadi tabel boleh dibiarkan.
4. Data bisa dipulihkan dari dump (`pg_restore`), tetapi itu menimpa data baru; lakukan hanya bila perlu
   dan sebaiknya ke branch Neon baru dulu.

### Rollback pindah database (Neon Singapura → Neon US)

Data di US berhenti pada 2026-12-13 18:23 UTC; data yang masuk ke Singapura sesudahnya tidak ikut kembali.

1. `php artisan down` di container LARAS Production.
2. Bila data baru perlu dibawa: `pg_dump -Fc` database `laras_production` ke `/root/backups`, lalu restore ke US
   (sebaiknya ke branch/database Neon US baru dulu, bukan langsung menimpa `neondb`).
3. Ambil URL US lama dari `/root/backups/coolify-laras-production-db-url-us-20261213T182304Z.secret` (rahasia, jangan dicetak)
   dan pasang sebagai `DB_URL` app LARAS Production di Coolify (Configuration → Environment Variables), lalu Deploy
   tanpa mengubah Dockerfile.
4. Periksa `docker exec <container> printenv DB_URL` menunjuk host `ep-nameless-queen-…us-east-2`, situs tidak maintenance,
   `/login` → 200.

## Backup

- Lokasi: `/root/backups` di server (folder `chmod 700`, file `chmod 600`).
- Format: `laras-neondb-<keterangan>-<UTC timestamp>.dump` (`pg_dump -Fc`, versi pg_dump harus sama
  dengan server Neon; sekarang Postgres 18, pakai image `postgres:18-alpine`).
- Contoh membuat dan memeriksa backup (dijalankan di server, `DB_URL` diambil dari container app):
  ```sh
  umask 077
  U=$(docker exec <container-laras-production> printenv DB_URL)
  docker run --rm -e U="$U" -v /root/backups:/b postgres:18-alpine \
    sh -c 'pg_dump -Fc --no-owner -d "$U" -f /b/laras-neondb-manual-$(date -u +%Y%m%dT%H%M%SZ).dump'
  docker run --rm -v /root/backups:/b postgres:18-alpine pg_restore -l /b/<file>.dump | head
  ```
- Backup terakhir dari database US sebelum pindah: `laras-neondb-pra-pindah-sg-20261213T182304Z.dump`, beserta
  `counts-us-…`/`counts-sg-…` (jumlah baris semua tabel dan nilai sequence; keduanya identik saat pindah).
- Untuk backup database produksi sekarang, nama file pakai `laras-production-<keterangan>-<UTC timestamp>.dump`.
- Di folder yang sama juga ada salinan Dockerfile Coolify dan daftar env non-rahasia sebelum deploy.

## Catatan perbaikan keamanan

- 2026-12-13, penjadwalan dan plotting: hanya admin yang boleh membuat jadwal (`JadwalPolicy::create`);
  route mahasiswa `GET /mahasiswa/pengajuan/jadwal` dan `POST /mahasiswa/create/pengajuan/jadwal` dihapus,
  dan pengajuan mahasiswa (bimbingan, sempro, sidang) hanya disimpan tanpa membuat jadwal.
  Route `GET/PUT /dosen/plotting` dihapus (plotting hanya di menu admin); dosen tetap menerima/menolak
  penugasannya lewat `PATCH /dosen/pengajuan/{id}/keputusan`, yang hanya berlaku bagi dosen yang ditugaskan.
  `id_pengajuan` dan `id_dosen` jadwal wajib angka sehingga input asal-asalan jadi error validasi.
  Route ubah pengajuan yang tidak dipakai UI dihapus: `GET /dosen/pengajuan/update/{id}`,
  `GET /admin/pengajuan/update/{id}`, `PUT /mahasiswa/update/pengajuan/jadwal`.
  Test: `tests/Feature/CelahPenjadwalanPlottingTest.php`.
- Perbaikan bug testing tahap 2 (backend, belum di-deploy): otorisasi penilaian tidak dilonggarkan, tombol
  "Input Nilai" kini hanya tampil bagi dosen penilai. Route penilaian berganti dari `PUT` menjadi `POST`
  (`dosen.penilaian.store`, `dosen.detail-penilaian.store`). Ada migrasi tambahan
  `2026_12_14_000001_create_penolakan_penugasans_table` (hanya membuat tabel baru, aman dijalankan dengan
  `migrate --force`). Rincian: `docs/perbaikan-bug-testing-backend-2.md`.

## Riwayat

| Tanggal | Commit main | Catatan |
| --- | --- | --- |
| 2026-12-13 | `15bffa1` | deploy awal LARAS Production |
| 2026-12-13 | `c4ad3e2` | perbaikan 5 bug testing (PR #32), migrasi `rubrik_kriterias`, sesi/cache `file` |
| 2026-12-13 | `a000479` | tolak dosen usulan ganda dan pengajuan pembimbing dobel (PR #34), tanpa migrasi |
| 2026-12-13 | `bcf995e` | mahasiswa hanya bisa mengajukan atas nama sendiri dengan status `pending` (PR #35), tanpa migrasi |
| 2026-12-13 | `aa8f62e` | pill profil navbar dikecilkan (PR #37), hanya view, tanpa migrasi |
| 2026-12-13 | `26010ae` | hanya admin yang menjadwalkan, hapus plotting dosen dan route ubah pengajuan (PR #38), tanpa migrasi |
| 2026-12-13 | `26010ae` | DB pindah ke Neon Singapura, database `laras_production` (commit sama, tanpa migrasi); query ~730 ms → ~6 ms |
| 2026-12-13 | `e96a420` | view halaman ruangan admin yang hilang, `/admin/ruangan` tidak lagi 500 (PR #50), tanpa migrasi; pin sebelumnya `386808a` (rollback), backup `/root/backups/laras-ruangan-before-pr50-20261213T230018Z` |
| 2026-12-13 | `d31002f` | pendaftaran sidang skripsi tersambung ke syarat 13 bimbingan total + BA sempro terbit (PR #51), tanpa migrasi; pin sebelumnya `e96a420` (rollback), backup `/root/backups/laras-skripsi-before-pr51-20261213T230351Z` |
