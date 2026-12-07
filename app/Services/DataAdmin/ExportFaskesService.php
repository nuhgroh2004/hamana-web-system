<?php

namespace App\Services\DataAdmin;

use App\Models\FaskesBpjs;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportFaskesService
{
    /**
     * Columns use the same labels as the import sheet so an export can be
     * imported back without renaming anything.
     */
    private const HEADERS = [
        'NAMA PROVINSI',
        'KANTOR REGIONAL',
        'KANTOR CABANG',
        'NAMA DATI2',
        'KODE PPK',
        'NAMA PPK',
        'ALAMAT PPK',
        'telpppk',
    ];

    /**
     * Build an XLSX export of health facilities using the active filters.
     *
     * @param  array{search?: string, provinsi?: string, kabupaten?: string, tanpa_kode?: bool}  $filters
     * @return string Path to the generated XLSX file.
     */
    public function handle(array $filters): string
    {
        $path = $this->temporaryPath();

        $writer = new Writer(new Options);
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues(self::HEADERS, (new Style)
            ->setFontBold()
            ->setCellAlignment(CellAlignment::CENTER)));

        foreach ($this->query($filters)->cursor() as $faskes) {
            $writer->addRow(Row::fromValues([
                $faskes->nama_provinsi,
                $faskes->kantor_regional,
                $faskes->kantor_cabang,
                $faskes->kabupaten_kota,
                $faskes->kode_ppk,
                $faskes->nama_ppk,
                $faskes->alamat_ppk,
                $faskes->telp_ppk,
            ]));
        }

        $writer->close();

        return $path;
    }

    /**
     * Filtered facility query shared by the export.
     */
    private function query(array $filters): Builder
    {
        $query = FaskesBpjs::query();

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('nama_ppk', 'like', '%'.$search.'%')
                    ->orWhere('kode_ppk', 'like', '%'.$search.'%')
                    ->orWhere('alamat_ppk', 'like', '%'.$search.'%');
            });
        }

        $provinsi = trim((string) ($filters['provinsi'] ?? ''));

        if ($provinsi !== '') {
            $query->where('nama_provinsi', $provinsi);
        }

        $kabupaten = trim((string) ($filters['kabupaten'] ?? ''));

        if ($kabupaten !== '') {
            $query->where('kabupaten_kota', $kabupaten);
        }

        if (! empty($filters['tanpa_kode'])) {
            $query->where(fn (Builder $query) => $query->whereNull('kode_ppk')->orWhere('kode_ppk', ''));
        }

        return $query->orderBy('nama_provinsi')->orderBy('kabupaten_kota')->orderBy('nama_ppk');
    }

    /**
     * Reserve a temporary path for the XLSX writer.
     */
    private function temporaryPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'faskes-');

        if ($path === false) {
            throw new \RuntimeException('Tidak dapat membuat berkas sementara untuk ekspor.');
        }

        @unlink($path);

        return $path.'.xlsx';
    }
}
