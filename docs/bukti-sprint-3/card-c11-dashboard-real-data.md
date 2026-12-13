# C11 — Dashboard real data untuk mahasiswa, admin & dosen

| | |
| --- | --- |
| **Status** | Done |
| **Branch** | `sprint-3-nadra/profil-role-dan-dashboard` |
| **Commit** | `766f36d` — feat: profil per role dan dashboard real data |
| **Commit URL** | https://github.com/wacana-PBL/LARAS/commit/766f36d |

## Yang berubah

Tiga dashboard role sekarang dihitung dari data database, bukan angka statis: dashboard mahasiswa menampilkan judul pengajuan aktif, nilai sempro, status ACC, logbook, jadwal sidang, pembimbing dan penguji; dashboard dosen menghitung bimbingan aktif, logbook menunggu review, pengajuan siap sidang, aktivitas konsultasi, dan penilaian tertunda; dashboard admin menghitung antrean verifikasi, pengajuan siap dijadwalkan, sidang hari ini, aktivitas pengajuan terbaru, dan agenda terdekat.

## Bukti kode

| Item | Detail |
| --- | --- |
| Branch | `sprint-3-nadra/profil-role-dan-dashboard` |
| Commit | `766f36d` |
| Link commit | https://github.com/wacana-PBL/LARAS/commit/766f36d |
| Mahasiswa | `app/Http/Controllers/MahasiswaController.php` — `index()` menghitung `nilaiSempro`, `statusAcc`, `totalLogbook`, `logbookApproved`, `jadwalSidang`, `pembimbing`, `penguji` |
| Dosen | `app/Http/Controllers/DosenController.php` — `dashboard()` menghitung `metrics`, `activities`, `pendingGrades` |
| Admin | `app/Http/Controllers/ProfileController.php` — `index()` menghitung `counts`, `activities`, `upcomingAgenda()` |
| View | `resources/views/mahasiswa/dashboard.blade.php`, `resources/views/dosen/dashboard.blade.php`, `resources/views/admin/dashboard.blade.php` |
| Routing | `routes/web.php` — `/dashboard` me-redirect sesuai `user->role` ke `/mahasiswa/dashboard`, `/dosen/dashboard`, `/admin/dashboard` |

## Bukti otomatis

```sh
php artisan test --filter='RoleProfileAndDashboardTest|ProfileTest'
```

Hasil: **10 passed (52 assertions)**, exit code 0 — output lengkap di `docs/bukti-sprint-3/test-output-c11-c12.txt`.

| Test | Yang dibuktikan |
| --- | --- |
| `RoleProfileAndDashboardTest::test_mahasiswa_dashboard_uses_the_active_pengajuan` | Dashboard menampilkan judul pengajuan, `ACC FULL`, nilai sempro `90` (rata-rata skor 85 & 95 dari DB), logbook `1 / 1`, nama pembimbing, dan tanggal sidang `15 Des 2026` |
| `RoleProfileAndDashboardTest::test_dosen_dashboard_counts_mentees_and_pending_logbooks` | Label metrik dosen muncul, dan daftar penilaian kosong dirender sebagai "Tidak ada nilai yang perlu diinput." |
| `RoleProfileAndDashboardTest::test_admin_dashboard_lists_recent_pengajuan` | Dashboard admin menampilkan aktivitas "Nadra Zaki Saputra mengirim pengajuan Seminar Proposal." dari tabel `pengajuans` |

Ketiga test memakai `RefreshDatabase` + factory, jadi angka yang di-assert hanya bisa muncul kalau dashboard benar-benar membaca database.

## Bukti fungsional

| Role | File screenshot | Yang dibuktikan |
| --- | --- | --- |
| Mahasiswa | `docs/bukti-sprint-3/c11-1-dashboard-mahasiswa.png` | `/mahasiswa/dashboard` sebagai `ike50@example.net`: judul "Laboriosam odio porro." + "Seminar Proposal - Semester 7 Tahun Ajaran 2027" dari pengajuan aktif, **Status ACC: ACC FULL**, **Nilai Sempro: —**, **Logbook: 0 / 0**, **Jadwal Sidang: Belum dijadwalkan**, Pembimbing "Bambang Warsuta, S.Kom., M.T.I." dan tiga penguji (Dewi Anggraini, Mera Kartika Delimayanti, Dr. Anita Hidayati) lengkap dengan NIDN dari tabel plotting |
| Dosen | `docs/bukti-sprint-3/c11-2-dashboard-dosen.png` | `/dosen/dashboard` sebagai `0015087301@laras.test`: tiga kartu metrik **Total Anak Didik (Aktif) 0**, **Perlu ACC Bimbingan 0**, **Disetujui Lanjut Sidang 0**, panel "Pantauan Mahasiswa Bimbingan" menampilkan "Belum ada aktivitas bimbingan.", panel "Penilaian" menampilkan "Tidak ada nilai yang perlu diinput." |
| Admin | `docs/bukti-sprint-3/c11-3-dashboard-admin.png` | `/admin/dashboard` sebagai admin: **Menunggu Verifikasi 25**, **Siap Dijadwalkan 12**, **Sidang Hari Ini 0**, daftar "Aktivitas Sistem Terbaru" berisi 5 pengajuan terbaru dengan nama mahasiswa dan waktu relatif ("6 minutes ago"), panel "Agenda Terdekat" menampilkan "Belum ada sidang yang dijadwalkan." |

Rincian angka dosen: dosen `0015087301` memiliki 8 baris plotting, tetapi **seluruh 40 baris plotting pada seeder berstatus `pending`** (tidak ada yang `diterima`), dan tidak ada baris `konsultasis` milik dosen ini — sehingga query menghasilkan 0. Angka 0 tetap berasal dari database, bukan nilai hardcoded, dan sekaligus memperlihatkan tampilan kosong.

## Checklist Definition of Done

- [x] Setiap angka dashboard berasal dari data database, bukan nilai statis/hardcoded — semua nilai dihitung lewat query Eloquent (`count()`, `avg()`, `whereHas`) di tiga controller, dan test memverifikasi angka yang hanya mungkin muncul dari data
- [x] Ada tampilan kosong saat data belum ada — "Belum ada aktivitas bimbingan." & "Tidak ada nilai yang perlu diinput." (dosen), "Belum ada sidang yang dijadwalkan." (admin), "—" / "0 / 0" / "Belum dijadwalkan" / "Belum ditetapkan" (mahasiswa), serta "Belum ada pengajuan judul tugas akhir." saat mahasiswa belum punya pengajuan
- [x] Dashboard mahasiswa memakai pengajuan aktif terbaru (judul, status ACC, nilai sempro, logbook, tanggal sidang, pembimbing/penguji) — `c11-1`
- [x] Dashboard dosen menghitung bimbingan, logbook menunggu review, siap sidang, konsultasi, dan penilaian tertunda — `c11-2`
- [x] Dashboard admin menampilkan pengajuan terbaru dan agenda terdekat — `c11-3`
- [x] Tiap role hanya bisa membuka dashboard-nya sendiri — route memakai middleware `Role:mahasiswa|dosen|admin`
- [x] `/dashboard` mengarahkan user ke dashboard sesuai role

## Catatan

- Data seeder terfragmentasi: pengajuan 1–10 punya plotting, 11–20 punya konsultasi, 21–30 punya jadwal, 31–40 punya seminar proposal, 61–70 punya detail penilaian. Karena itu tidak ada satu akun mahasiswa hasil seed yang bisa menampilkan keenam metrik sekaligus — akun `ike50@example.net` dipilih karena punya pembimbing + 3 penguji, sedangkan nilai sempro dan jadwal sidang tampil sebagai tampilan kosong.
- Nilai sempro pada `c11-1` tampil "—" karena pengajuan akun tersebut tidak punya baris `detail_penilaian`; jalur angka nilai (rata-rata skor) dibuktikan oleh test `test_mahasiswa_dashboard_uses_the_active_pengajuan` (nilai 90).
- Kolom profil baru memerlukan migration `2026_11_30_000001_add_contact_fields_to_profiles`, jadi dashboard/profil baru bisa dibuka setelah `php artisan migrate`.
- Akun admin `admin.bukti@laras.test` (password `password`) dibuat sementara lewat tinker hanya untuk keperluan screenshot — tidak ada di seeder dan tidak ikut di-commit.
