<?php

namespace App\Services\PrList;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportPrSheetService
{
    private const NAMES = [
        'Requisitions',
        'Requisition_Lines',
        'Requisition_Header_Opt__Fields',
    ];

    /**
     * Tulis isi sheet PR apa adanya ke satu berkas XLSX tiga sheet.
     *
     * @param  array<int, array<int, array<int, string|null>>>  $sheets
     * @return string Path berkas sementara.
     */
    public function handle(array $sheets): string
    {
        $path = $this->temporaryPath();
        $writer = new Writer(new Options);
        $writer->openToFile($path);

        foreach (self::NAMES as $index => $name) {
            $sheet = $index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($name);

            foreach ($sheets[$index] ?? [] as $values) {
                $writer->addRow(Row::fromValues($values));
            }
        }

        $writer->close();

        return $path;
    }

    private function temporaryPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'pr-sheet-');

        if ($path === false) {
            throw new \RuntimeException('Tidak dapat membuat berkas sementara untuk ekspor.');
        }

        @unlink($path);

        return $path.'.xlsx';
    }
}
