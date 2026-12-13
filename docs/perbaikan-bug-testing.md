# Dokumentasi Perbaikan Bug Backend & Pengujian — LARAS (QA Testing Report)

Dokumen ini merangkum investigasi akar masalah (*root cause*), implementasi perbaikan backend, pembaruan skema/seeder, hasil pengujian otomatis, dan verifikasi performa pada proyek **LARAS** (Laravel + Neon Postgres) atas lima temuan QA testing.

---

## 1. Ringkasan 5 Temuan & Perbaikan

| No | Temuan QA | Akar Masalah (*Root Cause*) | Ringkasan Perbaikan Backend |
| :- | :--- | :--- | :--- |
| **1** | Halaman putih raw `"409 Conflict"` saat **Simpan Penugasan** & penguji kurang | Handler pengecualian di `bootstrap/app.php` belum menangani `HttpException` 409 untuk submit form web non-JSON, pesan `abort_if(..., 409)` di beberapa controller terlalu singkat, `PlottingDosenPengajuanController::index` memicu N+1 pada relasi `beritaAcara`, dan `DosenSeeder` baru berisi 5 dosen (di DB dev baru 1 dosen). | Menambahkan exception renderer 409 khusus request web non-GET (`redirect()->back()->withInput()->with('error', $message)`), mempertahankan respons 409 JSON untuk API/`*Json()`, memperjelas pesan konflik Bahasa Indonesia, eager-load `beritaAcara`, dan menambah 3 dosen penguji di `DosenSeeder` (total 8 dosen idempoten; DB aktif menjadi 9 dosen dengan 8 berkapasitas penguji). |
| **2** | Kartu dashboard **Siap Dijadwalkan (1)** mengarah ke **Penjadwalan Sidang & Sempro** yang kosong | `ProfileController::index()` menghitung `approved` tanpa filter `jenis_pengajuan` (`seminar proposal` / `sidang skripsi`), sedangkan `JadwalController::create()` memakai filter `jenis_pengajuan` tanpa mengecek `seminar_proposal`/`skripsi`, dan `JadwalController::index()` belum mengirimkan daftar `$siapDijadwalkan`. | Menyeragamkan query melalui scope `Pengajuan::scopeSiapDijadwalkan()` di `ProfileController::index()`, `JadwalController::index()`, `JadwalController::create()`, dan `JadwalController::edit()`; mengirimkan `$siapDijadwalkan` (eager-loaded `mahasiswa` & relasi peran dosen) ke view `admin.jadwal`. |
| **3** | Latensi navigasi landing page (`/`) mencapai `18.70 s` LCP | `SESSION_DRIVER=database` dan `CACHE_STORE=database` membuat setiap request `/` dan `/login` melakukan round-trip sinkron ke Neon Postgres jarak jauh (`ap-southeast-1`) sebanyak 2–3 query (~202–557 ms/request di PHP kernel, memburuk saat cold start atau antrean koneksi). | Menghapus middleware sesi/cookie/CSRF (`EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `ShareErrorsFromSession`, `PreventRequestForgery`) pada `Route::redirect('/', 'login')`, serta mengubah default sesi & cache menjadi `file` di `.env`, `.env.example`, `config/session.php`, dan `config/cache.php` tanpa menyentuh konfigurasi koneksi Postgres. |
| **4** | Dropdown **Ruangan Sidang \*** kosong & butuh input lokasi manual | `RuanganSeeder` sebelumnya tidak pernah dijalankan di DB dev (`ruangans = 0`) dan memakai data acak factory, sementara `Penjadwalan::simpan()` menormalisasi huruf kecil seluruh input manual `lokasi_jadwal` dan `periksa()` membandingkan `id_ruangan` secara longgar. | Mengisi `RuanganSeeder` dengan 8 ruangan default idempoten (`firstOrCreate` berdasarkan `kode_ruangan`), menambahkan pesan validasi Indonesia pada `StoreJadwalRequest`, serta memperbarui `Penjadwalan::simpan()` & `periksa()` agar mendukung input `id_ruangan` maupun manual `lokasi_jadwal` (pencocokan case-insensitive terhadap ruangan yang sudah ada, mempertahankan kapitalisasi input manual baru, serta pengecekan bentrok aman saat `id_ruangan === null`). |
| **5** | Tambah/edit/hapus **Kriteria Penilaian** di `admin/rubrik` tidak tersimpan | Tidak ada tabel, model, controller, maupun endpoint penyimpanan untuk rubrik default admin; halaman `admin/rubrik` sebelumnya memakai array statis. | Menambahkan tabel `rubrik_kriterias`, model `RubrikKriteria`, `RubrikKriteriaSeeder`, serta `RubrikController` (`GET /admin/rubrik` dan `PUT /admin/rubrik`) yang memvalidasi keunikan nama & total bobot tepat `100%`, lalu menghubungkan `PenilaianSidang::rubrikBawaan()` ke database dengan fallback aman ke `DEFAULT_RUBRIK`. |

---

## 2. Detail Arsitektur & Implementasi Per Bug

### Bug 1 — Penanganan Konflik 409 & Seeder Dosen Penguji
- **`bootstrap/app.php`**: Menambahkan `$exceptions->render(function (HttpExceptionInterface $exception, Request $request) ...)` untuk status `409`:
  - Request `api/*`, `expectsJson()`, serta method `GET`/`HEAD` dilewati agar respons JSON API test (`409 Conflict`) dan halaman `resources/views/errors/409.blade.php` tetap berjalan normal.
  - Request form web (`POST`/`PUT`/`PATCH`/`DELETE`) diarahkan kembali (`redirect()->back()->withInput(...)->with('error', $message)`) dengan mengecualikan field sensitif (`password`, `password_confirmation`, `current_password`).
- **Pesan Konflik & Validasi Bahasa Indonesia**:
  - `PlottingDosenPengajuanController::index()` menambahkan `'beritaAcara'` ke eager-loading `Pengajuan::with(...)` sehingga view tidak memicu query N+1.
  - `PlottingDosenPengajuanController::update()` menambahkan pesan validasi untuk `assignments.*.distinct` dan `assignments.*.exists`, memperjelas pesan 409 (`Penugasan tidak dapat diubah karena berita acara sidang sudah terbit.`), dan melempar ulang `ValidationException` bila `$request->expectsJson()`.
  - Pesan 409 juga diperjelas pada `BeritaAcaraController`, `JadwalController::destroy()`, `PengajuanController::decidePlotting()`, `PenilaianController`, dan `App\Services\Penjadwalan`.
- **`database/seeders/DosenSeeder.php`**: Menambahkan 3 dosen dengan peran penguji (`Ir. Rahmat Hidayat, M.Kom.`, `Dr. Siti Nurhayati, M.T.`, `Fajar Pratama, S.Kom., M.Cs.`) melengkapi 5 dosen yang sudah ada (total 8 dosen di seeder), idempoten terhadap `nidn`, `nama_dosen`, dan `email` akun terkait.

### Bug 2 — Konsistensi Data `"Siap Dijadwalkan"`
- **`app/Models/Pengajuan.php`**: Menambahkan `scopeSiapDijadwalkan(Builder $query)` dengan kriteria tunggal:
  - `is_active = true`
  - `jenis_pengajuan IN ('seminar proposal', 'sidang skripsi')`
  - `status_pengajuan = 'approved'`
  - Tidak memiliki relasi `jadwal`, `seminar_proposal`, maupun `skripsi`.
- **`app/Http/Controllers/ProfileController.php`**: `counts['approved']` kini memanggil `Pengajuan::siapDijadwalkan()->count()`.
- **`app/Http/Controllers/JadwalController.php`**:
  - `index()` mengirim `$jadwals` dan `$siapDijadwalkan` (menggunakan `Pengajuan::siapDijadwalkan()->with(['mahasiswa', ...Pengajuan::ROLE_RELATIONS])->latest('id')->get()`).
  - `create()` memakai scope `siapDijadwalkan()` yang sama serta model `Ruangan::orderBy('kode_ruangan')->get()`.
  - `edit()` menampilkan pengajuan `siapDijadwalkan()` ditambah pengajuan yang sedang diedit (`orWhere('id', $jadwal->id_pengajuan)`).

### Bug 3 — Eliminasi Overhead Query Neon pada `/` & `/login`
- **`routes/web.php`**: Rute `Route::redirect('/', 'login')` mengecualikan stack middleware sesi/cookie/CSRF Laravel 13 (`EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `ShareErrorsFromSession`, `PreventRequestForgery`). Catatan teknis: di Laravel 13, middleware CSRF default dalam grup `web` adalah `PreventRequestForgery` (bukan `ValidateCsrfToken`), sehingga mengecualikan `PreventRequestForgery::class` mencegah `RuntimeException: Session store not set on request.` saat menambahkan cookie `XSRF-TOKEN`.
- **`.env`, `.env.example`, `config/session.php`, `config/cache.php`**: Mengubah driver sesi dan cache ke `file` (`SESSION_DRIVER=file`, `CACHE_STORE=file`), sehingga permintaan publik `/` dan `/login` mengeksekusi **0 query database**. Konfigurasi `pgsql` (pooled `-pooler` + `PDO::ATTR_EMULATE_PREPARES`) dan `pgsql_direct` tetap dipertahankan tanpa `ATTR_PERSISTENT` demi stabilitas dengan PgBouncer Neon.

### Bug 4 — Seeder Ruangan & Dukungan Input Lokasi Manual
- **`database/seeders/RuanganSeeder.php`**: Menyemai 8 ruangan default secara idempoten (`R-301`, `R-302`, `R-303`, `Lab RPL`, `Lab Jaringan`, `Ruang Sidang Utama`, `Ruang Seminar 1`, `Ruang Seminar 2`).
- **`app/Http/Requests/StoreJadwalRequest.php`**: Mempertahankan aturan `lokasi_jadwal` (`required_without:id_ruangan|nullable|string|max:255`) dan `id_ruangan` (`nullable|integer|exists:ruangans,id`) serta menambahkan pesan validasi `messages()` dalam Bahasa Indonesia.
- **`app/Services/Penjadwalan.php`**:
  - Dalam `simpan()`: apabila `id_ruangan` terisi, mengambil ruangan terkait dan menyalin `kode_ruangan` ke `lokasi_jadwal`. Apabila hanya `lokasi_jadwal` yang diisi, mencocokkan `LOWER(kode_ruangan)` terlebih dahulu agar pengetikan kode ruangan eksisting (mis. `r-301`) tidak menduplikasi baris `ruangans`; jika ruangan belum ada, membuat entri ruangan baru dengan mempertahankan kapitalisasi input manual yang dirapikan (`trim`).
  - Dalam `periksa()`: pengecekan bentrok waktu membandingkan `id_ruangan` jika keduanya non-null, atau membandingkan `lokasi_jadwal` secara case-insensitive jika `id_ruangan` bernilai `null`.

### Bug 5 — Persistensi Rubrik (`Kriteria Penilaian`)
- **Migrasi `database/migrations/2026_12_13_000001_create_rubrik_kriterias_table.php`**: Membuat tabel `rubrik_kriterias` (`id`, `kriteria_penilaian`, `ringkasan`, `deskripsi`, `bobot_penilaian`, `urutan`, `timestamps`) dengan guard `Schema::hasTable`.
- **Model `app/Models/RubrikKriteria.php`**: Menambahkan `ensureDefaults()` untuk menjamin 4 kriteria bawaan tersedia saat tabel kosong.
- **Controller `app/Http/Controllers/RubrikController.php`**:
  - `index()` memuat `$rubrik = RubrikKriteria::ensureDefaults()` untuk view `admin.rubrik`.
  - `update()` memvalidasi payload `kriteria[*]` (kontrak field dari `resources/views/admin/rubrik.blade.php`: `id`, `kriteria_penilaian`, `ringkasan`, `deskripsi`, `bobot_penilaian`), menolak nama duplikat (case-insensitive) dan total bobot selain `100%`, lalu melakukan sinkronisasi insert/update/delete dalam transaksi DB.
- **Service `app/Services/PenilaianSidang.php`**: Memperbarui `rubrikBawaan()` membaca kriteria aktif dari `RubrikKriteria` ketika tersedia dan total bobotnya `100%`, dengan fallback otomatis ke `DEFAULT_RUBRIK` agar pengujian tanpa seeder tetap kompatibel.
- **Seeder `database/seeders/RubrikKriteriaSeeder.php` & `DatabaseSeeder.php`**: Menyemai 4 kriteria bawaan secara idempoten.
- **Routes `routes/web.php` & `PlottingDosenPengajuanController::rubrik()`**: Mendaftarkan `GET /admin/rubrik` (`admin.rubrik`) dan `PUT /admin/rubrik` (`admin.rubrik.update`) ke `RubrikController`.

---

## 3. Daftar File Backend yang Dimodifikasi & Ditambahkan

### File Baru
- `app/Http/Controllers/RubrikController.php`
- `app/Models/RubrikKriteria.php`
- `database/migrations/2026_12_13_000001_create_rubrik_kriterias_table.php`
- `database/seeders/RubrikKriteriaSeeder.php`
- `tests/Feature/BackendBugfixesTest.php`
- `docs/perbaikan-bug-testing.md`

### File yang Dimodifikasi (Lingkup Backend & Konfigurasi)
- `bootstrap/app.php`
- `routes/web.php`
- `app/Http/Controllers/BeritaAcaraController.php`
- `app/Http/Controllers/JadwalController.php`
- `app/Http/Controllers/PengajuanController.php`
- `app/Http/Controllers/PenilaianController.php`
- `app/Http/Controllers/PlottingDosenPengajuanController.php`
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Requests/StoreJadwalRequest.php`
- `app/Models/Pengajuan.php`
- `app/Services/PenilaianSidang.php`
- `app/Services/Penjadwalan.php`
- `config/cache.php`
- `config/session.php`
- `database/seeders/DatabaseSeeder.php`
- `database/seeders/DosenSeeder.php`
- `database/seeders/RuanganSeeder.php`
- `.env` *(pengaturan lokal driver sesi/cache; tidak disertakan kredensial di dokumen ini)*
- `.env.example`

> **Catatan Koeksistensi**: Seluruh perubahan antarmuka di `resources/views/**`, `resources/css/**`, `resources/js/**`, dan `vite.config.js` dikelola oleh worker frontend (`ctx_5c5e24b3e3cd`), sedangkan file fitur lain yang sudah ada di working tree (`MahasiswaController.php`, `KesiapanSkripsi.php`, `NeonAiGatewayService.php`, dll.) tetap dipertahankan utuh.

---

## 4. Hasil Pengujian & Verifikasi

### A. Pengujian Otomatis (`php artisan test`)
- Perintah: `php artisan test`
- Hasil: **71 passed (804 assertions), 0 failures** (durasi `6.73s`).
- Cakupan pengujian baru pada `tests/Feature/BackendBugfixesTest.php`:
  1. `test_bug1_web_plotting_conflict_redirects_friendly_while_json_stays_409_and_dosen_seeder_is_idempotent`
  2. `test_bug2_dashboard_and_jadwal_share_consistent_siap_dijadwalkan_data`
  3. `test_bug3_root_and_login_execute_zero_database_queries_and_file_defaults_configured`
  4. `test_bug4_ruangan_seeder_and_manual_lokasi_input_work_safely`
  5. `test_bug5_admin_rubrik_persists_validates_weight_and_feeds_default_rubric`

### B. Verifikasi Migrasi, Seeder & Database Aktif (Neon Postgres)
- Migrasi dijalankan lewat koneksi langsung (`php artisan migrate --database=pgsql_direct --force`) -> `2026_12_13_000001_create_rubrik_kriterias_table` berhasil (`DONE`).
- Seeder `DosenSeeder`, `RuanganSeeder`, dan `RubrikKriteriaSeeder` diverifikasi idempoten (dijalankan dua kali berturut-turut tanpa duplikasi).
- State database setelah seeding:
  - `dosens`: **9** dosen (`8` berkapasitas penguji)
  - `ruangans`: **8** ruangan (`Lab Jaringan`, `Lab RPL`, `R-301`, `R-302`, `R-303`, `Ruang Seminar 1`, `Ruang Seminar 2`, `Ruang Sidang Utama`)
  - `rubrik_kriterias`: **4** kriteria aktif (total bobot `100%`)
  - `Pengajuan::siapDijadwalkan()`: **1** pengajuan siap dijadwalkan

### C. Benchmark Performa HTTP (`/` dan `/login`)
- **Kernel Laravel** (setelah perbaikan):
  - `GET /`: `302`, `0` query DB (`26.4 ms` cold, `1.0 ms` warm)
  - `GET /login`: `200`, `0` query DB (`54.8 ms` cold, `6.8 ms` warm)
- **Live HTTP via `php artisan serve --host=127.0.0.1 --port=8000` (`curl.exe`)**:
  - `GET /` (cold): HTTP `302`, TTFB `340.2 ms`
  - `GET /login` (cold): HTTP `200`, TTFB `72.7 ms`
  - `GET /` (warm): HTTP `302`, TTFB `17.0 ms`
  - `GET /login` (warm): HTTP `200`, TTFB `20.8 ms`

---

## 5. Catatan Integrasi Frontend & Backend
- `admin/plotting.blade.php` telah mendukung tampilan flash `session('error')` dan error validasi `assignments.*` serta mengunci baris pengajuan yang berita acaranya sudah `terbit`.
- `admin/dashboard.blade.php` dan `admin/jadwal.blade.php` terhubung konsisten melalui `$counts['approved']` dan `$siapDijadwalkan` dengan tautan pre-select `?pengajuan=<id>`.
- `admin/create-jadwal.blade.php` dan `admin/edit-jadwal.blade.php` mengirimkan `id_ruangan` dan/atau `lokasi_jadwal` (input teks + datalist + quick-pick ruangan), sesuai kontrak `StoreJadwalRequest` dan `Penjadwalan::simpan()`.
- `admin/rubrik.blade.php` memeriksa `Route::has('admin.rubrik.update')` dan mengirim `PUT /admin/rubrik` dengan array `kriteria[*]` sesuai kontrak `RubrikController::update()`.
