<?php

namespace App\Services;

use Illuminate\Support\Str;

class BeritaAcaraPdf
{
    private const LEBAR = 595.0;

    private const TINGGI = 842.0;

    private const KIRI = 56.0;

    private const KANAN = 539.0;

    /** @var array<string, int> */
    private const LEBAR_HURUF = [
        ' ' => 250, '!' => 333, '"' => 408, '#' => 500, '$' => 500, '%' => 833, '&' => 778, "'" => 180,
        '(' => 333, ')' => 333, '*' => 500, '+' => 564, ',' => 250, '-' => 333, '.' => 250, '/' => 278,
        '0' => 500, '1' => 500, '2' => 500, '3' => 500, '4' => 500, '5' => 500, '6' => 500, '7' => 500,
        '8' => 500, '9' => 500, ':' => 278, ';' => 278, '<' => 564, '=' => 564, '>' => 564, '?' => 444,
        '@' => 921, 'A' => 722, 'B' => 667, 'C' => 667, 'D' => 722, 'E' => 611, 'F' => 556, 'G' => 722,
        'H' => 722, 'I' => 333, 'J' => 389, 'K' => 722, 'L' => 611, 'M' => 889, 'N' => 722, 'O' => 722,
        'P' => 556, 'Q' => 722, 'R' => 667, 'S' => 556, 'T' => 611, 'U' => 722, 'V' => 722, 'W' => 944,
        'X' => 722, 'Y' => 722, 'Z' => 611, '[' => 333, '\\' => 278, ']' => 333, '^' => 469, '_' => 500,
        '`' => 333, 'a' => 444, 'b' => 500, 'c' => 444, 'd' => 500, 'e' => 444, 'f' => 333, 'g' => 500,
        'h' => 500, 'i' => 278, 'j' => 278, 'k' => 500, 'l' => 278, 'm' => 778, 'n' => 500, 'o' => 500,
        'p' => 500, 'q' => 500, 'r' => 333, 's' => 389, 't' => 278, 'u' => 500, 'v' => 500, 'w' => 722,
        'x' => 500, 'y' => 500, 'z' => 444, '{' => 480, '|' => 200, '}' => 480, '~' => 541,
    ];

    private string $isi = '';

    /**
     * @param  array<string, mixed>  $data
     */
    public function render(array $data): string
    {
        $this->isi = '';

        if (($data['status'] ?? 'draft') !== 'terbit') {
            $this->airmark();
        }

        $this->kop((string) $data['kode']);
        $this->judul((string) $data['judul']);

        $y = 224.0;
        $paragraf = sprintf(
            'Pada hari ini %s, tanggal %s, bulan %s, tahun %s, telah diadakan %s untuk saudara :',
            $data['hari'],
            $data['tanggal'],
            $data['bulan'],
            $data['tahun'],
            $data['kegiatan'],
        );
        $y = $this->paragraf(self::KIRI, $y, $paragraf, self::KANAN - self::KIRI, 16.0) + 20;

        $y = $this->isian($y, 'Nama mahasiswa', (string) $data['mahasiswa']);
        $y = $this->isian($y, 'Nomor Induk Mahasiswa', (string) $data['nim']);
        $y = $this->isian($y, 'Program Studi', (string) $data['program_studi']);
        $y = $this->isian($y, 'Judul skripsi', (string) $data['judul_skripsi']) + 14;

        $this->teks(self::KIRI, $y, (string) $data['pelaksana'], 'F1', 11);
        $y += 24;

        foreach (array_values($data['dewan']) as $index => $anggota) {
            $this->teks(self::KIRI, $y, ($index + 1).'.', 'F1', 11);
            $this->teks(74, $y, (string) $anggota['label'], 'F1', 11);
            $this->teks(262, $y, ':', 'F1', 11);
            $this->teks(272, $y, (string) ($anggota['nama'] ?: '................................................'), 'F1', 11);
            $y += 22;
        }

        $y += 8;
        $this->teks(349, $y, (string) $data['kota_tanggal'], 'F1', 11);
        $y += 36;

        $this->teksDiTengah(96, 150, $y, 'Mahasiswa Ybs,', 'F1', 11);
        $this->teksDiTengah(365, 150, $y, 'Ketua Sidang,', 'F1', 11);

        $this->teksDiTengah(96, 150, $y + 74, (string) $data['mahasiswa'], 'F2', 11);
        $this->teksDiTengah(365, 150, $y + 74, (string) $data['ketua'], 'F2', 11);

        $this->teksDiTengah(96, 150, $y + 90, 'NIM. '.$data['nim'], 'F1', 10.5);
        $this->teksDiTengah(365, 150, $y + 90, trim('NIP. '.($data['nip_ketua'] ?? '')), 'F1', 10.5);

        return $this->dokumen();
    }

    private function kop(string $kode): void
    {
        $this->teks(self::KIRI, 60, 'KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI', 'F2', 10.5);
        $this->teks(self::KIRI, 78, 'POLITEKNIK NEGERI JAKARTA', 'F2', 14);
        $this->teks(self::KIRI, 94, 'JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER', 'F2', 11);

        $this->kotak(468, 46, 71, 46);
        $this->teksDiTengah(468, 71, 74, $kode, 'F2', 15);

        $this->garis(self::KIRI, 102, self::KANAN, 102, 1.1);

        $this->teksTengah(116, 'Jl. Prof. DR. G. A. Siwabessy, Kampus UI, Depok 16425', 'F1', 8.5);
        $this->teksTengah(127, 'Telp. (021) 91274097, Fax. (021) 7863531', 'F1', 8.5);
        $this->teksTengah(138, 'Laman : http://www.pnj.ac.id, e-mail : tik@pnj.ac.id', 'F1', 8.5);

        $this->garis(self::KIRI, 148, self::KANAN, 148, 0.8);
        $this->garis(self::KIRI, 151, self::KANAN, 151, 0.8);
    }

    private function judul(string $judul): void
    {
        $lebar = $this->lebar($judul, 14, true);
        $this->teksTengah(184, $judul, 'F2', 14);
        $this->garis((self::LEBAR - $lebar) / 2, 188, (self::LEBAR + $lebar) / 2, 188, 0.9);
    }

    private function isian(float $y, string $label, string $nilai): float
    {
        $this->teks(self::KIRI, $y, $label, 'F1', 11);
        $this->teks(212, $y, ':', 'F1', 11);

        return $this->paragraf(224, $y, $nilai, self::KANAN - 224, 15.0) + 10;
    }

    private function paragraf(float $x, float $y, string $teks, float $lebar, float $tinggiBaris): float
    {
        foreach ($this->bungkus($teks, $lebar, 11) as $baris) {
            $this->teks($x, $y, $baris, 'F1', 11);
            $y += $tinggiBaris;
        }

        return $y;
    }

    /**
     * @return list<string>
     */
    private function bungkus(string $teks, float $lebar, float $ukuran): array
    {
        $baris = [];
        $kini = '';

        foreach (preg_split('/\s+/', trim($teks)) ?: [] as $kata) {
            $coba = $kini === '' ? $kata : $kini.' '.$kata;
            if ($kini === '' || $this->lebar($coba, $ukuran) <= $lebar) {
                $kini = $coba;

                continue;
            }
            $baris[] = $kini;
            $kini = $kata;
        }

        if ($kini !== '') {
            $baris[] = $kini;
        }

        return $baris ?: [''];
    }

    private function lebar(string $teks, float $ukuran, bool $tebal = false): float
    {
        $total = 0;
        foreach (str_split($teks) as $huruf) {
            $total += self::LEBAR_HURUF[$huruf] ?? 500;
        }

        return $total / 1000 * $ukuran * ($tebal ? 1.06 : 1.0);
    }

    private function airmark(): void
    {
        $this->isi .= "q 0.92 g BT /F2 76 Tf 0.7071 0.7071 -0.7071 0.7071 190 250 Tm (DRAF) Tj ET Q\n";
    }

    private function kotak(float $x, float $y, float $lebar, float $tinggi): void
    {
        $this->isi .= sprintf("0.9 w %.2F %.2F %.2F %.2F re S\n", $x, self::TINGGI - $y - $tinggi, $lebar, $tinggi);
    }

    private function garis(float $x1, float $y1, float $x2, float $y2, float $tebal = 0.8): void
    {
        $this->isi .= sprintf(
            "%.2F w %.2F %.2F m %.2F %.2F l S\n",
            $tebal,
            $x1,
            self::TINGGI - $y1,
            $x2,
            self::TINGGI - $y2,
        );
    }

    private function teks(float $x, float $y, string $teks, string $font = 'F1', float $ukuran = 11): void
    {
        $this->isi .= sprintf(
            "BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $ukuran,
            $x,
            self::TINGGI - $y,
            $this->escape($teks),
        );
    }

    private function teksTengah(float $y, string $teks, string $font = 'F1', float $ukuran = 11): void
    {
        $this->teks((self::LEBAR - $this->lebar($teks, $ukuran, $font === 'F2')) / 2, $y, $teks, $font, $ukuran);
    }

    private function teksDiTengah(float $x, float $lebar, float $y, string $teks, string $font = 'F1', float $ukuran = 11): void
    {
        $this->teks($x + ($lebar - $this->lebar($teks, $ukuran, $font === 'F2')) / 2, $y, $teks, $font, $ukuran);
    }

    private function escape(string $teks): string
    {
        $teks = preg_replace('/[\r\n\t]+/', ' ', Str::ascii($teks)) ?? '';

        return strtr($teks, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    }

    private function dokumen(): string
    {
        $stream = $this->isi;
        $objek = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Contents 4 0 R >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $xref = ["0000000000 65535 f \n"];
        foreach ($objek as $nomor => $isiObjek) {
            $xref[] = sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$nomor 0 obj\n$isiObjek\nendobj\n";
        }

        return $pdf.'xref'."\n0 ".count($xref)."\n".implode('', $xref)
            .'trailer << /Size '.count($xref).' /Root 1 0 R >>'."\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
