# Email produksi melalui Resend Free (HTTPS)

Laravel memakai driver `resend` bawaan dan SDK `resend/resend-php` dari lockfile. Tidak perlu server SMTP/Relay lokal, OIDC, PTR VPS, atau pembukaan port email provider. Default proyek tetap `log`; dependency yang terpasang tidak otomatis mengaktifkan pengiriman.

## Sebelum aktivasi

- Gunakan akun/team Resend milik owner pada paket Free. Jangan mengaktifkan paket/add-on/overage berbayar. Batas saat dokumentasi ini dibuat: 3.000 email transaksional/bulan dan100/hari; periksa [kuota terbaru](https://resend.com/docs/knowledge-base/account-quotas-and-limits) sebelum aktivasi. Respons429 harus diperlakukan sebagai kegagalan kirim, bukan delivery.
- Tambahkan dan verifikasi domain **sistemlaras.my.id**, agar sender tetap **LARAS <no-reply@sistemlaras.my.id>**. Verifikasi subdomain saja tidak mengotorisasi alamat From pada apex.
- Admin DNS Cloudflare memasang tepat record DKIM dan Return-Path/SPF yang ditampilkan Resend. Nilai final hanya dapat diperoleh dari akun/domain aktual; tidak ada record contoh yang boleh disalin sebagai key nyata. Domain baru dapat memakai CNAME sebagai pengganti pasangan MX/TXT. CNAME harus DNS-only dan tidak boleh berkonflik dengan record lain pada nama yang sama.
- Return-Path default berada pada `send.sistemlaras.my.id`; record MX di subdomain itu bila diminta bukan pengalihan mailbox apex. Jangan mengubah A/CNAME web, nameserver zona utama, atau MX apex. Aktifkan sending saja; inbound mail bukan prasyarat.
- Tunggu status domain Verified. Buat API key `Sending access` yang dibatasi domain tersebut. Simpan nilainya langsung di environment/secret storage **LARAS Production**, bukan chat, git, output terminal, atau dokumen.

Panduan resmi: [domain](https://resend.com/docs/add-a-domain), [MX/CNAME](https://resend.com/docs/knowledge-base/how-do-i-avoid-conflicting-with-my-mx-records), [API key](https://resend.com/docs/dashboard/api-keys/introduction), [Laravel13](https://laravel.com/php/docs/13.x/mail#resend-driver).

## Deploy dan konfigurasi

1. Koordinasikan slot deploy dengan pekerjaan LARAS lain, lalu ambil snapshot **terbaru** konfigurasi mail dan pin deployment melalui mekanisme server yang tersedia. Lindungi backup dengan direktori700/file600. Jangan memakai snapshot lama yang mendahului deployment lain atau menyalin secret ke laporan.
2. Deploy commit yang menyertakan SDK sesuai [prosedur server](deploy-server.md). Instalasi memakai `composer install --no-dev` dari lockfile; jangan `composer require/update` langsung di container produksi. Tidak ada migrasi database untuk perubahan ini.
3. Sebelum aktivasi, pastikan domain Verified dan key sudah tersedia. Atur hanya environment terkait mail:

```dotenv
MAIL_MAILER=resend
MAIL_FROM_ADDRESS=no-reply@sistemlaras.my.id
MAIL_FROM_NAME=LARAS
```

`RESEND_API_KEY` harus diisi melalui secret storage. `config/services.php` sudah membaca key tersebut; `config/mail.php` sudah mendefinisikan transport `resend`. SMTP host/port/password tidak dipakai driver ini. Jangan mengubah `DB_URL`, konfigurasi database, atau environment aplikasi lain.

4. Terapkan environment melalui mekanisme deploy/restart Coolify yang benar. Verifikasi `config('mail.default')`, kelas transport `Illuminate\Mail\Transport\ResendTransport`, sender, dan boolean keberadaan key dari runtime sesudah bootstrap. Jangan mencetak key atau seluruh konfigurasi/environment. Jika menggunakan config cache, regenerasikan melalui prosedur deployment yang berlaku; restart worker antrean bila memang ada worker aktif agar memakai config terbaru.
5. Verifikasi jalur HTTPS443 dengan certificate/hostname verification aktif. HTTP401 tanpa key hanya membuktikan API terjangkau, bukan autentikasi sukses. Domain/key/scope harus valid sebelum email uji.

Jika akun/API key/DNS belum tersedia, selesaikan deployment kode hanya bila dikoordinasikan dan diperlukan, tetapi pertahankan `MAIL_MAILER=log`; jangan menyetel `resend` dengan credential kosong.

## Validasi dan satu email uji

Pemeriksaan lokal tanpa credential:

```sh
composer validate --strict
php artisan test --compact --filter=ResendMailerConfigurationTest
```

Test konfigurasi membuktikan driver proyek dapat membentuk transport menggunakan SDK terpasang tanpa mengirim pesan. Ini bukan uji credential/domain/delivery. Jalankan suite regresi sesuai perubahan sebelum merge.

Setelah konfigurasi produksi valid, satu email uji bertanda jelas boleh dikirim hanya ke **idklol0209@gmail.com** sesuai persetujuan owner. Jangan memicu reset password, memakai akun/seeder sebagai tujuan tambahan, atau menjalankan ulang pengiriman bila status sebelumnya belum diketahui. Catat ID pesan dan status tersanitasi; jangan menyimpan API key, token reset, atau body data pengguna.

Bedakan: API2xx/ID pesan = penyedia menerima permintaan; event delivered = server penerima menerima pesan; inbox/spam = perlu konfirmasi penerima. HTTPS/TLS dari aplikasi ke API tidak membuktikan TLS hop vendor-ke-penerima atau inbox delivery. Domain/key tidak valid, quota429, dan kegagalan jaringan harus dilaporkan sebagai gagal, bukan disamarkan dengan fallback log yang diklaim berhasil mengirim.

## Rollback

Kembalikan hanya mail keys ke snapshot sebelum aktivasi (default sebelumnya `log`), terapkan ulang runtime config dan worker bila perlu, lalu verifikasi transport efektif. Kode SDK boleh tetap terpasang saat mailer log; bila harus mundur kode, kembalikan pin deployment sebelumnya dengan tetap menjaga perubahan pekerjaan lain. Tidak perlu migrasi/restore database.

Revoke hanya API key baru bila diperlukan. Kembalikan hanya record DNS yang baru dibuat menggunakan snapshot awal; jangan memulihkan seluruh zona/env/DB atau menghapus konfigurasi aplikasi lain. Backup berisi secret tetap di server yang dilindungi.