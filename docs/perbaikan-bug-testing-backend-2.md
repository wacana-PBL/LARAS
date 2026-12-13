# Perbaikan Bug Testing Tahap 2 (Backend)

Ringkasan perbaikan backend atas temuan testing tim. Bagian frontend (toast, lihat kata sandi, tata letak
login, dan lain-lain) dikerjakan terpisah.

## 1. Dosen membuka "Input Nilai" dapat 404

- **Penyebab:** bukan PR #38. Route penilaian (`/dosen/penilaian/{id}`, `/dosen/detail-penilaian/{id}`) tidak pernah
  dihapus. Halaman Jadwal dosen menampilkan semua jadwal di mana dosen terlibat (termasuk sebagai pembimbing) dan
  selalu memberi tombol "Input Nilai", padahal controller penilaian hanya mengizinkan panel penilai:
  - sidang skripsi: penguji aktif, ditambah pembimbing **hanya bila** jadwal menandai pembimbing hadir;
  - seminar proposal: dosen yang ditugaskan dan tidak menolak;
  - jenis lain (mis. jadwal bimbingan lama) tidak punya form penilaian.
  Dosen di luar panel yang menekan tombol itu mendapat `abort(404)` dari otorisasi.
- **Perbaikan:** aturan "siapa boleh menilai" dipusatkan di `PenilaianSidang::bolehMenilai()` dan dipakai oleh
  otorisasi controller sekaligus tombol di halaman Jadwal. Tombol hanya muncul bila halaman tujuan memang bisa
  dibuka; selain itu tampil keterangan "Anda tidak termasuk penilai jadwal ini". Otorisasi tidak dilonggarkan,
  dan route yang dihapus PR #35/#38 tidak dikembalikan.

## 2. Pengajuan yang ditolak dosen hilang dari daftar penugasan

- **Penyebab:** saat dosen menolak pengajuan pembimbing, pengajuan dialihkan ke dosen usulan berikutnya
  (`id_pembimbing` diganti). Begitu pula bila admin mengganti penguji yang menolak. Daftar penugasan dosen hanya
  mencari dari kolom peran saat ini, sehingga dosen yang menolak tidak lagi melihatnya.
- **Perbaikan:** tabel baru `penolakan_penugasans` (id_pengajuan, id_dosen, peran) diisi setiap kali dosen
  menolak. Daftar penugasan menampilkan pengajuan tersebut dengan status "Ditolak" tanpa tombol aksi; dosen yang
  sudah diganti tetap tidak bisa mengubah keputusan (403).

## 3. Jadwal di dashboard belum sinkron

- **Penyebab:**
  - Dashboard admin ("Sidang Hari Ini" dan "Agenda Terdekat") ikut menghitung tabel lama `seminar__proposals` dan
    `skripsis` (hanya diisi seeder factory), sedangkan halaman Jadwal memakai tabel `jadwals`.
  - "Hari ini" dihitung dalam UTC, padahal jadwal diisi dalam WIB (selisih tanggal pukul 00.00-07.00 WIB).
  - Agenda tidak menampilkan tanggal, sehingga jadwal minggu depan terlihat seperti hari ini.
  - Dashboard mahasiswa mengambil tanggal sidang hanya dari pengajuan aktif terbaru; bila ada pengajuan aktif
    yang lebih baru tanpa jadwal, tampil "Belum dijadwalkan" walau halaman Jadwal sudah berisi.
  - "Tindakan Diperlukan" di dashboard dosen ikut memakai tabel lama.
- **Perbaikan:** semua dashboard memakai tabel `jadwals` (sumber yang sama dengan halaman Jadwal), tanggal
  "hari ini" memakai WIB (`Jadwal::hariIni()`), agenda mencantumkan tanggal, dan dashboard mahasiswa
  menampilkan jadwal terdekat dari semua pengajuannya.

## 4. Penilaian: store dan update tergabung dalam `update()`

Penilaian bersifat final: kiriman kedua dari dosen yang sama ditolak (409), jadi memang hanya ada satu aksi.
Aksi diganti namanya menjadi `store()` / `storeSempro()` dengan route `POST`:

| Lama | Baru |
| --- | --- |
| `PUT /dosen/penilaian/{id}` `dosen.penilaian.update` | `POST /dosen/penilaian/{id}` `dosen.penilaian.store` |
| `PUT /dosen/detail-penilaian/{id}` `dosen.detail-penilaian.update` | `POST /dosen/detail-penilaian/{id}` `dosen.detail-penilaian.store` |

Form penilaian sidang dan sempro tidak lagi mengirim `_method=PUT`.

## 5. Halaman lambat (jumlah query)

Database produksi masih di us-east-2 (sekitar 0,7 detik per query), jadi yang dikurangi adalah jumlah query.
Angka dari `tests/Feature/JumlahQueryHalamanTest.php` (tanpa query sesi/autentikasi, data uji 16 mahasiswa):

| Halaman | Sebelum | Sesudah | Penyebab utama |
| --- | --- | --- | --- |
| `/admin/dashboard` | 12 | 8 | query tabel lama `seminar__proposals`/`skripsis`, agenda memuat semua jadwal |
| `/admin/plotting` | 15 | 5 | eager load 4 relasi pengajuan per dosen (seluruh tabel pengajuan) yang tidak dipakai view; 4 query dosen per peran |
| `/admin/berita-acara` | 11 + 1 per pengajuan (27) | 9 | `rubrik_kriterias` di-query ulang untuk setiap pengajuan (N+1) |
| `/admin/jadwal` | 9 | 7 | 4 query dosen per peran |
| `/dosen/pengajuan` | 6 | 5 | 4 query dosen per peran |
| `/dosen/jadwal` | 10 | 7 | 4 query dosen per peran |
| `/mahasiswa/dashboard` | 19 | 9 | tiga query pengajuan terpisah beserta relasinya, dua query hitung logbook |

Teknik: `Pengajuan::muatDosenPeran()` memuat pembimbing dan penguji 1-3 dengan satu query (atau memakai daftar
dosen yang sudah dimuat), rubrik bawaan dibaca sekali per request, dan eager load yang tidak dipakai dihapus.
Layout dan notifikasi navbar tidak menjalankan query (notifikasi masih data statis). Dashboard dosen (9 query) dan
halaman penilaian dosen (5) tidak berubah. Sisa latensi sebanding dengan jumlah query x 0,7 detik dan baru turun
signifikan setelah database dipindah (dikerjakan terpisah).

## Deploy

Ada migrasi tambahan `2026_12_14_000001_create_penolakan_penugasans_table` (hanya membuat tabel baru).
Ikuti `docs/deploy-server.md`; deploy menunggu persetujuan owner.

Test: `tests/Feature/PerbaikanBugBackendTest.php`, `tests/Feature/JumlahQueryHalamanTest.php`.
