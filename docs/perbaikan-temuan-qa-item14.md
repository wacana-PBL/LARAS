# Perbaikan Temuan QA PR #42b/#43/#44 (keputusan owner, item 14)

Branch ini ditumpuk di atas PR #44 dan PR #43 (lihat "Urutan merge"). Otorisasi tidak diubah.

## 1. Nilai berita acara yang sudah terbit

- **Penyebab:** kartu `/admin/berita-acara` dan dashboard mahasiswa selalu menghitung ulang nilai dari detail penilaian.
  Setelah aturan panel berubah (PR #44), hasil hitung ulang bisa berbeda dari nilai di dokumen resmi (contoh QA: 74.73 vs 75.15).
- **Perbaikan:** bila berita acara berstatus `terbit`, kartu admin memakai `berita_acaras.nilai_akhir` dan `keputusan`,
  dan dashboard mahasiswa memakai `berita_acaras.nilai_akhir`. Draf dan pengajuan tanpa berita acara tetap dihitung langsung.

## 2. Pesan validasi pengajuan berbahasa Inggris

- **Penyebab:** `StorePengajuanRequest` memakai pesan bawaan Laravel, yang mengikuti `APP_LOCALE` (bawaan `en`, dan
  repo tidak punya berkas bahasa `id`). Container production tidak punya `APP_LOCALE`.
- **Perbaikan:** pesan dan nama atribut ditulis langsung dalam bahasa Indonesia di `messages()`/`attributes()` request,
  jadi hasilnya tetap Indonesia apa pun locale server. Test memaksa locale `en` untuk membuktikannya.

## 3. Pengajuan yang ditolak semua dosen usulan masih "Menunggu Verifikasi"

- **Penyebab:** saat dosen usulan terakhir menolak (termasuk dosen pemilik judul tawaran, yang menjadi satu-satunya
  usulan), hanya `status_pembimbing` yang diubah menjadi `ditolak`; `status_pengajuan` tetap `pending`.
- **Perbaikan:** penolakan terakhir kini juga mengubah `status_pengajuan` menjadi `rejected` dengan alasan
  `Pengajuan::ALASAN_DITOLAK_SEMUA_DOSEN`. Judul tawaran otomatis tersedia lagi untuk mahasiswa lain.
- **Data lama** (masih `pending` + `status_pembimbing = ditolak`) tidak diubah di database. Kartu status mahasiswa
  menampilkannya sebagai "Ditolak" dengan alasan di atas, dan antrean verifikasi serta hitungan "Menunggu Verifikasi"
  di dashboard admin melewatinya (scope `tidakDitolakSemuaDosen`).

## Urutan merge

PR ini butuh kode judul tawaran (PR #43), jadi branch-nya = PR #44 + merge PR #43 (konflik `PengajuanController.php`
diselesaikan: `pending()` dihapus, method judul tawaran dipertahankan) + perbaikan ini. Urutan yang disarankan:
1. PR #43 ke `fix/bug-backend-testing`.
2. PR #44 ke `fix/bug-backend-testing` (konflik sama; penyelesaiannya bisa mengikuti merge commit di branch ini).
3. PR ini (base PR #44). Selama #43 belum masuk ke base, diff PR ini ikut menampilkan isi #43.
