<?php

namespace App\Services\BukuHamana;

use setasign\Fpdi\Fpdi;

/**
 * FPDF dengan transformasi rotasi untuk blok watermark.
 */
class WatermarkPdf extends Fpdi
{
    public function block(float $angle, float $cx, float $cy, callable $draw): void
    {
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
    }
}
