<?php

namespace App\Services\PrList;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportPrSheetService
{
    /**
     * Urutan sheet dan judul kolom mengikuti template impor PR Sage.
     */
    private const SHEETS = [
        'Requisitions' => ['RQNHSEQ', 'DATE', 'RQNNUMBER', 'EXPARRIVAL', 'DESCRIPTIO', 'COMMENT', 'REQUESTBY', 'STCODE'],
        'Requisition_Lines' => ['RQNHSEQ', 'RQNLREV', 'RQNLSEQ', 'RQNCSEQ', 'ITEMNO', 'LOCATION', 'ORDERUNIT', 'OQORDERED', 'UNITCOST'],
        'Requisition_Comments' => ['RQNHSEQ', 'RQNCREV', 'RQNCSEQ', 'COMMENTTYP', 'COMMENT'],
        'Requisition_Header_Opt__Fields' => ['RQNHSEQ', 'OPTFIELD', 'VALUE'],
        'Requisition_Detail_Opt__Fields' => ['RQNHSEQ', 'RQNLREV', 'OPTFIELD', 'VALUE', 'TYPE', 'LENGTH', 'DECIMALS', 'ALLOWNULL', 'VALIDATE', 'SWSET', 'VALINDEX', 'VALIFTEXT', 'VALIFMONEY', 'VALIFNUM', 'VALIFLONG', 'VALIFBOOL', 'VALIFDATE', 'VALIFTIME', 'FDESC', 'VDESC'],
        'Requisition_Vendors' => ['RQNHSEQ', 'VDCODE', 'CURRENCY', 'RATE', 'SPREAD', 'RATETYPE', 'RATEMATCH', 'RATEDATE', 'RATEOPER'],
    ];

    /**
     * Indeks sheet halaman yang datanya dipakai; sheet lain hanya berisi judul.
     */
    private const SOURCES = [
        'Requisitions' => 0,
        'Requisition_Lines' => 1,
        'Requisition_Header_Opt__Fields' => 2,
    ];

    /**
     * Kolom angka pada template agar tipenya sama saat diimpor.
     */
    private const NUMERIC = [
        'Requisitions' => [0],
        'Requisition_Lines' => [0, 1, 2, 3, 7, 8],
        'Requisition_Header_Opt__Fields' => [0],
    ];

    /**
     * Tulis sheet PR ke XLSX dengan struktur template impor.
     *
     * @param  array<int, array<int, array<int, string|null>>>  $sheets
     * @return string Path berkas sementara.
     */
    public function handle(array $sheets): string
    {
        $path = $this->temporaryPath();
        $writer = new Writer(new Options);
        $writer->openToFile($path);

        $first = true;
        $ranges = [];

        foreach (self::SHEETS as $name => $headers) {
            // Writer sudah membuka satu sheet kosong; pakai itu untuk sheet pertama.
            $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $first = false;
            $sheet->setName($name);
            $writer->addRow(Row::fromValues($headers));
            $rows = 1;

            $source = self::SOURCES[$name] ?? null;

            if ($source === null) {
                $ranges[$name] = $this->range($name, count($headers), $rows);
                continue;
            }

            foreach ($sheets[$source] ?? [] as $index => $values) {
                if ($index === 0) {
                    // Baris judul payload diganti judul kolom template.
                    continue;
                }

                $writer->addRow(Row::fromValues(
                    $this->row($values, $headers, self::NUMERIC[$name] ?? []),
                ));
                $rows++;
            }

            $ranges[$name] = $this->range($name, count($headers), $rows);
        }

        $writer->close();
        $this->addDefinedNames($path, $ranges);

        return $path;
    }

    /**
     * Template impor Sage memakai named range per sheet, bukan hanya nama sheet.
     */
    private function addDefinedNames(string $path, array $ranges): void
    {
        $zip = new \ZipArchive;

        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Tidak dapat membuka berkas ekspor.');
        }

        $names = '';

        foreach ($ranges as $name => $range) {
            $names .= '<definedName name="'.htmlspecialchars($name, ENT_QUOTES | ENT_XML1).'">'
                .htmlspecialchars($range, ENT_QUOTES | ENT_XML1)
                .'</definedName>';
        }

        $xml = $zip->getFromName('xl/workbook.xml');
        $zip->addFromString(
            'xl/workbook.xml',
            str_replace('</sheets>', '</sheets><definedNames>'.$names.'</definedNames>', $xml),
        );
        $zip->close();
    }

    /**
     * @return string Contoh: Requisitions!$A$1:$H$5
     */
    private function range(string $name, int $columns, int $rows): string
    {
        $letter = '';

        while ($columns > 0) {
            $columns--;
            $letter = chr(65 + $columns % 26).$letter;
            $columns = intdiv($columns, 26);
        }

        return $name.'!$A$1:$'.$letter.'$'.$rows;
    }

    /**
     * @param  array<int, string|null>  $values
     * @param  list<string>  $headers
     * @param  list<int>  $numeric
     * @return list<string|int|float>
     */
    private function row(array $values, array $headers, array $numeric): array
    {
        $out = [];

        foreach (array_keys($headers) as $i) {
            $value = $values[$i] ?? '';
            $value = $value === null ? '' : (string) $value;

            if (in_array($i, $numeric, true) && is_numeric($value)) {
                $value += 0;
            }

            $out[] = $value;
        }

        return $out;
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
