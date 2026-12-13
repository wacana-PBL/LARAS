# Halaman `/admin/ruangan` (HTTP 500)

## Penyebab

QA produksi (read-only) menemukan `/admin/ruangan` selalu mengembalikan 500. Log produksi (`storage/logs/laravel.log` container LARAS Production, 2026-12-13 21:12–21:15 UTC) mencatat:

```
production.ERROR: View [admin.ruangan] not found. InvalidArgumentException ... FileViewFinder.php:138
```

Route, `RuanganController`, `StoreRuanganRequest`/`UpdateRuanganRequest`, model, factory, dan seeder ruangan sudah ada sejak commit `097d20b`, tetapi view `admin.ruangan`, `admin.ruangan-create`, dan `admin.ruangan-show` tidak pernah di-commit. Akibatnya ketiga halaman GET (`admin.ruangan`, `admin.create.ruangan.form`, `admin.edit.ruangan`) gagal 500. Halaman ini tidak ditautkan dari navbar.

## Perbaikan

- Menambahkan tiga view Blade dengan pola yang sama seperti halaman Manajemen Akun (`x-admin-shell`, `x-flash-toast`): daftar ruangan + form tambah, form tambah terpisah, dan form edit. Route dan request yang sudah ada tidak diubah.
- `RuanganController::index()` memuat `jadwals_count` (satu query, diurutkan per kode) agar tombol Hapus hanya tampil untuk ruangan yang belum dipakai jadwal.
- `RuanganController::destroy()` menolak menghapus ruangan yang dipakai jadwal (redirect dengan pesan error) karena foreign key `jadwals.id_ruangan` akan memicu 500.
- Navbar tidak diubah; menautkan halaman ini ke menu adalah keputusan terpisah.

## Verifikasi

`tests/Feature/ManajemenRuanganTest.php`: halaman daftar, form tambah, dan form edit 200 untuk admin; non-admin 403; ruangan yang dipakai jadwal tidak terhapus. Tanpa view baru, tes halaman daftar gagal dengan `View [admin.ruangan] not found`. Seluruh suite (`php artisan test --compact`, SQLite `:memory:` dari phpunit.xml) lulus: 123 tes, 1312 assertions. Tidak ada merge atau deploy.
