<?php

namespace App\Services\BukuHamana;

use GdImage;
use RuntimeException;

/**
 * Menempelkan watermark (logo HAMANA + nama + NIK) pada PDF atau gambar.
 * Watermark memakai identitas pengguna yang sedang membuka dokumen.
 */
class WatermarkService
{
    private const MERAH = 0;

    private const HIJAU = 64;

    private const BIRU = 152;

    /**
     * @return string isi file yang sudah diberi watermark
     */
    public function make(string $path, string $mime, string $nama, ?string $nik): string
    {
        // shortcut: watermark dibuat ulang tiap permintaan; tambahkan cache per pengguna bila lambat.
        $nama = mb_strtoupper(trim($nama));
        $nik = trim((string) $nik);

        $baris = array_values(array_filter([$nama, $nik]));

        return $mime === 'application/pdf'
            ? $this->pdf($path, $baris)
            : $this->gambar($path, $mime, $baris);
    }

    /**
     * @param  list<string>  $baris
     */
    private function pdf(string $path, array $baris): string
    {
        $baris = array_map(
            fn (string $teks) => (string) iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $teks),
            $baris,
        );

        $pdf = new WatermarkPdf;
        $total = $pdf->setSourceFile($path);
        $logo = $this->logoTerangPdf();

        try {
            for ($halaman = 1; $halaman <= $total; $halaman++) {
                $tpl = $pdf->importPage($halaman);
                $ukuran = $pdf->getTemplateSize($tpl);

                $pdf->AddPage($ukuran['orientation'], [$ukuran['width'], $ukuran['height']]);
                $pdf->useTemplate($tpl, 0, 0, $ukuran['width'], $ukuran['height']);
                $this->capPdf($pdf, $logo, $baris, (float) $ukuran['width'], (float) $ukuran['height']);
            }

            return $pdf->Output('S');
        } finally {
            @unlink($logo);
        }
    }

    /**
     * @param  list<string>  $baris
     */
    private function capPdf(WatermarkPdf $pdf, string $logo, array $baris, float $lebar, float $tinggi): void
    {
        $pdf->SetTextColor(201, 214, 233);
        $pdf->SetFont('Helvetica', '', 10);

        $kolom = 3;
        $barisGrid = max(3, (int) round($tinggi / 58));
        $logoLebar = 34.0;
        $logoTinggi = $logoLebar * 148 / 360;

        for ($c = 0; $c < $kolom; $c++) {
            for ($r = 0; $r < $barisGrid; $r++) {
                $cx = $lebar / $kolom * ($c + 0.5);
                $cy = $tinggi / $barisGrid * ($r + 0.5);

                $pdf->block(45, $cx, $cy, function (WatermarkPdf $p) use ($logo, $baris, $cx, $cy, $logoLebar, $logoTinggi) {
                    $p->Image($logo, $cx - $logoLebar / 2, $cy - 16, $logoLebar, $logoTinggi, 'PNG');
                    $p->SetXY($cx - 100, $cy - 3);
                    $p->Cell(200, 5, $baris[0] ?? '', 0, 0, 'C');

                    if (isset($baris[1])) {
                        $p->SetFont('Helvetica', '', 9);
                        $p->SetXY($cx - 100, $cy + 3);
                        $p->Cell(200, 5, 'NIK: '.$baris[1], 0, 0, 'C');
                        $p->SetFont('Helvetica', '', 10);
                    }
                });
            }
        }
    }

    /**
     * @param  list<string>  $baris
     */
    private function gambar(string $path, string $mime, array $baris): string
    {
        $isi = @file_get_contents($path);
        $img = $isi === false ? false : @imagecreatefromstring($isi);

        if (! $img instanceof GdImage) {
            throw new RuntimeException('Gambar tidak dapat dibaca.');
        }

        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }

        imagealphablending($img, true);

        $tile = $this->tile($baris, imagesx($img));
        $sudut = 45;
        $putar = imagerotate($tile, $sudut, imagecolorallocatealpha($tile, 0, 0, 0, 127));

        if ($putar !== false) {
            imagesavealpha($putar, true);
            imagealphablending($putar, true);
        } else {
            $putar = $tile;
        }

        $lebarTile = imagesx($putar);
        $tinggiTile = imagesy($putar);
        $lebar = imagesx($img);
        $tinggi = imagesy($img);
        $langkahX = max(150, (int) round($lebar / 2.7));
        $langkahY = max(120, (int) round($langkahX * 0.72));
        $kolom = (int) ceil($lebar / $langkahX) + 1;
        $barisGrid = (int) ceil($tinggi / $langkahY) + 1;

        for ($r = 0; $r < $barisGrid; $r++) {
            $geser = ($r % 2) * $langkahX / 2;

            for ($c = 0; $c < $kolom; $c++) {
                $cx = (int) ($c * $langkahX + $geser);
                $cy = (int) ($r * $langkahY);
                imagecopy(
                    $img,
                    $putar,
                    $cx - (int) ($lebarTile / 2),
                    $cy - (int) ($tinggiTile / 2),
                    0,
                    0,
                    $lebarTile,
                    $tinggiTile,
                );
            }
        }

        ob_start();

        if ($mime === 'image/png') {
            imagepng($img);
        } else {
            imagejpeg($img, null, 88);
        }

        return (string) ob_get_clean();
    }

    /**
     * @param  list<string>  $baris
     */
    private function tile(array $baris, int $lebarGambar): GdImage
    {
        $lebar = max(180, (int) round($lebarGambar * 0.32));
        $tinggi = (int) round($lebar * 0.52);
        $tile = imagecreatetruecolor($lebar, $tinggi);

        imagealphablending($tile, false);
        imagesavealpha($tile, true);
        imagefilledrectangle($tile, 0, 0, $lebar, $tinggi, imagecolorallocatealpha($tile, 0, 0, 0, 127));
        imagealphablending($tile, true);

        $logo = $this->logoTerang(self::MERAH, self::HIJAU, self::BIRU, 100);
        $logoLebar = (int) round($lebar * 0.55);
        $logoTinggi = (int) round($logoLebar * 148 / 360);
        imagecopyresampled(
            $tile,
            $logo,
            (int) (($lebar - $logoLebar) / 2),
            2,
            0,
            0,
            $logoLebar,
            $logoTinggi,
            imagesx($logo),
            imagesy($logo),
        );

        $warna = imagecolorallocatealpha($tile, self::MERAH, self::HIJAU, self::BIRU, 100);
        $font = $this->font();
        $ukuran = max(9, (int) round($lebar * 0.05));
        $y = 2 + $logoTinggi + $ukuran + 4;

        foreach ($baris as $i => $teks) {
            $teks = $i === 1 ? 'NIK: '.$teks : $teks;
            $kotak = imagettfbbox($ukuran, 0, $font, $teks);
            $x = (int) (($lebar - ($kotak[2] - $kotak[0])) / 2 - $kotak[0]);

            imagettftext($tile, $ukuran, 0, $x, $y, $warna, $font, $teks);
            $y += (int) ($ukuran * 1.45);
        }

        return $tile;
    }

    private function logoTerang(int $r, int $g, int $b, int $alpha): GdImage
    {
        $sumber = imagecreatefrompng(public_path('assets/logo-hamana-forms.png'));
        $lebar = imagesx($sumber);
        $tinggi = imagesy($sumber);
        $out = imagecreatetruecolor($lebar, $tinggi);

        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefilledrectangle($out, 0, 0, $lebar, $tinggi, imagecolorallocatealpha($out, 0, 0, 0, 127));

        $warna = imagecolorallocatealpha($out, $r, $g, $b, $alpha);

        for ($y = 0; $y < $tinggi; $y++) {
            for ($x = 0; $x < $lebar; $x++) {
                $rgba = imagecolorat($sumber, $x, $y);

                if ((($rgba >> 24) & 0x7F) < 120) {
                    imagesetpixel($out, $x, $y, $warna);
                }
            }
        }

        return $out;
    }

    private function logoTerangPdf(): string
    {
        $logo = $this->logoTerang(201, 214, 233, 0);
        $file = tempnam(sys_get_temp_dir(), 'hamana-wm-');

        if ($file === false || ! imagepng($logo, $file)) {
            throw new RuntimeException('Logo watermark gagal dibuat.');
        }

        return $file;
    }

    private function font(): string
    {
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');

        if (! is_file($font)) {
            throw new RuntimeException('Font watermark tidak ditemukan.');
        }

        return $font;
    }
}
