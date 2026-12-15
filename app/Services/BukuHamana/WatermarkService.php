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
    private const BIRU = [22, 86, 176];

    private const OPACITY = 0.18;

    // PNG hasil raster dari assets/logo-hamana-works.svg; FPDF/GD tidak bisa membaca SVG.
    private const LOGO = 'assets/logo-hamana-works.png';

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
        $logo = public_path(self::LOGO);
        $logo = is_file($logo) ? $logo : null;

        for ($halaman = 1; $halaman <= $total; $halaman++) {
            $tpl = $pdf->importPage($halaman);
            $ukuran = $pdf->getTemplateSize($tpl);

            $pdf->AddPage($ukuran['orientation'], [$ukuran['width'], $ukuran['height']]);
            $pdf->useTemplate($tpl, 0, 0, $ukuran['width'], $ukuran['height']);
            $this->capPdf($pdf, $logo, $baris, (float) $ukuran['width'], (float) $ukuran['height']);
        }

        return $pdf->Output('S');
    }

    /**
     * @param  list<string>  $baris
     */
    private function capPdf(WatermarkPdf $pdf, ?string $logo, array $baris, float $lebar, float $tinggi): void
    {
        $pdf->SetTextColor(...self::BIRU);

        $mmKePt = 72 / 25.4;
        $fontSize = max(6.0, $lebar / 25.4 * 72 * 0.017);
        $fontMm = $fontSize / $mmKePt;
        $gapX = max(46.0, $lebar * 0.30);
        $gapY = max(32.0, $tinggi * 0.19);
        $logoLebar = min($gapX * 0.42, $fontSize * 7 / $mmKePt);
        $logoTinggi = $logoLebar * 54 / 135;

        $baris1 = $baris[0] ?? '';
        $baris2 = isset($baris[1]) && $baris[1] !== '' ? 'NIK: '.$baris[1] : '';
        $baris3 = 'BUKU HAMANA';
        $nomorBaris = 0;

        for ($y = -$gapY; $y < $tinggi + $gapY * 2; $y += $gapY) {
            $nomorBaris++;
            $geser = ($nomorBaris % 2) * $gapX / 2;

            for ($x = -$gapX; $x < $lebar + $gapX; $x += $gapX) {
                $cx = $x + $geser;
                $cy = $y;

                $pdf->block(35, $cx, $cy, function (WatermarkPdf $p) use ($logo, $baris1, $baris2, $baris3, $cx, $cy, $fontSize, $fontMm, $mmKePt, $logoLebar, $logoTinggi) {
                    if ($logo !== null) {
                        $p->Image($logo, $cx - $logoLebar / 2, $cy - $fontMm * 0.9 - $logoTinggi, $logoLebar, $logoTinggi, 'PNG');
                    }

                    if ($baris1 !== '') {
                        $p->SetFont('Helvetica', 'B', $fontSize);
                        $p->Text($cx - $p->GetStringWidth($baris1) / 2, $cy + $fontMm * 0.35, $baris1);
                    }

                    if ($baris2 !== '') {
                        $ukuran = $fontSize * 0.82;
                        $p->SetFont('Helvetica', '', $ukuran);
                        $p->Text($cx - $p->GetStringWidth($baris2) / 2, $cy + $fontMm * 1.5 + $ukuran / $mmKePt * 0.35, $baris2);
                    }

                    $ukuran = $fontSize * 0.7;
                    $p->SetFont('Helvetica', 'B', $ukuran);
                    $p->Text($cx - $p->GetStringWidth($baris3) / 2, $cy + $fontMm * 2.7 + $ukuran / $mmKePt * 0.35, $baris3);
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

        $lebar = imagesx($img);
        $tinggi = imagesy($img);
        $fontSize = max(11.0, $lebar * 0.017);
        $gapX = max(210, (int) round($lebar * 0.30));
        $gapY = max(120, (int) round($tinggi * 0.19));

        $tile = $this->tile($baris, $fontSize, $gapX);
        $putar = imagerotate($tile, 35, imagecolorallocatealpha($tile, 0, 0, 0, 127));

        if ($putar === false) {
            throw new RuntimeException('Watermark gagal diputar.');
        }

        imagesavealpha($putar, true);
        imagealphablending($putar, true);

        $lebarTile = imagesx($putar);
        $tinggiTile = imagesy($putar);
        $nomorBaris = 0;

        for ($y = -$gapY; $y < $tinggi + $gapY * 2; $y += $gapY) {
            $nomorBaris++;
            $geser = ($nomorBaris % 2) * $gapX / 2;

            for ($x = -$gapX; $x < $lebar + $gapX; $x += $gapX) {
                $cx = (int) round($x + $geser);
                $cy = (int) round($y);
                imagecopy(
                    $img,
                    $putar,
                    $cx - intdiv($lebarTile, 2),
                    $cy - intdiv($tinggiTile, 2),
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
    private function tile(array $baris, float $fontSize, int $gapX): GdImage
    {
        $lebarLogo = (int) round(min($gapX * 0.42, $fontSize * 7));
        $tinggiLogo = (int) round($lebarLogo * 54 / 135);
        $logo = $this->logoWatermark($lebarLogo, $tinggiLogo);

        $fontreguler = $this->font();
        $fonttebal = $this->font(true);
        $ukuran1 = max(7, (int) round($fontSize * 0.73));
        $ukuran2 = max(6, (int) round($fontSize * 0.82 * 0.73));
        $ukuran3 = max(6, (int) round($fontSize * 0.7 * 0.73));

        $baris1 = $baris[0] ?? '';
        $baris2 = isset($baris[1]) && $baris[1] !== '' ? 'NIK: '.$baris[1] : '';
        $baris3 = 'BUKU HAMANA';

        $lebarTeks = 0;

        foreach ([[$baris1, $fonttebal, $ukuran1], [$baris2, $fontreguler, $ukuran2], [$baris3, $fonttebal, $ukuran3]] as [$teks, $font, $ukuran]) {
            if ($teks === '') {
                continue;
            }

            $kotak = imagettfbbox($ukuran, 0, $font, $teks);
            $lebarTeks = max($lebarTeks, $kotak[2] - $kotak[0]);
        }

        $padding = 6;
        $lebar = max($lebarLogo, $lebarTeks) + $padding * 2;
        $originX = (int) round($lebar / 2);
        $originY = $padding + $tinggiLogo + (int) round($fontSize * 0.9);
        $tinggi = $originY + (int) round($fontSize * 2.7) + (int) round($fontSize * 0.6) + $padding;

        $tile = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($tile, false);
        imagesavealpha($tile, true);
        imagefilledrectangle($tile, 0, 0, $lebar, $tinggi, imagecolorallocatealpha($tile, 0, 0, 0, 127));
        imagealphablending($tile, true);

        imagecopy(
            $tile,
            $logo,
            $originX - intdiv($lebarLogo, 2),
            $padding,
            0,
            0,
            $lebarLogo,
            $tinggiLogo,
        );

        $warna = imagecolorallocatealpha(
            $tile,
            self::BIRU[0],
            self::BIRU[1],
            self::BIRU[2],
            127 - (int) round(self::OPACITY * 127),
        );

        $tulis = function (string $teks, string $font, int $ukuran, float $tengahY) use ($tile, $warna, $originX): void {
            if ($teks === '') {
                return;
            }

            $kotak = imagettfbbox($ukuran, 0, $font, $teks);
            $x = (int) round($originX - ($kotak[0] + $kotak[2]) / 2);
            $y = (int) round($tengahY - ($kotak[7] + $kotak[1]) / 2);

            imagettftext($tile, $ukuran, 0, $x, $y, $warna, $font, $teks);
        };

        $tulis($baris1, $fonttebal, $ukuran1, $originY);
        $tulis($baris2, $fontreguler, $ukuran2, $originY + $fontSize * 1.5);
        $tulis($baris3, $fonttebal, $ukuran3, $originY + $fontSize * 2.7);

        return $tile;
    }

    private function logoWatermark(int $lebar, int $tinggi): GdImage
    {
        $file = public_path(self::LOGO);
        $sumber = is_file($file) ? @imagecreatefrompng($file) : false;

        if (! $sumber instanceof GdImage) {
            throw new RuntimeException('Logo watermark gagal dibaca.');
        }

        if (! imageistruecolor($sumber)) {
            imagepalettetotruecolor($sumber);
        }

        $out = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefilledrectangle($out, 0, 0, $lebar - 1, $tinggi - 1, imagecolorallocatealpha($out, 0, 0, 0, 127));

        imagecopyresampled($out, $sumber, 0, 0, 0, 0, $lebar, $tinggi, imagesx($sumber), imagesy($sumber));

        for ($y = 0; $y < $tinggi; $y++) {
            for ($x = 0; $x < $lebar; $x++) {
                $rgba = imagecolorat($out, $x, $y);
                $alphaSumber = ($rgba >> 24) & 0x7F;

                if ($alphaSumber >= 127) {
                    continue;
                }

                $opacity = (127 - $alphaSumber) / 127 * self::OPACITY;
                imagesetpixel(
                    $out,
                    $x,
                    $y,
                    imagecolorallocatealpha(
                        $out,
                        ($rgba >> 16) & 0xFF,
                        ($rgba >> 8) & 0xFF,
                        $rgba & 0xFF,
                        127 - (int) round($opacity * 127),
                    ),
                );
            }
        }

        return $out;
    }

    private function font(bool $tebal = false): string
    {
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/'.($tebal ? 'DejaVuSans-Bold.ttf' : 'DejaVuSans.ttf'));

        if (! is_file($font)) {
            throw new RuntimeException('Font watermark tidak ditemukan.');
        }

        return $font;
    }
}
