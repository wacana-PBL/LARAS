<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara {{ $jenis }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f4f4;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background:#EE7816;padding:20px 24px;color:#ffffff;">
                            <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;">LARAS &middot; Politeknik Negeri Jakarta</p>
                            <h1 style="margin:6px 0 0;font-size:20px;line-height:1.35;">Berita Acara {{ $jenis }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Halo <strong>{{ $nama }}</strong>,</p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
                                Berita acara {{ strtolower($jenis) }} Anda telah diterbitkan. Salinan PDF resmi kami lampirkan pada email ini.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:14px;line-height:1.6;background:#fafafa;border:1px solid #e5e7eb;border-radius:8px;">
                                <tr>
                                    <td style="padding:14px 16px;width:150px;color:#6b7280;">Nomor</td>
                                    <td style="padding:14px 16px;font-family:monospace;">{{ $nomor }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:0 16px 14px;color:#6b7280;">Nama / NIM</td>
                                    <td style="padding:0 16px 14px;">{{ $nama }} / {{ $nim }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:0 16px 14px;color:#6b7280;">Judul</td>
                                    <td style="padding:0 16px 14px;">{{ $judul }}</td>
                                </tr>
                                @if ($tanggal)
                                    <tr>
                                        <td style="padding:0 16px 14px;color:#6b7280;">Tanggal</td>
                                        <td style="padding:0 16px 14px;">{{ $tanggal }}</td>
                                    </tr>
                                @endif
                                @if ($nilai !== null)
                                    <tr>
                                        <td style="padding:0 16px 14px;color:#6b7280;">Nilai akhir</td>
                                        <td style="padding:0 16px 14px;">{{ number_format((float) $nilai, 2, ',', '.') }}</td>
                                    </tr>
                                @endif
                                @if ($keputusan)
                                    <tr>
                                        <td style="padding:0 16px 14px;color:#6b7280;">Keputusan</td>
                                        <td style="padding:0 16px 14px;">{{ ucfirst($keputusan) }}</td>
                                    </tr>
                                @endif
                            </table>

                            <p style="margin:20px 0 0;font-size:14px;line-height:1.6;">
                                Anda dapat membuka dashboard LARAS melalui
                                <a href="{{ $tautan }}" style="color:#EE7816;">{{ $tautan }}</a>.
                            </p>
                            <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:#6b7280;">
                                Email ini dikirim otomatis oleh LARAS. Jika alamat email Anda berubah, perbarui melalui halaman Profil.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
