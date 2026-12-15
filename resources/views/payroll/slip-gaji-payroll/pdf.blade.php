@php
    $money = static function ($value): string {
        $value = round((float) $value, 2);
        $decimals = abs($value - round($value)) < 0.005 ? 0 : 2;

        return number_format($value, $decimals, ',', '.');
    };
    $employeeName = $item->employee_name;
    $maritalStatus = strtoupper((string) $item->status_nikah);
    if ($maritalStatus === 'SINGLE') {
        $maritalStatus = 'TK';
    }
    $adjustmentLabel = (float) $item->adjustment_deduction < 0
        ? '+'.$money(abs((float) $item->adjustment_deduction))
        : $money($item->adjustment_deduction);
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $rows = [
        ['I.', 'GAJI POKOK', '', $money($item->basic_salary), true],
        ['II.', 'TUNJANGAN TETAP', '', $money($item->fixed_allowances), true],
        ['', 'a. Keahlian/Profesional', '', $money($item->professional_allowance)],
        ['', 'b. Jabatan/Position', '', $money($item->position_allowance)],
        ['', 'c. Eksternal PR Allowance', '', $money($item->external_allowance)],
        ['', 'd. Adjustment Proporsional', '', $money($item->adjustment_proporsional)],
        ['', 'GAJI TETAP (I + II)', '', $money($item->fixed_salary), true, 'subtotal'],
        ['III.', 'TUNJANGAN VARIABEL', '', $money($item->variable_allowances), true, 'section'],
        ['', 'a. Transport', $money($item->transport_rate).' / day', $money($item->transport)],
        ['', 'b. Performance', '', $money($item->performance)],
        ['', 'c. Lunch', $money($item->lunch_rate).' / day', $money($item->lunch)],
        ['', 'd. Overtime', '', $money($item->overtime)],
        ['', 'e. Add Job', '', $money($item->add_job)],
        ['IV.', 'TUNJANGAN LAINNYA', '', $money($item->other_allowances), true, 'section'],
        ['', 'a. Rapel', '', $money($item->rapel)],
        ['', 'b. THR', '', $money($item->thr)],
        ['', 'c. Bonus', '', $money($item->bonus)],
        ['', 'd. Project', '', $money($item->project)],
        ['', 'e. Kompensasi', '', $money($item->kompensasi)],
        ['', 'f. Others', '', $money($item->others)],
        ['V.', 'BENEFIT (a+b)', '', $money($item->benefits), true, 'section'],
        ['', 'a. BPJS TK', '', $money($item->jkk + $item->jkm + $item->jht + $item->jp), true],
        ['', '1. JKK (Jaminan Kecelakaan Kerja)', '', $money($item->jkk)],
        ['', '2. JKM (Jaminan Kematian)', '', $money($item->jkm)],
        ['', '3. JHT (Jaminan Hari Tua)', '', $money($item->jht)],
        ['', '4. JP (Jaminan Pensiun)', '', $money($item->jp)],
        ['', 'b. BPJS Kesehatan', '', $money($item->reguler), true, 'section'],
        ['', '1. Reguler', '', $money($item->reguler)],
        ['', 'GAJI KOTOR', '', $money($item->gross_salary), true, 'total'],
        ['VI.', 'POTONGAN (a + b + c)', '', $money($item->total_deduction), true, 'total'],
        ['', 'a. BPJS TK (1+2+3+4+5+6)', '', $money($item->deductions_bpjs_tk), true],
        ['', '1. JKK (Jaminan Kecelakaan Kerja) C', '', $money($item->deduction_jkk_c)],
        ['', '2. JKM (Jaminan Kematian) C', '', $money($item->deduction_jkm_c)],
        ['', '3. JHT (Jaminan Hari Tua) C', '', $money($item->deduction_jht_c)],
        ['', '4. JHT (Jaminan Hari Tua) E', '', $money($item->deduction_jht_e)],
        ['', '5. JP (Jaminan Pensiun) C', '', $money($item->deduction_jp_c)],
        ['', '6. JP (Jaminan Pensiun) E', '', $money($item->deduction_jp_e)],
        ['', 'b. BPJS Kesehatan', '', $money($item->deductions_bpjs_kesehatan), true, 'section'],
        ['', '1. Reguler C', '', $money($item->deduction_reguler_c)],
        ['', '2. Reguler E', '', $money($item->deduction_reguler_e)],
        ['', '3. Dependent 1 ('.$item->dependent_labels[1].')', '', $money($item->dependent_1)],
        ['', '4. Dependent 2 ('.$item->dependent_labels[2].')', '', $money($item->dependent_2)],
        ['', '5. Dependent 3 ('.$item->dependent_labels[3].')', '', $money($item->dependent_3)],
        ['', 'c. LAINNYA', '', $money($item->deductions_other), true, 'section'],
        ['', '1. Overholiday', '', $money($item->overholiday)],
        ['', '2. Pinjaman', '', $money($item->pinjaman)],
        ['', '3. Simpanan Koperasi', '', $money($item->simpanan_koperasi)],
        ['', '4. Adjustment Penambahan', '', $adjustmentLabel],
        ['', '5. Lainnya', '', $money($item->pot_lain)],
        ['', 'GAJI BERSIH', '', $money($item->net_salary), true, 'total'],
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji {{ $item->employee_name }}</title>
    <style>
        @page { size: 210mm 330mm; margin: 12mm 18mm 5mm; }
        body { font-family: Arial, sans-serif; font-size: 10px; color: #111; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 3px; vertical-align: top; }
        .head { margin-bottom: 8px; }
        .company { width: 31%; font-size: 10px; font-weight: bold; }
        .title { width: 34%; text-align: center; font-size: 14px; font-weight: bold; }
        .period { width: 35%; font-size: 9px; }
        .identity { margin: 6px 0; font-size: 10px; }
        .identity .label { width: 18%; font-weight: bold; }
        .identity .value { width: 32%; }
        .identity .colon { width: 2%; }
        hr { border: 0; border-top: 1px solid #444; margin: 5px 0; }
        .payroll td:first-child { width: 5%; }
        .payroll td:nth-child(2) { width: 43%; }
        .payroll td:nth-child(3) { width: 25%; }
        .payroll td:last-child { width: 27%; text-align: right; white-space: nowrap; }
        .bold { font-weight: bold; }
        .section td { padding-top: 5px; }
        .subtotal td { border-top: 1px solid #111; border-bottom: 2px solid #111; font-weight: bold; padding-top: 4px; padding-bottom: 4px; }
        .total td { border-top: 1px solid #111; border-bottom: 2px solid #111; font-weight: bold; padding-top: 5px; padding-bottom: 5px; }
        .signature { margin-top: 18px; page-break-inside: avoid; }
        .signature td { text-align: right; }
        .signature td:last-child { padding-right: 25mm; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td class="company">
                <img src="{{ public_path('assets/logo-hamana-works.svg') }}" width="95" alt="Hamana">
                <br>PT. HAMANA WORKS INDONESIA<br>
                Jl. Garuda No. 44 Ds Munjungagung<br>
                Kec. Kramat Kab Tegal Jawa Tengah
            </td>
            <td class="title">SLIP GAJI KARYAWAN</td>
            <td class="period">
                <table>
                    <tr><td class="bold">TANGGAL CETAK</td><td>:</td><td>{{ now()->format('d/m/Y') }}</td></tr>
                    <tr><td class="bold">PERIODE</td><td>:</td><td>{{ $monthNames[$run->bulan] }} {{ $run->tahun }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
    <table class="identity">
        <tr>
            <td class="label">NAMA</td><td class="colon">:</td><td class="value">{{ $employeeName }}</td>
            <td class="label">GOLONGAN</td><td class="colon">:</td><td class="value">{{ $item->tingkat }} / {{ $item->jabatan }}</td>
        </tr>
        <tr>
            <td class="label">NIK</td><td class="colon">:</td><td class="value">{{ $item->nik }}</td>
            <td class="label">DEPARTEMEN</td><td class="colon">:</td><td class="value">{{ $item->departemen }}</td>
        </tr>
        <tr>
            <td class="label">TELP</td><td class="colon">:</td><td class="value">{{ $item->telepon }}</td>
            <td class="label">STATUS PERNIKAHAN</td><td class="colon">:</td><td class="value">{{ $maritalStatus }} / {{ $item->jumlah_anak }}</td>
        </tr>
    </table>
    <hr>
    <table class="payroll">
        @foreach ($rows as $row)
            @php [$number, $label, $rate, $value, $bold, $kind] = array_pad($row, 6, null); @endphp
            <tr class="{{ $kind ?? '' }}">
                <td class="{{ !empty($bold) ? 'bold' : '' }}">{{ $number }}</td>
                <td class="{{ !empty($bold) ? 'bold' : '' }}">{{ $label }}</td>
                <td>{{ $rate }}</td>
                <td class="{{ !empty($bold) ? 'bold' : '' }}">{{ $value }}</td>
            </tr>
        @endforeach
    </table>
    <table class="signature">
        <tr><td></td><td>GENERAL MANAGER,<br><br><br><br><strong><u>ERWIN SUNANTO</u><br>NIK. 1016.05.01.03</strong></td></tr>
    </table>
</body>
</html>
