<?php

namespace Tests\Unit;

use App\Support\LaporanBodText;
use PHPUnit\Framework\TestCase;

class LaporanBodTextTest extends TestCase
{
    public function test_semua_bahasa_memiliki_kunci_teks_yang_sama(): void
    {
        $kunci = array_keys(LaporanBodText::labels('ID'));

        foreach (['GB', 'JP'] as $bahasa) {
            $teks = LaporanBodText::labels($bahasa);

            $this->assertSame($kunci, array_keys($teks));
            $this->assertCount(12, $teks['bulan_nama']);
        }
    }

    public function test_departemen_dan_status_kawin_mengikuti_bahasa(): void
    {
        $this->assertSame('未婚', LaporanBodText::statusKawin('JP', 'single'));
        $this->assertSame('未婚', LaporanBodText::statusKawin('JP', 'Belum Menikah'));
        $this->assertSame('Manufacture', LaporanBodText::departemen('GB', 'Manufaktur'));
        $this->assertSame('製造', LaporanBodText::departemen('JP', 'Manufaktur'));

        // Bahasa Indonesia dan nilai yang tidak dikenal tetap apa adanya.
        $this->assertSame('Menikah', LaporanBodText::statusKawin('ID', 'Menikah'));
        $this->assertSame('Lainnya', LaporanBodText::departemen('JP', 'Lainnya'));
    }
}
