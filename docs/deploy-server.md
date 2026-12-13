# Deploy Server Produksi LARAS

Ringkasan cara deploy, rollback, dan lokasi backup untuk https://sistemlaras.my.id.
Dokumen ini sengaja tidak memuat kredensial; semua rahasia ada di environment Coolify.

## Arsitektur singkat

- Server: VPS dengan Coolify (akses SSH root memakai kunci tim).
- Aplikasi Coolify: **LARAS Production** (build pack `dockerfile`, Dockerfile inline).
  Jangan tertukar dengan app **LARAS Laravel** (lama, tidak dipakai) atau app beranda.
- Dockerfile inline melakukan `git fetch` ke **hash commit tetap** dari `wacana-PBL/LARAS`,
  lalu `npm run build` dan `composer install --no-dev`. Mendorong ke `main` saja **tidak** men-deploy.
- Database: Neon Postgres (connection string di env `DB_URL` Coolify). `.env.production` lokal tidak sama dengan server.
- Volume persisten hanya `/app/storage/app`. Sesi (`storage/framework/sessions`) hilang saat redeploy,
  jadi pengguna perlu login ulang setelah deploy.
- Container **tidak** menjalankan migrasi saat start; migrasi dijalankan manual setelah deploy.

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
