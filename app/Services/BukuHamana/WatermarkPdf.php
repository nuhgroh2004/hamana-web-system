<?php

namespace App\Services\BukuHamana;

use setasign\Fpdi\Fpdi;

/**
 * FPDF dengan transformasi rotasi dan transparansi untuk blok watermark.
 */
class WatermarkPdf extends Fpdi
{
    public function block(float $angle, float $cx, float $cy, callable $draw): void
    {
        $this->_out('q');
        $this->_out('/WMAlpha gs');

        if ($angle !== 0.0) {
            $rad = deg2rad($angle);
            $cos = cos($rad);
            $sin = sin($rad);
            $x = $cx * $this->k;
            $y = ($this->h - $cy) * $this->k;

            $this->_out(sprintf(
                'q %.5F %.5F %.5F %.5F %.2F %.2F cm 1 0 0 1 %.2F %.2F cm',
                $cos, $sin, -$sin, $cos, $x, $y, -$x, -$y,
            ));
        }

        $draw($this);

        if ($angle !== 0.0) {
            $this->_out('Q');
        }

        $this->_out('Q');
    }

    protected function _putresourcedict()
    {
        parent::_putresourcedict();
        // Opacity watermark mengikuti viewer Buku Hamana: 0.18 tanpa menutupi teks dokumen.
        $this->_put('/ExtGState << /WMAlpha << /Type /ExtGState /ca 0.18 /CA 0.18 >> >>');
    }
}
