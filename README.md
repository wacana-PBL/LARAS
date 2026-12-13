# LARAS

**Layanan Administrasi dan Rangkaian Seminar Proposal & Skripsi**

LARAS adalah aplikasi web untuk mengelola alur tugas akhir mahasiswa, mulai dari pengajuan dosen pembimbing sampai skripsi final diterima. Sistem ini dipakai oleh tiga peran: **mahasiswa**, **dosen**, dan **admin**.

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?logo=tailwindcss&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![Tests](https://img.shields.io/badge/tests-50%20passed-brightgreen)
![License](https://img.shields.io/badge/license-MIT-blue)

---

## Daftar Isi

- [About the Project](#about-the-project)
- [Key Features](#key-features)
- [Demo & Screenshots](#demo--screenshots)
- [Technology Stack](#technology-stack)
- [System Architecture](#system-architecture)
- [Installation & Setup](#installation--setup)
- [User Guide](#user-guide)
- [API Documentation](#api-documentation)
- [Testing](#testing)
- [Development Team](#development-team)
- [License](#license)

---

## About the Project

Proses seminar proposal dan sidang skripsi di program studi biasanya berjalan lewat banyak berkas, pesan, dan jadwal manual. Mahasiswa harus menanyakan status bimbingannya, dosen harus mencari berkas penilaian, dan admin harus mencatat jadwal di beberapa tempat.

LARAS menyatukan proses itu dalam satu aplikasi:

- Mahasiswa melihat status alur studinya dan mengirim berkas di satu tempat.
- Dosen mereview logbook bimbingan, menilai sempro/sidang, dan melihat jadwalnya.
- Admin memverifikasi pendaftaran, mengatur plotting dosen, menjadwalkan sempro/sidang, dan menerbitkan berita acara.

Hasil akhir yang ingin dicapai: setiap tahap punya status yang jelas, berkas tersimpan di sistem, dan nilai sidang dihitung otomatis dari rubrik yang sama untuk semua penguji.

**Tujuan proyek**

1. Menghapus pencatatan manual status pendaftaran dan bimbingan.
2. Menjaga urutan alur: syarat harus terpenuhi sebelum mahasiswa boleh mendaftar sempro atau sidang.
3. Menyediakan satu sumber nilai dan berita acara untuk sempro maupun sidang.

---

## Key Features

### Mahasiswa

| Fitur | Keterangan |
|---|---|
| Dashboard studi | Ringkasan nilai sempro, status ACC, progres logbook, jadwal sidang, pembimbing, dan dewan penguji. |
| Pengajuan dosen pembimbing | Mengirim usulan dosen pembimbing beserta judul penelitian. |
| Logbook bimbingan | Menyimpan draf, mengirim logbook ke dosen, dan mengunduh draf yang sudah dikirim. |
| Pendaftaran seminar proposal | Form pendaftaran dengan unggah proposal. Sistem menolak pendaftaran bila konsultasi yang disetujui kurang dari 3. |
| Pendaftaran sidang skripsi | Pendaftaran sidang setelah syarat bimbingan terpenuhi. |
| Jadwal | Melihat jadwal sempro dan sidang miliknya. |
| Status akhir | Mengunggah skripsi final dan bukti revisi setelah admin menetapkan status lulus, lalu memantau hasil verifikasi admin. |
| Profil | Melihat dan mengubah data profil serta warna aksen tampilan. |

### Dosen

| Fitur | Keterangan |
|---|---|
| Dashboard dosen | Jumlah mahasiswa bimbingan, logbook yang menunggu review, dan agenda. |
| Review logbook | Menyetujui atau menolak logbook, memberi catatan review, dan mencatat presensi sesi. |
| Jadwal | Melihat jadwal sempro/sidang tempat dosen menjadi pembimbing atau penguji. |
| Penilaian sempro | Mengisi nilai sempro mahasiswa bimbingannya. |
| Penilaian sidang | Mengisi rubrik 4 kriteria dengan total bobot 100%. Nilai akhir dan keputusan dihitung otomatis. |
| Rekap penilaian | Melihat nilai gabungan seluruh dewan penguji. |
| Profil dosen | Melihat dan mengubah biodata serta kontak. |

### Admin

| Fitur | Keterangan |
|---|---|
| Dashboard admin | Statistik pengajuan terbaru dan ringkasan aktivitas. |
| Verifikasi pendaftaran | Antrean pengajuan, detail pengajuan, tombol setujui, dan tolak dengan alasan wajib. |
| Plotting dosen | Menetapkan pembimbing dan penguji 1–3. Kuota bimbingan dicek otomatis. |
| Penjadwalan | Membuat, mengubah, dan menghapus jadwal. Sistem menolak bentrok ruangan atau dosen pada jam yang sama. |
| Berita acara | Membuat draf PDF sesuai form F3 (seminar proposal) atau F5 (sidang skripsi), pratinjau, menerbitkan, dan mengunduh. Penerbitan hanya bisa dilakukan setelah semua penguji menilai, lalu sistem mengirim email + lampiran PDF ke alamat akun mahasiswa. |
| Penetapan kelulusan | Menetapkan status `lulus` atau mengembalikannya ke `belum lulus`. |
| Verifikasi skripsi final | Menerima atau menolak skripsi final. Penerimaan menutup alur studi menjadi `selesai`. |
| Master data | Mengelola akun, dosen, dan ruangan. |

### Aturan alur yang dijaga sistem

- Seminar proposal: minimal **3** konsultasi disetujui dan presensi bukan `tidak_hadir`.
- Sidang skripsi: syarat bimbingan dan presensi diperiksa sebelum pendaftaran.
- Jadwal: satu pengajuan hanya punya satu jadwal; ruangan dan dosen tidak boleh bentrok.
- Nilai sidang: rubrik harus lengkap dan total bobot tepat 100.
- Berita acara sempro/sidang: draf hanya bisa dibuat setelah penilaian semua panel lengkap; setelah `terbit`, penilaian, plotting, dan jadwal dikunci.
- Skripsi final: hanya bisa diunggah saat status `lulus`; verifikasi admin mengubah status menjadi `selesai`.

---

## Demo & Screenshots

Belum ada demo online. Jalankan aplikasi secara lokal dengan langkah di [Installation & Setup](#installation--setup), lalu masuk dengan akun contoh dari seeder.

| Dashboard Mahasiswa | Dashboard Admin |
|---|---|
| <img src="docs/bukti-sprint-3/c11-1-dashboard-mahasiswa.png" width="440" alt="Dashboard mahasiswa"> | <img src="docs/bukti-sprint-3/c11-3-dashboard-admin.png" width="440" alt="Dashboard admin"> |
| Nilai sempro, status ACC, logbook, jadwal sidang, pembimbing, dan dewan penguji. | Antrean pengajuan dan ringkasan aktivitas terbaru. |

| Dashboard Dosen | Profil Mahasiswa |
|---|---|
| <img src="docs/bukti-sprint-3/c11-2-dashboard-dosen.png" width="440" alt="Dashboard dosen"> | <img src="docs/bukti-sprint-3/c12-1-profil-mahasiswa.png" width="440" alt="Profil mahasiswa"> |
| Mahasiswa bimbingan dan logbook yang menunggu review. | Biodata, data akademik, dan kontak mahasiswa. |

| Profil Dosen | Profil Admin |
|---|---|
| <img src="docs/bukti-sprint-3/c12-3-profil-dosen.png" width="440" alt="Profil dosen"> | <img src="docs/bukti-sprint-3/c12-4-profil-admin.png" width="440" alt="Profil admin"> |
| Biodata, NIDN, dan keahlian dosen. | Data akun admin dan pengaturan tampilan. |

| Perubahan Profil Tersimpan | |
|---|---|
| <img src="docs/bukti-sprint-3/c12-2-profil-mahasiswa-update.png" width="440" alt="Profil mahasiswa setelah diperbarui"> | |

Gambar di atas diambil dari aplikasi yang berjalan dan disimpan di `docs/bukti-sprint-3/`.

### Akun demo

Jalankan `php artisan migrate --seed` untuk mengisi data contoh.

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `12345` |
| Dosen | `<nidn>@laras.test`, contoh `0015087301@laras.test` | `password` |
| Mahasiswa | email acak dari factory | `password` |

Untuk mahasiswa, buka `/admin/account` sebagai admin bila perlu melihat atau mengubah email hasil seeder.

---

## Technology Stack

### Backend

| Teknologi | Versi | Fungsi |
|---|---|---|
| PHP | 8.3+ (diuji pada 8.5.13) | Bahasa server. |
| Laravel | 13.42.0 | Framework utama: routing, Eloquent, validasi, session, queue. |
| Laravel Breeze | 2.4 | Scaffolding autentikasi (login, register, reset password). |
| Laravel Boost | 2.10 | Alat bantu pengembangan dan panduan agen. |
| PHPUnit | 12.5 | Test otomatis. |
| Laravel Pint | 1.27 | Perapi gaya kode PHP. |

### Frontend

| Teknologi | Versi | Fungsi |
|---|---|---|
| Blade | bawaan Laravel | Template halaman. |
| Tailwind CSS | 4.3 | Styling seluruh halaman. |
| Alpine.js | 3.4 | Interaksi kecil di sisi klien. |
| Vite | 8.0 | Build aset dan hot reload. |
| Poppins, Krona One, Instrument Sans | via Bunny Fonts | Tipografi sesuai design system. |

### Data dan lingkungan

| Teknologi | Fungsi |
|---|---|
| PostgreSQL | Database utama pengembangan. |
| SQLite `:memory:` | Database test, terisolasi dari data dev. |
| Git dan GitHub | Version control dan pull request. |

### Design system

- Warna brand: oranye `#ed7a1c` (beberapa halaman memakai `#EE7816`).
- Sudut membulat: `rounded-lg` sampai `rounded-[15px]`.
- Font utama: Poppins. Judul merek: Krona One.
- Layout responsif dengan breakpoint 421, 761, 901, dan 1101 px.

---

## System Architecture

LARAS memakai pola **MVC berlapis** dengan service class untuk logika alur yang dipakai bersama.

```mermaid
flowchart TB
    U["Browser: mahasiswa / dosen / admin"] --> R["routes/web.php<br/>middleware auth + Role"]
    R --> C["Controller<br/>Pengajuan, Jadwal, Penilaian,<br/>BeritaAcara, Kelulusan, Konsultasi"]
    C --> S["Service<br/>PersyaratanSempro, Penjadwalan,<br/>PenilaianSidang, BeritaAcaraPdf"]
    C --> V["Blade view + Tailwind"]
    S --> M["Eloquent model<br/>Pengajuan, Jadwal, Konsultasi,<br/>Dokumen, Penilaian, BeritaAcara"]
    M --> D[("PostgreSQL / SQLite")]
    C --> F["Storage local<br/>dokumen, logbook, PDF"]
```

### Lapisan aplikasi

| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Routing | `routes/web.php`, `routes/auth.php` | Menentukan URI, nama route, dan middleware peran. |
| Middleware | `app/Http/Middleware/CheckRole.php` | Menolak akses bila peran user tidak sesuai. Alias `Role`. |
| Request | `app/Http/Requests` | Validasi input form, termasuk unggahan berkas. |
| Controller | `app/Http/Controllers` | Mengatur permintaan, memanggil service, dan mengembalikan view atau redirect. |
| Service | `app/Services` | Aturan alur: syarat sempro, cek bentrok jadwal, rekap nilai sidang, pembuatan PDF. |
| Model | `app/Models` | Relasi dan data. |
| View | `resources/views` | Halaman Blade per peran. |
| Komponen | `resources/views/components` | Navbar, shell admin, pagination, kartu rekap. |

### Alur data utama

```mermaid
flowchart LR
    A["Mahasiswa daftar<br/>+ unggah berkas"] --> B["Admin verifikasi"]
    B -->|"approved"| C["Admin plotting dosen"]
    C --> D["Admin buat jadwal"]
    D --> E["Dosen menilai"]
    E --> F["Admin draf + terbitkan<br/>berita acara"]
    F --> G["Admin tetapkan lulus"]
    G --> H["Mahasiswa unggah<br/>skripsi final"]
    H --> I["Admin verifikasi dokumen"]
    I -->|"diterima"| J["Status: selesai"]
```

### Tabel database utama

| Tabel | Isi |
|---|---|
| `users` | Akun dan peran (`admin`, `dosen`, `mahasiswa`). |
| `mahasiswas`, `dosens` | Profil yang terhubung ke `users`. `dosens` menyimpan NIDN dan kuota bimbingan. |
| `ruangans` | Daftar ruangan untuk jadwal. |
| `pengajuans` | Judul, jenis pengajuan, status, usulan pembimbing, plotting pembimbing &amp; penguji 1–3 beserta statusnya, status kelulusan. |
| `jadwals` | Tanggal, jam, ruangan, dosen, dan status kehadiran pembimbing. |
| `konsultasis` | Logbook bimbingan: status logbook, approval, presensi, dan berkas draf. |
| `dokumens` | Berkas pendaftaran dan skripsi final, termasuk versi dan status verifikasi. |
| `penilaians`, `detail__penilaians` | Kriteria rubrik, bobot, nilai per dosen, dan rekap nilai akhir. |
| `berita_acaras` | Nomor, status (`draft`/`terbit`), keputusan, nilai akhir, dan berkas PDF. |
| `seminar__proposals`, `skripsis` | Data khusus pendaftaran sempro dan sidang. |

Diagram ERD tersedia di [`docs/ERD_LARAS.erdplus`](docs/ERD_LARAS.erdplus) dan dapat dibuka dengan [erdplus](https://erdplus.com/).

### Status yang dipakai

| Domain | Nilai |
|---|---|
| Pengajuan | `pending`, `approved`, `rejected` |
| Kelulusan | `belum lulus`, `lulus`, `selesai` |
| Logbook | `draft`, `submitted`, `approved`, `rejected` |
| Presensi | `pending`, `hadir`, `tidak_hadir` |
| Plotting | `pending`, `diterima`, `ditolak` |
| Berita acara | `draft`, `terbit` |
| Keputusan sempro/sidang | `lulus`, `lulus bersyarat`, `tidak lulus` |

---

## Installation & Setup

### Prasyarat

- PHP 8.3 atau lebih baru, dengan ekstensi `pdo_pgsql` (atau `pdo_sqlite`).
- Composer 2.
- Node.js 20+ dan npm.
- PostgreSQL 14+ (opsional bila memakai SQLite).

### 1. Clone repositori

```bash
git clone https://github.com/wacana-PBL/LARAS.git
cd LARAS
```

### 2. Pasang dependensi PHP

```bash
composer install
```

### 3. Siapkan file environment

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Siapkan database

**PostgreSQL**

Buat database dan user:

```sql
CREATE DATABASE laras_pbl;
CREATE USER laras WITH PASSWORD 'password-anda';
GRANT ALL PRIVILEGES ON DATABASE laras_pbl TO laras;
```

Sesuaikan `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=laras_pbl
DB_USERNAME=laras
DB_PASSWORD=password-anda
```

> `.env.example` memakai port `5433`. Ubah ke port PostgreSQL di komputer Anda, umumnya `5432`.

**SQLite (cepat untuk mencoba)**

```bash
touch database/database.sqlite
```

```env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/ke/LARAS/database/database.sqlite
```

### 5. Jalankan migrasi dan data contoh

```bash
php artisan migrate --seed
```

Data contoh bersifat opsional. Untuk database kosong, cukup `php artisan migrate`.

### 6. Pasang dan build aset frontend

```bash
npm install
npm run build
```

### 7. Jalankan aplikasi

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`. Anda akan diarahkan ke halaman login.

Untuk pengembangan dengan hot reload:

```bash
npm run dev
```

di terminal terpisah dari `php artisan serve`.

### Perintah yang sering dipakai

| Perintah | Fungsi |
|---|---|
| `php artisan test` | Menjalankan seluruh test. |
| `php artisan migrate:fresh --seed` | Membangun ulang database dev dan mengisi data contoh. **Menghapus semua data.** |
| `php artisan route:list` | Melihat 101 route yang terdaftar. |
| `./vendor/bin/pint` | Merapikan gaya kode PHP. |
| `npm run build` | Build aset untuk produksi. |

---

## User Guide

### Login

1. Buka `/login`.
2. Isi email dan password.
3. Centang pernyataan kepemilikan akun.
4. Klik **Login**. Sistem mengarahkan ke dashboard sesuai peran.

### Mahasiswa

**Mengajukan dosen pembimbing**

1. Buka **Pengajuan → Pembimbing**.
2. Isi judul penelitian, semester, tahun ajaran, dan usulan dosen.
3. Kirim. Status pengajuan menjadi `pending`.
4. Tunggu verifikasi admin. Status terlihat di dashboard.

**Mengisi logbook bimbingan**

1. Buka **Bimbingan**.
2. Isi tanggal, metode (`online`/`offline`), catatan progres, dan berkas draf bila ada.
3. Pilih **Simpan draf** atau **Kirim ke dosen**.
4. Draf bisa diedit lagi. Logbook yang sudah dikirim menunggu review dosen.

**Mendaftar seminar proposal**

1. Pastikan minimal 3 konsultasi sudah disetujui dosen.
2. Buka **Pengajuan → Seminar Proposal**.
3. Isi judul, versi dokumen, dan unggah proposal (PDF/DOC/DOCX, maks. 10 MB).
4. Kirim. Admin akan memverifikasi.

**Mendaftar sidang skripsi**

1. Selesaikan bimbingan sesuai syarat.
2. Buka **Pengajuan → Sidang Skripsi**.
3. Isi form pendaftaran, lalu kirim.
4. Admin memverifikasi, melakukan plotting penguji, dan menetapkan jadwal.

**Mengunggah skripsi final**

1. Tunggu admin menetapkan status **Lulus** di dashboard bagian **Status Akhir**.
2. Unggah skripsi final (PDF, maks. 10 MB) dan bukti revisi (PDF/ZIP, opsional).
3. Pantau status verifikasi: `belum diverifikasi`, `diterima`, atau `ditolak`.
4. Bila ditolak, baca catatan admin lalu unggah ulang. Bila diterima, status menjadi **SELESAI**.

### Dosen

**Mereview logbook**

1. Buka **Bimbingan**.
2. Pilih logbook berstatus `submitted`.
3. Klik **Setujui** atau **Tolak** dan isi catatan bila menolak.
4. Catat presensi: `hadir` atau `tidak_hadir`.

**Menilai sempro**

1. Buka **Penilaian**.
2. Pilih mahasiswa.
3. Isi nilai tiap kriteria, lalu kirim. Nilai akhir muncul di halaman dan dashboard mahasiswa.

**Menilai sidang**

1. Buka **Penilaian**, lalu pilih mahasiswa yang panelnya memuat Anda.
2. Isi 4 kriteria rubrik. Total bobot harus 100.
3. Pilih keputusan: `lulus`, `lulus bersyarat`, atau `tidak lulus`.
4. Isi catatan revisi bila memilih `lulus bersyarat`.
5. Nilai gabungan muncul setelah semua panel mengisi.

### Admin

**Memverifikasi pendaftaran**

1. Buka **Verifikasi**.
2. Pilih pengajuan dari antrean.
3. Periksa data mahasiswa, dosen, dokumen, dan catatan konsultasi.
4. Klik **Setujui**, atau **Tolak / Revisi** dengan alasan.

**Plotting dosen**

1. Buka **Manajemen Data → Plotting**.
2. Pilih pembimbing dan penguji 1–3 untuk setiap pengajuan.
3. Simpan. Sistem menolak dosen yang kuota bimbingannya penuh atau mengisi dua peran sekaligus.

**Membuat jadwal**

1. Buka **Jadwal → Buat Jadwal**.
2. Pilih pengajuan, tanggal, jam, ruangan, dan dosen.
3. Untuk sempro, centang kehadiran pembimbing.
4. Simpan. Sistem menolak bentrok ruangan atau dosen.

**Menerbitkan berita acara**

1. Buka **Berita Acara**. Antrean memuat pengajuan seminar proposal dan sidang skripsi.
2. Pastikan penilaian semua penguji lengkap. Draf memakai kop dan isi form resmi F3 untuk seminar proposal atau F5 untuk sidang skripsi (data mahasiswa, dewan penguji, dan kolom tanda tangan).
3. Klik **Buat draf PDF**.
4. Periksa hasilnya lewat **Pratinjau PDF** (terbuka inline di tab baru), lalu klik **Terbitkan**.
5. Saat terbit, sistem mengirim email beserta lampiran PDF ke alamat akun mahasiswa. Alamat tersebut dapat diubah admin lewat **Manajemen Akun → Edit** atau oleh mahasiswa sendiri di halaman **Profil**.
6. Unduh PDF lewat tombol **Unduh PDF** bila perlu. Untuk mengirim ulang email dokumen yang sudah terbit, gunakan **Kirim ulang email**.

**Menutup alur studi**

1. Buka detail pengajuan di **Verifikasi**.
2. Pada bagian **Penutupan alur**, klik **Tetapkan Lulus**.
3. Setelah mahasiswa mengunggah skripsi final, buka **Dokumen skripsi final**.
4. Klik **Terima** untuk menyelesaikan studi, atau **Tolak** dengan catatan agar mahasiswa mengunggah ulang.

---

## API Documentation

Aplikasi ini adalah aplikasi web server-rendered, bukan REST API. Semua route berada di `routes/web.php` dan memakai autentikasi session + CSRF, bukan token. Tidak ada prefix `/api`.

Kontrak API awal untuk pengembangan berikutnya ada di [`docs/api-contract.md`](docs/api-contract.md). Dokumen itu adalah **rancangan**, belum diimplementasikan.

### Endpoint utama

| Method | URI | Nama route | Peran | Fungsi |
|---|---|---|---|---|
| GET | `/login` | `login` | publik | Form login |
| POST | `/login` | `login` | publik | Proses login |
| GET | `/mahasiswa/dashboard` | `mahasiswa.dashboard` | mahasiswa | Dashboard |
| GET | `/mahasiswa/bimbingan` | `mahasiswa.bimbingan` | mahasiswa | Daftar logbook |
| POST | `/mahasiswa/logbook` | `mahasiswa.logbook.store` | mahasiswa | Simpan/kirim logbook |
| PATCH | `/mahasiswa/logbook/{konsultasi}` | `mahasiswa.logbook.update` | mahasiswa | Ubah draf logbook |
| GET | `/mahasiswa/pengajuan/pembimbing` | `mahasiswa.pengajuan.pembimbing` | mahasiswa | Form usulan pembimbing |
| POST | `/mahasiswa/create/pengajuan/pembimbing` | `mahasiswa.create.pengajuan.pembimbing` | mahasiswa | Kirim usulan pembimbing |
| GET | `/mahasiswa/pendaftaran/sempro` | `mahasiswa.pendaftaran.sempro` | mahasiswa | Form sempro |
| POST | `/mahasiswa/pendaftaran/sempro` | `mahasiswa.pendaftaran.sempro.store` | mahasiswa | Kirim pendaftaran sempro |
| POST | `/mahasiswa/skripsi-final` | `mahasiswa.skripsi-final.store` | mahasiswa | Unggah skripsi final |
| GET | `/mahasiswa/jadwal` | `mahasiswa.jadwal` | mahasiswa | Jadwal mahasiswa |
| GET | `/dosen/bimbingan` | `dosen.bimbingan` | dosen | Logbook masuk |
| PATCH | `/dosen/logbook/{konsultasi}` | `dosen.logbook.review` | dosen | Review logbook |
| PATCH | `/dosen/logbook/{konsultasi}/presensi` | `dosen.logbook.presensi` | dosen | Catat presensi |
| GET | `/dosen/penilaian/{pengajuan}` | `dosen.penilaian.show` | dosen | Form penilaian sidang |
| PUT | `/dosen/penilaian/{pengajuan}` | `dosen.penilaian.update` | dosen | Simpan nilai sidang |
| GET | `/dosen/detail-penilaian/{pengajuan?}` | `dosen.detail-penilaian.form` | dosen | Form penilaian sempro |
| PUT | `/dosen/detail-penilaian/{pengajuan}` | `dosen.detail-penilaian.update` | dosen | Simpan nilai sempro |
| GET | `/admin/verifikasi` | `admin.verifikasi` | admin | Antrean verifikasi |
| PATCH | `/admin/verifikasi/{pengajuan}` | `admin.verifikasi.decide` | admin | Setujui/tolak pengajuan |
| PUT | `/admin/plotting/{pengajuan}` | `admin.plotting.update` | admin | Simpan plotting |
| POST | `/admin/store/jadwal` | `admin.store.jadwal` | admin | Buat jadwal |
| POST | `/admin/berita-acara/{pengajuan}/draft` | `admin.berita-acara.draft` | admin | Buat draf PDF |
| POST | `/admin/berita-acara/{pengajuan}/terbit` | `admin.berita-acara.publish` | admin | Terbitkan berita acara |
| GET | `/admin/berita-acara/{pengajuan}/pratinjau` | `admin.berita-acara.preview` | admin | Lihat PDF inline |
| POST | `/admin/berita-acara/{pengajuan}/email` | `admin.berita-acara.email` | admin | Kirim ulang email berita acara terbit |
| PATCH | `/admin/kelulusan/{pengajuan}` | `admin.kelulusan.tetapkan` | admin | Tetapkan status lulus |
| PATCH | `/admin/dokumen/{dokumen}/kelulusan` | `admin.dokumen.verifikasi` | admin | Verifikasi skripsi final |

Total route terdaftar: **101** (`php artisan route:list`).

### Parameter dan respons

Sebagian controller mengembalikan JSON bila request memakai header `Accept: application/json` atau `X-Requested-With: XMLHttpRequest`.

**Contoh: `GET /dosen/penilaian/{pengajuan}`**

```json
{
  "data": {
    "pengajuan": {
      "id": 12,
      "judul_penelitian": "Implementasi Sistem Manajemen Sidang Skripsi Berbasis Web",
      "jenis_pengajuan": "sidang skripsi",
      "status_pengajuan": "approved"
    },
    "rubrik": [
      {
        "kriteria": "Kualitas Konsep & Metodologi",
        "bobot": 30,
        "nilai": { "nilai_skor": 85 }
      }
    ],
    "rekap": {
      "lengkap": false,
      "nilai_akhir": null,
      "keputusan": null,
      "panel": {}
    }
  }
}
```

**Contoh: `PUT /dosen/penilaian/{pengajuan}`**

Body:

```json
{
  "scores": { "1": 85, "2": 82, "3": 88, "4": 90 },
  "keputusan": "lulus bersyarat",
  "catatan_revisi": "Rapikan Bab 4."
}
```

Respons:

```json
{
  "data": {
    "lengkap": true,
    "nilai_akhir": 86.15,
    "keputusan": "lulus bersyarat",
    "panel": {
      "penguji 1": { "dosen": "Dr. Anita Hidayati, S.Kom., M.Kom.", "nilai": 86.15 }
    }
  }
}
```

**Contoh: `POST /mahasiswa/pendaftaran/sempro`**

Form `multipart/form-data`:

| Field | Tipe | Aturan |
|---|---|---|
| `judul_penelitian` | string | wajib, maks. 255 |
| `versi_dokumen` | string | wajib, maks. 30 |
| `file` | file | wajib, PDF/DOC/DOCX, maks. 10 MB |

Respons JSON (bila diminta):

```json
{
  "data": {
    "id": 41,
    "kategori_dokumen": "seminar_proposal",
    "status_verifikasi": "belum diverifikasi",
    "nama_file": "proposal.pdf"
  }
}
```

### Kode status

| Kode | Arti di aplikasi |
|---|---|
| 200 | Halaman atau data berhasil dimuat. |
| 302 | Redirect setelah aksi form. |
| 403 | Peran tidak berhak atau data bukan miliknya. |
| 404 | Data tidak ditemukan atau bukan bagian panel dosen. |
| 409 | Aksi terkunci, misalnya berita acara sudah terbit. |
| 422 | Validasi gagal. |

---

## Testing

Test memakai PHPUnit dengan database SQLite `:memory:` (lihat `phpunit.xml`), jadi tidak menyentuh database pengembangan.

```bash
php artisan test
```

Hasil terakhir pada `main`:

```
Tests:    50 passed (257 assertions)
Duration: 39.49s
```

### Cakupan test

| Berkas | Skenario |
|---|---|
| `AuthenticationTest`, `RegistrationTest`, `PasswordResetTest`, `PasswordUpdateTest`, `EmailVerificationTest`, `PasswordConfirmationTest` | Alur autentikasi Breeze. |
| `ProfileTest` | Tampil, ubah, dan hapus akun. |
| `RoleProfileAndDashboardTest` | Profil dan dashboard untuk ketiga peran memakai data asli. |
| `PendaftaranSemproTest` | Syarat minimal konsultasi dan penyimpanan pendaftaran sempro. |
| `PenjadwalanTest` | Validasi jadwal, bentrok ruangan, dan bentrok dosen. |
| `SidangSkripsiTest` | Rekap penilaian panel, penerbitan PDF berita acara sidang, dan pembimbing tanpa presensi. |
| `BeritaAcaraSemproTest` | Draf, PDF, penerbitan, dan unduhan berita acara seminar proposal. |
| `ModelRelationshipConstraintTest` | Relasi antar model dan constraint database. |
| `JadwalRuanganRelationshipsTest` | Relasi jadwal dan ruangan. |
| `PlottingMigrationCompatibilityTest` | Kompatibilitas migrasi plotting lama dan pemetaan peran penguji. |
| `PenilaianRelationshipsTest` (Unit) | Relasi penilaian dan detail penilaian. |

### Pemeriksaan manual yang disarankan

1. Login dengan tiga peran dan pastikan dashboard masing-masing tampil.
2. Daftarkan sempro dengan kurang dari 3 konsultasi, lalu pastikan muncul pesan validasi.
3. Buat dua jadwal di ruangan dan jam yang sama, lalu pastikan jadwal kedua ditolak.
4. Terbitkan berita acara, lalu coba ubah penilaian. Harus ditolak dengan kode 409.
5. Unggah skripsi final sebelum status `lulus`. Harus ditolak.
6. Unduh dokumen sebagai mahasiswa lain. Harus ditolak dengan kode 403.

---

## Development Team

| Nama | Peran |
|---|---|
| Nadra Zaki Saputra | Project Manager & Frontend |
| William Sembiring Brahmana | Head Backend |
| Asfar Azuria | Backend & Analytic |
| Daffa Islamy Naufal | Frontend |
| Andi Muhammad Rayyan Jeang | UI/UX & Frontend |

---

## License

Proyek ini dilisensikan di bawah **MIT License**. Lihat [`composer.json`](composer.json) untuk keterangan lisensi.

Laravel adalah perangkat lunak sumber terbuka yang dilisensikan di bawah [MIT License](https://opensource.org/licenses/MIT).
