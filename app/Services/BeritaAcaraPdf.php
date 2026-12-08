<?php

namespace App\Services;

use Illuminate\Support\Str;

class BeritaAcaraPdf
{
    public function render(array $isi): string
    {
        $baris = [];
        foreach ($isi as $teks) {
            $teks = preg_replace('/[^\x20-\x7e]/', ' ', Str::ascii($teks));
            array_push($baris, ...explode("\n", wordwrap($teks, 72, "\n", true)));
        }

        $objek = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
        ];
        $halaman = [];
        foreach (array_chunk($baris, 48) as $bagian) {
            $stream = "BT /F1 11 Tf 15 TL 48 790 Td\n";
            foreach ($bagian as $barisPdf) {
                $teks = strtr($barisPdf, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
                $stream .= "($teks) Tj T*\n";
            }
            $stream .= "ET\n";
            $nomor = count($objek) + 1;
            $halaman[] = "$nomor 0 R";
            $isiHalaman = $nomor + 1;
            $objek[$nomor] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $isiHalaman 0 R >>";
            $objek[$isiHalaman] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }
        $objek[2] = '<< /Type /Pages /Kids ['.implode(' ', $halaman).'] /Count '.count($halaman).' >>';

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
