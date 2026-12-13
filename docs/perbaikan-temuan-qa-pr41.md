# Perbaikan Temuan QA PR #41

Tindak lanjut laporan QA PR #41/#42 (temuan yang bukan berasal dari PR tersebut). Otorisasi tidak dilonggarkan:
route penilaian tetap memakai `PenilaianSidang::bolehMenilai()`, dan route admin tetap di grup middleware admin.

## 1. `/admin/pengajuan/antrean` error 500

- **Penyebab:** `PengajuanController::pending()` merender view `admin.pengajuan` yang tidak ada dan memilih kolom
  `lokasi_ruangan`, `waktu_mulai`, `tanggal` yang tidak ada di tabel `pengajuans`. Route ini hanya dipakai sebagai
  cadangan navbar bila route `admin.verifikasi` tidak ada, padahal route itu selalu ada.
- **Perbaikan:** method `pending()` dihapus. Alamat lama tetap ada sebagai pengalihan (302) ke `/admin/verifikasi`,
  masih di dalam grup admin (dosen/mahasiswa tetap 403). Navbar langsung memakai `route('admin.verifikasi')`.

## 2. Berita acara sempro mensyaratkan penguji 3

- **Penyebab:** `PenilaianSidang::panel()` selalu memasukkan penguji 1-3, padahal plotting dan jadwal sempro boleh
  dengan 2 penguji. Rekap tidak pernah lengkap sehingga tombol "Buat draf PDF" tidak muncul. Dashboard mahasiswa
  menghitung penilai dengan daftarnya sendiri (melewati peran kosong), jadi menulis "Lengkap 3/3" untuk kasus yang sama.
- **Perbaikan:** untuk seminar proposal, penguji 3 hanya masuk panel bila diplot. Sidang skripsi tetap penguji 1-3
  (+ pembimbing bila hadir). Ringkasan nilai di dashboard mahasiswa kini memakai `panel()` yang sama dengan berita acara:
  peran yang belum terisi dihitung "belum menilai", nilai dosen di luar panel tidak dihitung.

## 3. Pembimbing tidak menilai sempro (keputusan owner)

- **Aturan baru:** pada seminar proposal hanya penguji yang menilai, pembimbing hadir atau tidak. Sidang skripsi tidak berubah.
- **Perubahan:** `panel()` tidak memasukkan pembimbing untuk sempro, dan `bolehMenilai()` memakai `panel()` untuk kedua
  jenis. Akibatnya tombol "Input Nilai", form, dan kirim nilai sempro (404) untuk pembimbing ikut tertutup. Daftar
  `/dosen/detail-penilaian` dan "Tindakan Diperlukan" di dashboard dosen hanya memasukkan pembimbing untuk sidang skripsi.
  Hitungan nilai saat penguji mengirim nilai sempro, rekap/berita acara, dan dashboard mahasiswa hanya menghitung nilai panel.
- **Dampak pada data lama:**
  - Nilai pembimbing sempro yang sudah tersimpan **tidak dihapus**, hanya tidak dihitung lagi. Bila sebelumnya ikut
    dihitung, nilai akhir sempro di dashboard mahasiswa dan rekap admin bisa berubah menjadi rata-rata penguji saja.
  - Kolom `penilaians.nilai_akhir` sempro lama tidak dihitung ulang sampai ada penguji mengirim nilai. Kolom ini
    tidak ditampilkan (rekap dan dashboard menghitung langsung).
  - Berita acara **terbit** tidak berubah (tetap dikunci). Berita acara **draf** menyimpan nilai lama sampai admin
    membuat ulang draf atau menerbitkannya; saat itu nilai dihitung ulang dengan aturan baru.
  - Sempro tetap bisa diselesaikan: cukup penguji yang diplot (2 atau 3) mengirim nilai.
  - Syarat jadwal sempro (pembimbing harus ditandai hadir) tidak diubah; itu soal kehadiran, bukan penilaian.

## 4. Urutan "Jadwal Terdekat" di halaman Jadwal mahasiswa

- **Penyebab:** jadwal diurutkan naik tanpa memisahkan yang sudah lewat, jadi jadwal lama tampil paling atas,
  berbeda dengan dashboard yang menampilkan jadwal berikutnya.
- **Perbaikan:** jadwal mulai hari ini (WIB) tampil lebih dulu urut naik, lalu jadwal yang sudah lewat di bawah
  (terbaru dulu). Kalender juga fokus ke jadwal berikutnya.

## Test

`tests/Feature/TemuanQaPr41Test.php` menguji keempat poin. Test lama yang memakai pembimbing sebagai penilai sempro
(`ReviewFixesTest`, `AlurEndToEndTest` cek 5/5b) disesuaikan: penilai sempro kini penguji, dan pembimbing mendapat 404.
