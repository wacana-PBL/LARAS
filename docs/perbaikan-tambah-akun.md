# Perbaikan penambahan akun (14 Desember 2026)

## Batas bukti insiden

Screenshot tidak mengidentifikasi role, endpoint, waktu request, atau exception. Percobaan read-only `ssh -i ~/.ssh/laras_ed25519 -o BatchMode=yes root@103.253.146.247` gagal sebelum autentikasi: `connect to host ... port 22: Connection timed out`. Tidak ada akses log alternatif terverifikasi. Karena itu penyebab insiden produksi dan apakah akun sudah tersimpan sebelum respons 500 **belum dapat ditentukan**. Tidak ada submit akun, perubahan data/config, atau deploy produksi dari investigasi ini.

Koordinator sudah menerima blocker akses. Setelah akses tersedia, korelasikan timestamp request POST dengan access log dan exception aplikasi; gunakan query SELECT agregat untuk jumlah user/profil dan profil yatim pada jendela waktu terkait, tanpa menampilkan nama/email/NIM. Jangan menyimpulkan akun gagal tersimpan hanya dari status HTTP dan jangan mengulang submit produksi untuk reproduksi.

## Bug lokal yang direproduksi pada main `63c45b2`

| Endpoint | Temuan | Hasil setelah perbaikan |
| --- | --- | --- |
| POST `/admin/store/account` | Nama dosen dan NIM tidak divalidasi unik meskipun tabel profil memiliki constraint unik; duplikasi menghasilkan 500 | Kesalahan validasi sebelum insert user |
| POST `/admin/store/dosen` | `StoreDosenRequest::authorize()` selalu false (403). Di belakangnya, controller meminta `id_pengguna` klien, memvalidasi kolom `dosens.email` yang tidak ada, dan tidak mengisi role User serta kuota profil wajib | Admin dapat menambah User role dosen dan profil, email unik pada users, nama unik pada dosens, kuota awal 0 |
| POST `/admin/store/mahasiswa` | Request selalu 403 dengan rules kosong. Controller menaruh NIM/prodi pada User alih-alih profil dan redirect ke route `mahasiswa.index` yang tidak ada | Admin dapat menambah User role mahasiswa dan profil lengkap; redirect ke manajemen akun |

ID user selalu berasal dari insert server. Role akun dari endpoint profil ditetapkan server; input kuota dan role penugasan dosen dari klien tidak digunakan. Role pembimbing/penguji tetap nullable dan kuota awal mengikuti jalur manajemen akun yang sudah ada (0).

Semua tiga jalur admin menggunakan transaksi user dan profil. Tidak ada mail/notifikasi, event Registered, observer User, atau callback setelah insert pada jalur ini. Maka kegagalan SMTP tidak perlu ditangani dengan catch baru: penciptaan akun tidak bergantung pada transport mail. Tes memasang transport mail tidak terdaftar dan tetap memverifikasi keberhasilan beserta data lengkap.

Jalur publik `/register` serta `/auth/neon/exchange` ditinjau: keduanya membuat User mahasiswa tanpa profil, sesuai alur profil yang sudah ada; bukan jalur tambah akun admin. Register memancarkan Registered, tetapi User tidak mengimplementasikan MustVerifyEmail dan tidak ditemukan listener aplikasi pengiriman mail pada registrasi. Tidak ada perubahan pada kedua jalur publik atau alur update akun dalam patch ini.

## Validasi

Tes `AccountCreationRegressionTest` memakai SQLite in-memory, bukan database produksi. Dengan kode main asli: 10 lulus, 12 gagal, termasuk 500 constraint nama dosen/NIM dan 403 endpoint profil. Dengan patch: 22 lulus, 116 assertions. Cakupan: sukses setiap role dan endpoint profil, password hash, relasi user/profil, kuota/role default, penolakan ID/kuota/role penugasan klien, duplikasi email/nama/NIM, guest/non-admin, payload kosong, transport mail tidak tersedia, serta rollback User ketika trigger database menolak insert profil. Trigger hanya dibuat dalam database pengujian in-memory.

Perintah tes lokal tanpa `.env` membutuhkan APP_KEY sementara untuk testing (bukan key produksi):

```powershell
$env:APP_KEY='base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA='
php artisan test --compact tests/Feature/AccountCreationRegressionTest.php tests/Feature/PerbaikanError500AdminTest.php tests/Feature/RoleProfileAndDashboardTest.php
php vendor/bin/pint --dirty --format agent
```

Hasil tambahan: regresi baru + `PerbaikanError500AdminTest` + `RoleProfileAndDashboardTest` lulus 32 tes / 210 assertions; `ManajemenAkunDanNavbarTest` lulus 10 tes / 65 assertions. Total 42 tes terkait / 275 assertions. Pint dan `git diff --check` lulus. Repository belum memiliki workflow CI GitHub pada saat patch dibuat.

Tidak ada migrasi atau perubahan dependency. Validasi unique mencegah submit duplikat berurutan; constraint database dan transaksi tetap melindungi konsistensi pada race, tetapi dua submit bersamaan dapat tetap menghasilkan error constraint pada salah satu request. Uji di PostgreSQL dan korelasi produksi masih perlu dilakukan ketika akses read-only tersedia.

## Rilis

Patch disiapkan melalui PR, tanpa merge/deploy. Tunggu koordinasi slot worker deploy `ctx_5ee556efa70c` dan izin koordinator sebelum tindakan rilis. Setelah izin, deploy mengikuti `docs/deploy-server.md`; tidak perlu migrasi. Jangan membuat akun produksi untuk smoke test tanpa instruksi khusus.
