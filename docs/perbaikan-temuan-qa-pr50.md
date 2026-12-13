# Perbaikan Temuan QA PR #50 (Halaman Ruangan) dan 3 Error 500 Lama

Tindak lanjut laporan `LAPORAN-QA-PR50.md` sesuai persetujuan owner ("Semua" pada item 14). Otorisasi tetap dipertahankan: seluruh route admin tetap berada di grup middleware `Role:admin`, dan form request terkait memverifikasi peran admin.

## 1. Input bertipe array menyebabkan 500 di view ruangan

- **Penyebab:** Saat request `store` atau `update` mengirim input bertipe array (misalnya `kode_ruangan[]` atau `nama_gedung[]`), Laravel me-redirect kembali dengan `_old_input` berisi array. Di Blade, `value="{{ old('...') }}"` melempar `htmlspecialchars(): Argument #1 must be of type string, array given`. Selain itu, aturan validasi di `StoreRuanganRequest` dan `UpdateRuanganRequest` belum memakai `bail`.
- **Perbaikan:**
  - `resources/views/admin/ruangan.blade.php`, `resources/views/admin/ruangan-create.blade.php`, dan `resources/views/admin/ruangan-show.blade.php` menjaga nilai `old()` menggunakan `is_string(...)` sebelum dirender ke atribut `value`.
  - `app/Http/Requests/StoreRuanganRequest.php` dan `app/Http/Requests/UpdateRuanganRequest.php` menambahkan `bail` pada rule `kode_ruangan` dan `nama_gedung` (serta `Rule::unique(...)->ignore($this->route('ruangan'))` di `UpdateRuanganRequest`) agar input non-string langsung berhenti di validasi `string`.

## 2. Tata letak ponsel 360px & teks panjang 255 karakter di halaman ruangan

- **Penyebab:**
  - Pada viewport 360px, heading di `/admin/create/ruangan/form` dan `/admin/edit/ruangan/{ruangan}` memakai `flex-1` tanpa basis minimum sehingga tombol "Kembali ke Daftar Ruangan" menimpa judul; di `/admin/ruangan`, daftar hanya memakai tabel `min-w-[640px]` sehingga aksi Edit/Hapus tersembunyi di luar layar ponsel.
  - Kode ruangan atau nama gedung sepanjang 255 karakter tanpa spasi mendorong kolom lain di tabel desktop keluar layar.
- **Perbaikan:**
  - `resources/views/admin/ruangan-create.blade.php` dan `resources/views/admin/ruangan-show.blade.php` memakai `flex-[1_1_12rem]` pada heading dan `max-w-full` pada tautan "Kembali ke Daftar Ruangan".
  - `resources/views/admin/ruangan.blade.php` memakai `flex-[1_1_12rem]` pada blok judul header, menambahkan tampilan kartu khusus layar kecil (`md:hidden`) yang konsisten dengan `resources/views/admin/account.blade.php`, dan memakai `table-fixed` serta `break-words` pada tabel `md:block` agar teks panjang tanpa spasi membungkus rapi.

## 3. Error 500 lama #1 — `GET /admin/edit/dosen/{dosen}` & `PUT /admin/update/dosen/{dosen}`

- **Penyebab:**
  - `resources/views/dosen/show.blade.php` memakai layout dosen dan memanggil `route('update.dosen')` (tidak ada; seharusnya `admin.update.dosen`) serta menautkan tombol "Kembali" ke `route('dosen.dashboard')` (403 untuk admin).
  - `app/Http/Requests/UpdateDosenRequest.php` mengembalikan `false` pada `authorize()` dan tidak memiliki rule validasi.
  - `DosenController::update()` mengarahkan redirect ke `route('dosen.show')` yang tidak terdaftar dan mewajibkan `password` meski kosong.
- **Perbaikan:**
  - `resources/views/dosen/show.blade.php` dipindahkan ke `@extends('layouts.app')` dan `<x-admin-shell active="Manajemen Data">`, diarahkan ke `route('admin.update.dosen', $dosen)`, tombol kembali diarahkan ke `route('admin.daftar-dosen')`, nilai `old()` dilindungi dengan `is_string(...)`, dan kolom password baru bersifat opsional (kosongkan bila tetap).
  - `app/Http/Requests/UpdateDosenRequest.php` mengizinkan hanya admin (`$this->user()?->role === 'admin'`) dan memvalidasi `nama_dosen`, `email` (unik dengan mengabaikan `$dosen?->id_pengguna`), serta `password` (`nullable`, `min:8`).
  - `app/Http/Controllers/DosenController.php` memakai `$request->validated()`, memperbarui password hanya bila diisi, dan mengarahkan redirect ke `route('admin.edit.dosen', $dosen)`.

## 4. Error 500 lama #2 — `GET /admin/jadwal/{tanggal}`

- **Penyebab:** `JadwalController::show(User $user, string $tanggal)` menginjeksi model `User` kosong dari container sehingga tidak cocok dengan cabang role mana pun, menyebabkan `$jadwals` tidak terdefinisi dan `compact('jadwals')` melempar error 500 untuk input apa pun.
- **Perbaikan:**
  - `app/Http/Controllers/JadwalController.php` mengganti signature `show(Request $request, string $tanggal)`, memvalidasi format `YYYY-MM` (`^\d{4}-(0[1-9]|1[0-2])\z`, mengembalikan 404 bila tidak valid), memverifikasi peran admin (403 bila bukan admin), memfilter `Jadwal` pada rentang awal–akhir bulan dengan `Carbon::createFromFormat('!Y-m', $tanggal)` dan `whereDate`, memuat relasi pengajuan/dosen/ruangan serta `siapDijadwalkan` seperti `index()`, lalu merender `view('admin.jadwal', compact('jadwals', 'siapDijadwalkan', 'tanggal'))`.
  - `resources/views/admin/jadwal.blade.php` menampilkan banner filter bulan aktif beserta tautan kembali ke `route('admin.jadwal')` saat `$tanggal` terisi.

## 5. Error 500 lama #3 — `GET /admin/dokumen/{dokumen}`

- **Penyebab:** `DokumenController::show(Dokumen $dokumen)` langsung memanggil `Storage::disk($disk)->download(...)` tanpa memeriksa keberadaan berkas di disk `local` maupun `public`, sehingga file yang hilang memicu 500.
- **Perbaikan:** `app/Http/Controllers/DokumenController.php` memeriksa `filled($dokumen->file_path)` serta keberadaan file pada disk `local` atau `public`, dan mengembalikan HTTP 404 (`abort_unless` / `abort_if`) bila berkas tidak ditemukan—konsisten dengan `KelulusanController::download`. Berkas yang tersedia tetap diunduh dengan nama file aslinya.

## Daftar File yang Diubah / Ditambah

- `app/Http/Requests/StoreRuanganRequest.php`
- `app/Http/Requests/UpdateRuanganRequest.php`
- `app/Http/Requests/UpdateDosenRequest.php`
- `app/Http/Controllers/DosenController.php`
- `app/Http/Controllers/JadwalController.php`
- `app/Http/Controllers/DokumenController.php`
- `resources/views/admin/ruangan.blade.php`
- `resources/views/admin/ruangan-create.blade.php`
- `resources/views/admin/ruangan-show.blade.php`
- `resources/views/admin/jadwal.blade.php`
- `resources/views/dosen/show.blade.php`
- `tests/Feature/ManajemenRuanganTest.php`
- `tests/Feature/PerbaikanError500AdminTest.php`
- `docs/perbaikan-temuan-qa-pr50.md`

## Verifikasi

- **PHPUnit targeted (`ManajemenRuanganTest` + `PerbaikanError500AdminTest`):** 10 lulus, 93 assertions.
- **PHPUnit penuh (`php artisan test --compact`, SQLite `:memory:` via `phpunit.xml`):** 162 tes (161 lulus, 1 dilewati bawaan `PendaftaranSkripsiConcurrencyTest` yang memerlukan PostgreSQL lokal), 1599 assertions.
- **Vite / Tailwind build (`npm run build`):** lulus dalam 2.68s (setelah `npm ci --ignore-scripts`).
- **Laravel Pint (`php vendor/bin/pint --test` pada 8 file PHP yang disentuh):** lulus tanpa issue.
