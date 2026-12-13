# Judul Tawaran Dosen

Dosen dapat menawarkan judul skripsi. Mahasiswa dapat memilih salah satu judul itu saat mengajukan dosen
pembimbing, atau tetap mengisi judul sendiri seperti sebelumnya.

## Alur

1. **Dosen** membuka menu **Judul Tawaran** (`/dosen/judul-tawaran`) untuk menambah, mengubah, menonaktifkan,
   dan mengaktifkan kembali judul miliknya (judul dan deskripsi singkat). Judul tidak bisa dihapus, hanya
   dinonaktifkan, supaya pengajuan yang sudah merujuknya tetap utuh. Dosen hanya melihat dan mengubah judul miliknya
   sendiri; judul milik dosen lain menghasilkan 403.
2. **Mahasiswa** membuka form pengajuan pembimbing. Kolom **Sumber Judul** berisi "Topik mandiri" dan daftar
   judul tawaran yang tersedia. Bila memilih judul tawaran, kolom judul terisi otomatis dan usulan dosen diganti
   dengan dosen pemilik judul.
3. Pengajuan masuk ke alur persetujuan yang sudah ada: dosen pemilik judul menerima atau menolak penugasan
   pembimbing, dan admin tetap bisa memverifikasi. Tidak ada persetujuan otomatis.
4. Begitu satu pengajuan dengan judul itu **disetujui**, judul tidak ditawarkan lagi ke mahasiswa lain dan
   ditandai "Sudah diambil" di halaman dosen.

## Aturan di server

- `id_judul_tawaran` hanya diterima untuk `jenis_pengajuan = pembimbing` (selain itu ditolak validasi).
- Judul harus ada, aktif, dan belum disetujui untuk mahasiswa lain (`JudulTawaran::tersedia()`). Bila tidak,
  pengajuan ditolak dengan pesan pada kolom `id_judul_tawaran`.
- Bila judul tawaran dipilih, `judul_penelitian`, `usulan_dosen_pembimbing`, dan `id_pembimbing` **selalu diambil
  dari data judul di server**. Isian form untuk kolom-kolom itu diabaikan, sehingga dosen tidak bisa dipalsukan.
- Proteksi lama tetap berlaku: `id_mahasiswa` dan `status_pengajuan` dipaksa dari akun yang masuk, dan
  mahasiswa yang masih punya pengajuan pembimbing pending/disetujui tidak bisa mengajukan lagi.
- Bila dua mahasiswa mengajukan judul yang sama, keduanya boleh menunggu. Yang disetujui pertama mendapatkan
  judul; persetujuan berikutnya (oleh dosen di menu Pengajuan maupun oleh admin di Verifikasi) ditolak dengan
  pesan "Judul tawaran ini sudah disetujui untuk mahasiswa lain." Pemeriksaan ini mengunci baris judul di
  dalam transaksi.
- Bila dosen pemilik menolak, tidak ada eskalasi ke dosen lain (usulan hanya berisi dosen pemilik), sehingga
  status pembimbing menjadi `ditolak` dan mahasiswa bisa mengajukan ulang.

## Asumsi

- Menonaktifkan judul tidak membatalkan pengajuan yang sudah dikirim; pengajuan itu tetap bisa diputuskan.
- Mengubah judul tawaran tidak mengubah `judul_penelitian` pengajuan yang sudah dikirim (judul disalin saat
  pengajuan dibuat).
- Satu judul hanya untuk satu mahasiswa.

## Migrasi baru (hanya menambah)

- `2026_12_15_000001_create_judul_tawarans_table`: tabel `judul_tawarans` (`id_dosen` FK ke `dosens` cascade,
  `judul`, `deskripsi` nullable, `is_active` default true).
- `2026_12_15_000002_add_id_judul_tawaran_to_pengajuans_table`: kolom `pengajuans.id_judul_tawaran` nullable,
  FK ke `judul_tawarans`, `nullOnDelete`.

## Test

`tests/Feature/JudulTawaranDosenTest.php`: CRUD dan kepemilikan judul, pemilihan judul oleh mahasiswa termasuk
upaya memalsukan dosen/mahasiswa/status, judul nonaktif atau tidak ada, judul mandiri, serta judul yang sudah
disetujui tidak ditawarkan dan tidak bisa disetujui dua kali.
