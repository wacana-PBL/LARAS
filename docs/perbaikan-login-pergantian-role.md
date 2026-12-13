# Login setelah pergantian role

Login berhasil sekarang selalu mengarah ke dashboard role akun yang baru masuk. `AuthenticatedSessionController::store()` membuang `url.intended` dan memakai redirect named route dashboard, tanpa mengubah autentikasi, middleware role, atau logout.

Alasannya: setelah logout menghapus sesi, request dari tab lama masih dapat membuat intended URL baru untuk role akun sebelumnya. Menghormati URL itu setelah login akun lain membawa user ke halaman yang tidak boleh diakses. Kebijakan yang disetujui owner adalah membuang seluruh intended, sehingga deep link role yang sama dan URL eksternal juga tidak digunakan setelah login.

## Verifikasi lokal

Pengujian dilakukan pada worktree terisolasi branch `fix/role-login-dashboard`, berbasis `origin/main` commit `790b8c1370f5094f59999ba01b68ac2d39d72f70`, menggunakan PHP 8.5.13 dan Laravel 13.42.0. Dependensi dipasang dari composer.lock, tanpa perubahan dependensi. Bootstrap Boost dijalankan; perubahan file panduan yang dihasilkan tidak dimasukkan ke patch.

`tests/Feature/Auth/RoleSwitchTest.php` mencakup:

- Keenam pasangan role berbeda antara admin, dosen, dan mahasiswa, dengan login akun awal (remember aktif), logout, request guest ke dashboard lama yang mengisi intended, kemudian login akun baru.
- Identitas user baru, redirect ke dashboard yang benar, dashboard baru 200, intended dihapus, dan akses dashboard role lama tetap 403.
- Intended deep link role sama, lintas role, dan URL eksternal semuanya dibuang.
- Logout menghapus intended dan atribut sesi akun lama, mengganti session ID dan token CSRF, serta mengharuskan login untuk ketiga dashboard.

Sebelum perbaikan, sepuluh kasus tes baru menghasilkan sembilan gagal dan satu lulus: keenam pasangan role dan ketiga intended URL gagal pada tujuan redirect; invalidasi logout sudah lulus. Setelah perbaikan, `php artisan test --compact tests/Feature/Auth` menghasilkan **29 tes lulus, 208 assertions**. `php vendor/bin/pint --dirty --format agent` selesai dan merapikan controller. Pengujian memakai konfigurasi phpunit.xml: SQLite `:memory:`, session/cache array, dan APP_KEY sementara khusus proses tes; tidak memakai kredensial atau data produksi.

## Batasan dan risiko

- Deep link yang dahulu dilanjutkan sesudah login kini selalu diganti dashboard, sesuai kebijakan owner.
- Tes HTTP menguji request tab lama secara deterministik; tidak mereproduksi browser prefetch, back/forward cache, atau race request bersamaan.
- Perubahan ini memperbaiki tujuan redirect login. Investigasi sebelumnya hanya menemukan 403 lintas role dan dashboard mahasiswa 200 pada log yang tersedia; penyebab laporan HTTP 500 belum terkonfirmasi dan tidak diklaim selesai.
- Fallback role tidak dikenal dan alur intended pada verifikasi email/konfirmasi password tidak diubah karena di luar perubahan login minimal ini.
- Tidak ada merge atau deploy produksi. Patch perlu direview sebelum diterapkan; pemeriksaan produksi setelah deploy merupakan pekerjaan berikutnya setelah izin owner.
