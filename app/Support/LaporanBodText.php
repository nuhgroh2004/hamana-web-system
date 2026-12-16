<?php

namespace App\Support;

/**
 * Teks Laporan BOD per bahasa. Sementara hanya halaman ini yang diterjemahkan.
 */
class LaporanBodText
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const TEKS = [
        'ID' => [
            'no' => 'No',
            'nik' => 'NIK',
            'nama' => 'Nama',
            'departemen' => 'Departemen',
            'tanggal_bergabung' => 'Tanggal Bergabung',
            'tanggal_keluar' => 'Tanggal Keluar',
            'group' => 'GROUP',
            'status_kawin' => 'Status Perkawinan',
            'status_pajak' => 'Status Perpajakan',
            'gaji_pokok' => 'Gaji Pokok',
            'tunjangan' => 'Tunjangan',
            'tetap' => 'Tetap',
            'profesional' => 'Profesional',
            'position' => 'Position',
            'external_pr' => 'External PR Allowance',
            'sub_total' => 'Sub Total',
            'gaji_tetap' => 'Gaji Tetap',
            'allowance' => 'ALLOWANCE',
            'variable' => 'VARIABLE',
            'transport' => 'Transport',
            'performance' => 'Performance',
            'lunch' => 'Lunch',
            'total_jam_overtime' => 'Total Jam Overtime',
            'overtime' => 'Overtime',
            'rapel' => 'Rapel',
            'keterangan_rapel' => 'Keterangan Rapel',
            'thr' => 'THR',
            'project' => 'Project',
            'additional_job' => 'Additional Job',
            'bonus' => 'Bonus',
            'durasi_pkwt' => 'Durasi PKWT',
            'kompensasi' => 'Kompensasi',
            'others' => 'Others',
            'potongan' => 'Potongan',
            'pot_tk_p' => 'Total BPJS TK yang Dibayarkan Perusahaan (JKK C + JKM C + JHT C + JP C)',
            'pot_tk_e' => 'Total BPJS TK yang Dibayarkan Karyawan (JHT E + JP E)',
            'pot_kes_p' => 'Total BPJS Kesehatan yang Dibayarkan Perusahaan (Reguler C)',
            'pot_kes_e' => 'Total BPJS Kesehatan yang Dibayarkan Karyawan (Reguler E + Dependent 1, 2, 3)',
            'pot_adjustment' => 'Adjustment Deduction',
            'pot_ket' => 'Keterangan Adjustment Deduction',
            'take_home_pay' => 'Take Home Pay',
            'total' => 'Total',
            'cari' => 'Cari',
            'cari_placeholder' => 'NIK atau Nama',
            'bulan' => 'Bulan',
            'tahun' => 'Tahun',
            'download' => 'Download Excel',
            'memuat' => 'Memuat laporan...',
            'gagal' => 'Laporan gagal dimuat. Coba lagi.',
            'kosong' => 'Belum ada data untuk periode ini.',
            'kosong_cari' => 'Tidak ada karyawan yang cocok dengan pencarian.',
            'kosong_periode' => 'Laporan bulan {bulan} tahun {tahun} belum di generate.',
            'nama_berkas' => 'Laporan-BOD',
            'tabel' => 'Laporan BOD payroll',
            'bulan_nama' => [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
            ],
        ],
        'GB' => [
            'no' => 'No',
            'nik' => 'NIK',
            'nama' => 'Name',
            'departemen' => 'Department',
            'tanggal_bergabung' => 'Join Date',
            'tanggal_keluar' => 'Exit Date',
            'group' => 'GROUP',
            'status_kawin' => 'Marital Status',
            'status_pajak' => 'Tax Status',
            'gaji_pokok' => 'Basic Salary',
            'tunjangan' => 'Allowance',
            'tetap' => 'Fixed',
            'profesional' => 'Professional',
            'position' => 'Position',
            'external_pr' => 'External PR Allowance',
            'sub_total' => 'Sub Total',
            'gaji_tetap' => 'Fixed Salary',
            'allowance' => 'ALLOWANCE',
            'variable' => 'VARIABLE',
            'transport' => 'Transport',
            'performance' => 'Performance',
            'lunch' => 'Lunch',
            'total_jam_overtime' => 'Total Overtime Hours',
            'overtime' => 'Overtime',
            'rapel' => 'Arrears',
            'keterangan_rapel' => 'Arrears Note',
            'thr' => 'THR',
            'project' => 'Project',
            'additional_job' => 'Additional Job',
            'bonus' => 'Bonus',
            'durasi_pkwt' => 'PKWT Duration',
            'kompensasi' => 'Compensation',
            'others' => 'Others',
            'potongan' => 'Deduction',
            'pot_tk_p' => 'Total BPJS TK Paid by Company (JKK C + JKM C + JHT C + JP C)',
            'pot_tk_e' => 'Total BPJS TK Paid by Employee (JHT E + JP E)',
            'pot_kes_p' => 'Total BPJS Kesehatan Paid by Company (Regular C)',
            'pot_kes_e' => 'Total BPJS Kesehatan Paid by Employee (Regular E + Dependent 1, 2, 3)',
            'pot_adjustment' => 'Adjustment Deduction',
            'pot_ket' => 'Adjustment Deduction Note',
            'take_home_pay' => 'Take Home Pay',
            'total' => 'Total',
            'cari' => 'Search',
            'cari_placeholder' => 'NIK or Name',
            'bulan' => 'Month',
            'tahun' => 'Year',
            'download' => 'Download Excel',
            'memuat' => 'Loading report...',
            'gagal' => 'Failed to load the report. Try again.',
            'kosong' => 'No data for this period.',
            'kosong_cari' => 'No employees match your search.',
            'kosong_periode' => 'The {bulan} {tahun} report has not been generated.',
            'nama_berkas' => 'BOD-Report',
            'tabel' => 'BOD payroll report',
            'bulan_nama' => [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December',
            ],
        ],
        'JP' => [
            'no' => 'No',
            'nik' => 'NIK',
            'nama' => '氏名',
            'departemen' => '部署',
            'tanggal_bergabung' => '入社日',
            'tanggal_keluar' => '退社日',
            'group' => 'グループ',
            'status_kawin' => '婚姻状況',
            'status_pajak' => '税務状況',
            'gaji_pokok' => '基本給',
            'tunjangan' => '手当',
            'tetap' => '固定',
            'profesional' => '専門職',
            'position' => '役職',
            'external_pr' => '外部PR手当',
            'sub_total' => '小計',
            'gaji_tetap' => '固定給',
            'allowance' => '手当',
            'variable' => '変動',
            'transport' => '交通費',
            'performance' => '業績給',
            'lunch' => '昼食代',
            'total_jam_overtime' => '残業時間合計',
            'overtime' => '残業代',
            'rapel' => '遡及支給',
            'keterangan_rapel' => '遡及支給備考',
            'thr' => 'THR',
            'project' => 'プロジェクト',
            'additional_job' => '追加業務',
            'bonus' => 'ボーナス',
            'durasi_pkwt' => 'PKWT期間',
            'kompensasi' => '補償',
            'others' => 'その他',
            'potongan' => '控除',
            'pot_tk_p' => '会社負担のBPJS TK合計 (JKK C + JKM C + JHT C + JP C)',
            'pot_tk_e' => '従業員負担のBPJS TK合計 (JHT E + JP E)',
            'pot_kes_p' => '会社負担のBPJS Kesehatan合計 (通常 C)',
            'pot_kes_e' => '従業員負担のBPJS Kesehatan合計 (通常 E + 扶養 1, 2, 3)',
            'pot_adjustment' => '調整控除',
            'pot_ket' => '調整控除の備考',
            'take_home_pay' => '手取り額',
            'total' => '合計',
            'cari' => '検索',
            'cari_placeholder' => 'NIK または氏名',
            'bulan' => '月',
            'tahun' => '年',
            'download' => 'Excelダウンロード',
            'memuat' => 'レポートを読み込み中...',
            'gagal' => 'レポートの読み込みに失敗しました。もう一度お試しください。',
            'kosong' => 'この期間のデータはありません。',
            'kosong_cari' => '検索に一致する従業員はいません。',
            'kosong_periode' => '{tahun}年{bulan}のレポートはまだ生成されていません。',
            'nama_berkas' => 'BODレポート',
            'tabel' => 'BOD給与レポート',
            'bulan_nama' => [
                '1月', '2月', '3月', '4月', '5月', '6月',
                '7月', '8月', '9月', '10月', '11月', '12月',
            ],
        ],
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private const DEPARTEMEN = [
        'manufaktur' => ['GB' => 'Manufacture', 'JP' => '製造'],
        'operasional' => ['GB' => 'Operations', 'JP' => '業務'],
        'business development' => ['GB' => 'Business Development', 'JP' => '事業開発'],
        'finance' => ['GB' => 'Finance', 'JP' => '財務'],
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private const STATUS_KAWIN = [
        'menikah' => ['GB' => 'Married', 'JP' => '既婚'],
        'belum menikah' => ['GB' => 'Single', 'JP' => '未婚'],
        'single' => ['GB' => 'Single', 'JP' => '未婚'],
        'lajang' => ['GB' => 'Single', 'JP' => '未婚'],
        'duda atau janda' => ['GB' => 'Widowed or Divorced', 'JP' => '死別・離婚'],
        'duda' => ['GB' => 'Widower', 'JP' => '死別'],
        'janda' => ['GB' => 'Widow', 'JP' => '死別'],
        'cerai' => ['GB' => 'Divorced', 'JP' => '離婚'],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function labels(string $language): array
    {
        return self::TEKS[$language] ?? self::TEKS['ID'];
    }

    public static function departemen(string $language, ?string $value): ?string
    {
        return self::terjemah(self::DEPARTEMEN, $language, $value);
    }

    public static function statusKawin(string $language, ?string $value): ?string
    {
        return self::terjemah(self::STATUS_KAWIN, $language, $value);
    }

    /**
     * @param  array<string, array<string, string>>  $peta
     */
    private static function terjemah(array $peta, string $language, ?string $value): ?string
    {
        if ($value === null || $language === 'ID') {
            return $value;
        }

        return $peta[strtolower(trim($value))][$language] ?? $value;
    }
}
