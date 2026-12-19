<?php

namespace App\Services\Pegawai;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportKontrakPegawaiService
{
    public function __construct(
        private readonly GetDaftarKontrakPegawaiService $getDaftarKontrak,
    ) {}

    /**
     * Build an XLSX export for one contract tab, optionally filtered by search text.
     */
    public function handle(string $tab, ?string $search = null): string
    {
        $groups = $this->getDaftarKontrak->handle();
        $rows = $groups[$tab] ?? [];
        $keyword = mb_strtolower(trim((string) $search));

        if ($keyword !== '') {
            $rows = array_values(array_filter(
                $rows,
                fn (array $row) => $this->matches($row, $keyword),
            ));
        }

        [$headers, $mapper] = $this->schema($tab);

        $path = $this->temporaryPath();
        $options = new Options;
        $options->DEFAULT_ROW_HEIGHT = 18;

        foreach ($headers as $index => $header) {
            $options->setColumnWidth(max(14, mb_strlen($header) + 6), $index + 1);
        }

        $writer = new Writer($options);
        $writer->openToFile($path);

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor('FFFFFF')
            ->setBackgroundColor('004098')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setShouldWrapText();

        $writer->addRow(Row::fromValues($headers, $headerStyle));

        foreach ($rows as $index => $row) {
            $writer->addRow(Row::fromValues($mapper($row, $index + 1)));
        }

        $writer->close();

        return $path;
    }

    /**
     * @return array{0: list<string>, 1: callable(array, int): list<mixed>}
     */
    private function schema(string $tab): array
    {
        return match ($tab) {
            'kontrak' => [
                ['No', 'Nama', 'Status', 'NIK', 'Jabatan', 'Departemen', 'Divisi', 'Tanggal Bergabung', 'Tanggal Keluar', 'Durasi PKWT', 'Sisa Kontrak'],
                fn (array $r, int $no) => [
                    $no,
                    $r['nama'] ?? '',
                    $r['status'] ?? '-',
                    $r['nik'] ?? '',
                    $r['jabatan'] ?? '-',
                    $r['departemen'] ?? '-',
                    $r['divisi'] ?? '-',
                    $r['tanggal_bergabung'] ?? '-',
                    $r['tanggal_keluar'] ?? '-',
                    ! empty($r['durasi_pkwt']) ? $r['durasi_pkwt'].' bulan' : '-',
                    $r['sisa_kontrak'] ?? '-',
                ],
            ],
            'outsourcing' => [
                ['No', 'Nama', 'Status', 'No KTP', 'Email', 'No Telpon', 'Departemen', 'Divisi'],
                fn (array $r, int $no) => [
                    $no,
                    $r['nama'] ?? '',
                    $r['status'] ?? '-',
                    $r['no_ktp'] ?? '-',
                    $r['email'] ?? '-',
                    $r['no_telp'] ?? '-',
                    $r['departemen'] ?? '-',
                    $r['divisi'] ?? '-',
                ],
            ],
            'magang' => [
                ['No', 'Nama', 'Status', 'NIM', 'Email', 'No Telpon', 'Departemen', 'Divisi', 'Sekolah/Universitas', 'Tanggal Bergabung', 'Tanggal Keluar', 'Durasi Magang', 'Sisa Waktu Magang', 'Uang Saku'],
                fn (array $r, int $no) => [
                    $no,
                    $r['nama'] ?? '',
                    $r['status'] ?? '-',
                    $r['nim'] ?? '-',
                    $r['email'] ?? '-',
                    $r['no_telp'] ?? '-',
                    $r['departemen'] ?? '-',
                    $r['divisi'] ?? '-',
                    $r['sekolah_universitas'] ?? '-',
                    $r['tanggal_bergabung'] ?? '-',
                    $r['tanggal_keluar'] ?? '-',
                    $r['durasi_magang'] ?? '-',
                    $r['sisa_waktu_magang'] ?? '-',
                    $r['uang_saku_format'] ?? '-',
                ],
            ],
            default => [
                ['No', 'Nama', 'Status', 'NIK', 'Jabatan', 'Departemen', 'Divisi', 'Tanggal Bergabung'],
                fn (array $r, int $no) => [
                    $no,
                    $r['nama'] ?? '',
                    $r['status'] ?? '-',
                    $r['nik'] ?? '',
                    $r['jabatan'] ?? '-',
                    $r['departemen'] ?? '-',
                    $r['divisi'] ?? '-',
                    $r['tanggal_bergabung'] ?? '-',
                ],
            ],
        };
    }

    private function matches(array $row, string $keyword): bool
    {
        foreach ($row as $value) {
            if ((is_string($value) || is_numeric($value)) && str_contains(mb_strtolower((string) $value), $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function temporaryPath(): string
    {
        $base = tempnam(sys_get_temp_dir(), 'kontrak_');
        $path = $base.'.xlsx';

        if ($base !== false && file_exists($base)) {
            @unlink($base);
        }

        return $path;
    }
}
