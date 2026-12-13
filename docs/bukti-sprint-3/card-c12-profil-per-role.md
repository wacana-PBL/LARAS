# C12 — Profil per role: baca & update data akun

| | |
| --- | --- |
| **Status** | Done |
| **Branch** | `sprint-3-nadra/profil-role-dan-dashboard` |
| **Commit** | `766f36d` — feat: profil per role dan dashboard real data |
| **Commit URL** | https://github.com/wacana-PBL/LARAS/commit/766f36d |

## Yang berubah

Halaman profil sekarang menampilkan dan menyimpan data akun sesuai role: mahasiswa melihat & mengubah nama, NIM, program studi, no HP, kontak darurat, dan alamat; dosen melihat & mengubah nama, NIDN, kuota bimbingan, no HP, alamat, dan keahlian; admin tetap memakai form akun (email). Satu aksi simpan menulis ke tabel `users` (email) dan ke record role (`mahasiswas`/`dosens`) di dalam satu transaksi database.

## Bukti kode

| Item | Detail |
| --- | --- |
| Branch | `sprint-3-nadra/profil-role-dan-dashboard` |
| Commit | `766f36d` |
| Link commit | https://github.com/wacana-PBL/LARAS/commit/766f36d |
| Controller | `app/Http/Controllers/ProfileController.php` — `edit()` memilih view per role, `update()` menulis ke `users` + record role |
| Validasi | `app/Http/Requests/ProfileUpdateRequest.php` — aturan field kondisional per role |
| View | `resources/views/mahasiswa/profile.blade.php`, `resources/views/dosen/profil.blade.php`, `resources/views/profile/edit.blade.php` (fallback admin) |
| Migration | `database/migrations/2026_11_30_000001_add_contact_fields_to_profiles.php` |

## Bukti otomatis

```sh
php artisan test --filter='RoleProfileAndDashboardTest|ProfileTest'
```

Hasil: **10 passed (52 assertions)**, exit code 0 — output lengkap di `docs/bukti-sprint-3/test-output-c11-c12.txt`.

| Test | Yang dibuktikan |
| --- | --- |
| `RoleProfileAndDashboardTest::test_mahasiswa_profile_reads_and_updates_the_student_record` | `/profile` menampilkan nama, NIM, prodi; update email + nama + no HP + kontak darurat + alamat tersimpan |
| `RoleProfileAndDashboardTest::test_dosen_profile_reads_and_updates_the_lecturer_record` | `/dosen/profil` menampilkan nama & NIDN; update kuota bimbingan + no HP + alamat + keahlian tersimpan |
| `ProfileTest::test_profile_page_is_displayed` | Halaman profil (fallback, dipakai admin) tetap dapat dibuka |
| `ProfileTest::test_profile_information_can_be_updated` | Email akun dapat diubah dan `email_verified_at` di-reset |
| `ProfileTest::test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged` | Status verifikasi tidak ikut berubah bila email sama |
| `ProfileTest::test_user_can_delete_their_account` | Hapus akun tetap berfungsi |
| `ProfileTest::test_correct_password_must_be_provided_to_delete_account` | Hapus akun menolak password salah |

## Bukti fungsional

| Role | File screenshot | Yang dibuktikan |
| --- | --- | --- |
| Mahasiswa | `docs/bukti-sprint-3/c12-1-profil-mahasiswa.png` | `/profile` sebagai mahasiswa menampilkan nama, NIM, program studi, email, no HP ("Belum diisi"), kontak darurat, alamat, serta dosen pembimbing & 3 penguji dari tabel plotting |
| Mahasiswa (update) | `docs/bukti-sprint-3/c12-2-profil-mahasiswa-update.png` | Setelah no HP `081234567890`, kontak darurat `081298765432 (Ibu)`, dan alamat `Jl. Margonda Raya No. 45, Depok` disimpan, muncul banner **"Data profil berhasil diperbarui."** dan nilai baru tampil di form; dicek ulang lewat tinker, ketiga nilai benar-benar tersimpan di tabel `mahasiswas` |
| Dosen | `docs/bukti-sprint-3/c12-3-profil-dosen.png` | `/dosen/profil` sebagai dosen `0015087301@laras.test` menampilkan nama, NIDN `0015087301`, kuota bimbingan `4`, rasio `0 / 4 mahasiswa bimbingan`, email, field no HP/alamat/keahlian yang siap diisi, dan status ketersediaan "Tersedia" |
| Admin | `docs/bukti-sprint-3/c12-4-profil-admin.png` | `/profile` sebagai admin memakai form akun generik: email `admin.bukti@laras.test` dapat diubah, tersedia juga blok Update Password dan Delete Account |

## Checklist Definition of Done

- [x] Mahasiswa dapat membaca data profilnya (nama, NIM, program studi, email, kontak) — `c12-1`
- [x] Mahasiswa dapat mengubah data miliknya dan data tersimpan — `c12-2` + test `test_mahasiswa_profile_reads_and_updates_the_student_record`
- [x] Dosen dapat membaca data profilnya (nama, NIDN, kuota, jumlah bimbingan aktif) — `c12-3`
- [x] Dosen dapat mengubah data profilnya (nama, NIDN, kuota, no HP, alamat, keahlian) — dibuktikan test otomatis `test_dosen_profile_reads_and_updates_the_lecturer_record` (tidak diklik manual saat pengambilan bukti)
- [x] Admin dapat mengubah email akun — `c12-4`
- [ ] Admin dapat mengubah nama — tabel `users` tidak punya kolom nama, jadi halaman admin memakai view Breeze default yang hanya punya field email
- [x] Ganti password tetap berfungsi — `ProfileTest` (blok Update Password tersedia di semua halaman profil)
- [x] Hapus akun tetap berfungsi — `test_user_can_delete_their_account`, `test_correct_password_must_be_provided_to_delete_account`
- [x] Data tersimpan ke database — diverifikasi ulang setelah simpan: `no_hp=081234567890`, `kontak_darurat=081298765432 (Ibu)`, `alamat=Jl. Margonda Raya No. 45, Depok` pada record mahasiswa NIM 58488

## Catatan

- Kolom profil baru (`no_hp`, `kontak_darurat`, `alamat` di `mahasiswas`; `no_hp`, `alamat`, `keahlian` di `dosens`) memerlukan migration `2026_11_30_000001_add_contact_fields_to_profiles`, jadi database harus di-`php artisan migrate` dulu sebelum halaman profil bisa dibuka.
- Akun admin `admin.bukti@laras.test` (password `password`) dibuat sementara lewat tinker hanya untuk keperluan screenshot C12/C11 — tidak ada di seeder dan tidak ikut di-commit.
- Data mahasiswa yang dipakai sebagai bukti adalah hasil `db:seed` (`ike50@example.net`), sehingga program studi tampil sebagai kata acak dari factory (`est`), bukan data akademik nyata.
