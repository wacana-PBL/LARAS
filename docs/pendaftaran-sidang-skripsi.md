# Pendaftaran sidang skripsi

Mahasiswa membuka **Pengajuan > Sidang Skripsi**. GET menampilkan data dan checklist aktual; POST khusus `/mahasiswa/pendaftaran/skripsi` membaca ulang aturan server sebelum menyimpan. Endpoint generic pengajuan dengan jenis `sidang skripsi` menjalankan service yang sama, sehingga tidak menjadi jalur bypass.

## Aturan yang disetujui owner

- Minimal **13 bimbingan valid total, termasuk bimbingan seminar proposal**. Ini bukan 13 bimbingan tambahan sesudah sempro.
- Sebuah konsultasi valid jika `status_approval=approved`, `status_logbook=approved`, dan `status_presensi` bukan `tidak_hadir`. Perilaku lama yang menerima presensi null/pending dipertahankan; schema baru melarang null, sedangkan kompatibilitas legacy null diuji secara terisolasi.
- Konsultasi dihitung sekali untuk mahasiswa yang tercatat pada `id_mahasiswa`. Bila kolom itu null pada data legacy, kepemilikan diturunkan dari relasi pengajuan. Tidak mengambil konsultasi mahasiswa lain dari payload.
- Sempro terbaru harus memiliki BA resmi **terbit**, dengan keputusan **lulus** atau **lulus bersyarat**. BA draft/menunggu, BA tanpa keputusan, dan keputusan **tidak lulus** tidak memenuhi syarat. Nilai numerik/dashboard tidak menggantikan BA resmi.
- Pembimbing pada pengajuan sempro tersebut harus ada dan penugasannya berstatus `diterima`.
- Pengajuan sidang skripsi `is_active=true` dengan status `pending` atau `approved` memblokir pengajuan baru. Pengajuan rejected atau nonaktif tidak memblokir.

Keputusan **lulus bersyarat tetap ditampilkan sebagai lulus bersyarat**. Revisi, F10/F11, verifikasi revisi, dan tenggat revisi ditangani **di luar aplikasi**, sesuai keputusan scope owner terbaru. Tidak ada gate F11, countdown, perubahan BA historis, default tenggat, pengguguran otomatis, atau workflow revisi baru. `status_kelulusan` yang sudah ada tetap melayani kelulusan/arsip final; field itu bukan bukti penyelesaian revisi eksternal dan tidak dipakai sebagai gate tambahan sempro.

Tidak menambah syarat berkas, periode, kapasitas, atau jadwal sebelum pendaftaran. Admin tetap mengatur jadwal setelah pengajuan diproses.

## Penyimpanan dan otorisasi

Identitas mahasiswa berasal dari user login; judul, semester, tahun ajaran dan pembimbing berasal dari sempro miliknya pada server. Payload identitas/status/metadata yang dimanipulasi tidak menentukan hasil penyimpanan. Mahasiswa tanpa profil mendapat 403; middleware menolak role lain. Status awal selalu pending.

Service `PersyaratanSkripsi` dipakai halaman pendaftaran, dashboard, POST khusus dan POST generic. POST menggunakan transaksi dengan `SELECT ... FOR UPDATE` pada baris mahasiswa **sebelum** membaca ulang eligibility dan duplikasi. Kedua endpoint mengambil lock yang sama. Dengan PostgreSQL READ COMMITTED, request kedua menunggu request pertama commit, lalu melihat sidang aktif yang baru dan ditolak. Retry transaksi dibatasi tiga kali untuk deadlock. Tidak ada migration atau perubahan data lama pada perbaikan ini. Penulisan SQL manual di luar service bukan bagian dari kontrak endpoint ini.

Dashboard membedakan status pengajuan Sempro/Skripsi dan keputusan BA resmi dari kesiapan skripsi. Angka bimbingan selalu menggunakan hitungan valid dan target 13 yang sama dengan POST; alasan blok juga berasal dari service. Dashboard memakai pengajuan yang sudah eager-loaded agar penambahan checklist tidak menambah query per riwayat mahasiswa.

## Validasi

Tes fitur mencakup 12/13/14 bimbingan, kombinasi approval/logbook/presensi, BA tidak ada/draft/terbit, lulus/lulus bersyarat/tidak lulus, pembimbing pending/ditolak/diterima, metadata dan ownership, GET/POST, perubahan syarat setelah GET, endpoint generic, duplikasi lintas endpoint, serta riwayat rejected/nonaktif. Tes lama disesuaikan dengan target 13 dan prasyarat BA resmi; tes end-to-end sekarang menerbitkan BA sempro lewat endpoint aplikasi sebelum mendaftar sidang, lalu memakai sidang yang benar-benar dihasilkan endpoint.

Tes biasa memakai SQLite memory dari `phpunit.xml`:

```powershell
$env:APP_KEY='base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=' # Hanya key lokal untuk tes
php artisan test --compact
```

Tes concurrency membutuhkan PostgreSQL **lokal khusus tes** bernama `laras_skripsi_test`, schema disposable, dan opt-in `LARAS_CONCURRENCY_TEST=1`. Jangan menunjuk database aplikasi/produksi. Tes menjalankan migrate:fresh hanya setelah guard driver, nama database dan opt-in terpenuhi, lalu menjalankan dua proses PHP independen. Proses pertama menahan row lock; tes memeriksa `pg_stat_activity` untuk membuktikan proses kedua menunggu lock; setelah dilepas, tepat satu pengajuan tercipta dan proses kedua mendapat alasan duplikasi. Jika environment tidak tersedia, tes concurrency ditandai skipped, bukan dianggap lulus.

```powershell
$env:DB_CONNECTION='pgsql'
$env:DB_DATABASE='laras_skripsi_test'
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='55439'
$env:DB_USERNAME='laras_test'
$env:DB_PASSWORD=''
$env:DB_URL=''
$env:DB_SSLMODE='disable'
$env:LARAS_CONCURRENCY_TEST='1'
php artisan test --compact tests/Feature/PendaftaranSkripsiConcurrencyTest.php
```

Rollback aplikasi: revert commit perbaikan atau pin ulang commit produksi sebelumnya; tidak ada migration untuk rollback. Akun dan data produksi tidak diubah dan tidak ada bimbingan sintetis ditambahkan ke produksi.

### Hasil verifikasi 14 Desember 2026

- Suite utama SQLite: 150 tes, 149 lulus, 1 concurrency PostgreSQL skipped, 1.486 assertion; tidak ada kegagalan.
- Matriks fitur skripsi pada PostgreSQL lokal: 30/30 lulus, 178 assertion.
- Concurrency dua proses PostgreSQL lokal: 1/1 lulus, 9 assertion, termasuk bukti proses kedua menunggu row lock dan tepat satu sidang aktif.
- Tes fitur setelah penguatan assertion tombol disabled: 30/30 lulus, 178 assertion.
- Dialog konfirmasi menampilkan nama dan NIM dari profil login; payload `id_mahasiswa`/`nim` tidak mengubahnya (tes baru, kedua endpoint).
- Setelah rebase ke main `e96a420` (PR #50): 156 tes, 155 lulus, 1 concurrency skipped, 1.519 assertion.
- QA browser terpisah (Edge headless, 1440 dan 360 px) atas alur daftar sidang sampai berita acara dan status selesai: lulus.
- Pint dirty dan `git diff --check` bersih; route:list menampilkan GET/HEAD dan POST skripsi khusus.
- Tes regresi query halaman tetap memenuhi batas yang sudah ada; tidak menaikkan batas tes agar perubahan lulus.

Batas verifikasi: Perlindungan concurrency diverifikasi pada PostgreSQL dengan isolation default READ COMMITTED, bukan semua driver/isolation database. Tidak menambahkan unique index baru atau mengubah data existing; semua penulisan melalui dua endpoint aplikasi harus tetap memakai service ini. Fixture schema nullable hanya ada dalam satu tes legacy dan tidak masuk migration aplikasi. Penyesuaian format pada tes end-to-end berasal dari Pint yang diwajibkan aturan proyek.
