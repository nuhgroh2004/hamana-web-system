@php
    $d = $r['form_data'] ?? [];
    $k = $d['karyawan'] ?? [];
    $type = $r['form_type'] ?? '';
    $fmtDate = function ($v) {
        if (! $v) return '';
        try {
            return \Carbon\Carbon::parse($v)->locale('id')->translatedFormat('j F Y');
        } catch (\Throwable) {
            return (string) $v;
        }
    };
    $isFramed = in_array($type, ['izin-dinas-dalam-kota', 'izin-dinas-luar-kota', 'form-absensi'], true);
    $approverName = trim((string) ($d['atasan_nama'] ?? ''))
        ?: trim((string) ($d['pemberi_nama'] ?? ''))
        ?: ($r['ap']['n'] ?? '');
    $noticeStatus = function ($from, $to) {
        $a = $from ? strtotime(substr((string) $from, 0, 10)) : false;
        $b = $to ? strtotime(substr((string) $to, 0, 10)) : false;

        if (! $a || ! $b) {
            return ['---', false];
        }

        $days = ($b - $a) / 86400;

        return $days >= 30 ? ['One Month Notice', false] : ['Tidak One Month Notice', true];
    };
    $inventarisList = ['ID Card', 'Kartu asuransi', 'Laptop / HP kantor', 'Kasbon lunas', 'Seragam', 'Akses sistem / absen'];
    $hasInventaris = function (array $items, string $name): bool {
        return in_array($name, $items, true);
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $r['jenis'] ?? 'Permohonan' }} - {{ $r['nama'] ?? '' }}</title>
    <style>
        @page { size: A4 portrait; margin: {{ $isFramed ? '10mm 12mm' : ($type === 'izin-cuti-atau-sakit' ? '11.64mm 13.76mm' : '12mm 14mm') }}; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.45; color: #111; margin: 0; }
        .frm { border: 1px solid #111; padding: 24px 28px; min-height: 262mm; }
        .frm.dd { position: relative; }
        .frm.dd .sg-tbl { position: absolute; right: 28px; bottom: 24px; left: 28px; width: auto; height: 150px; margin-top: 0; }
        .frm.dd .dd-approved > * { position: relative; left: 150px; }
        .frm.dd .dd-approved .ul-nm { width: 100%; white-space: nowrap; }
        .frm.dl { padding: 20px 24px; font-size: 11.5px; }
        .hd-tbl { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        .hd-tbl td { vertical-align: middle; }
        .hd-logo { width: 105px; }
        .hd-logo img { height: 52px; width: auto; }
        .tt { text-align: center; font-size: 18px; font-weight: bold; text-decoration: underline; margin: 26px 0 20px; }
        .dk .tt { font-size: 14px; margin: 16px 0 14px; }
        .dl .tt { font-size: 14px; margin: 10px 0 6px; }
        .jus { text-align: justify; margin: 0 0 14px; line-height: 1.45; }
        .dl .jus { margin: 0 0 10px; line-height: 1.4; }
        /* --- Formulir Cuti / Sakit: metrik disalin dari form aslinya --- */
        .ct-hd { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 24px; }
        .ct-hd td { padding: 0; vertical-align: middle; }
        .ct-hd .l, .ct-hd .r { width: 19.04%; }
        .ct-hd img { height: 52px; width: auto; }
        .ct-hd .t { text-align: center; font-size: 18px; font-weight: bold; line-height: 1.25; }
        .ct-cb { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 10px; }
        .ct-cb .h { width: 50%; padding: 0; }
        .ct-cb .opt { border-collapse: separate; border-spacing: 0; }
        .ct-cb .opt td { padding: 0; }
        .ct-cb .bx { width: 18px; height: 18px; border: 1.5px solid #111; border-radius: 3px; background: #fff; text-align: center; vertical-align: middle; }
        .ct-cb .bx.on { background: #111; }
        .ct-cb .bx img { width: 18px; height: 14px; }
        .ct-cb .lb { font-weight: bold; vertical-align: middle; }
        .ct-cb .opt td.lb { padding-left: 10px; }
        /* Baris: sel 30px (tinggi input asli) + baris jarak 12px. */
        .ct-rw { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .ct-rw tr td { padding: 0; vertical-align: bottom; }
        .ct-rw tr.r td { height: 23px; }
        .ct-rw tr.sp td { height: 12px; font-size: 1px; line-height: 1px; }
        .ct-rw .lb { width: 21.8%; padding-bottom: 4px; white-space: nowrap; }
        .ct-rw .cl { width: 3.49%; padding: 0 6px 4px; text-align: center; }
        .ct-rw .mid { width: 10.47%; padding: 0 6px 4px 20px; white-space: nowrap; }
        .ct-rw .v { width: 32.12%; padding-bottom: 6px; border-bottom: 1px solid #111; }
        .ct-rw2 { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .ct-rw2 td { padding: 0; vertical-align: bottom; }
        .ct-rw2 .lb { width: 19.62%; height: 26px; padding-bottom: 4px; white-space: nowrap; }
        .ct-rw2 .cl { width: 7.59%; height: 26px; padding: 0 6px 4px; text-align: center; }
        .ct-rw2 .v { padding-bottom: 6px; border-bottom: 1px solid #111; }
        .ct-ket { width: 100%; border-collapse: collapse; }
        .ct-ket td { padding: 0; vertical-align: top; }
        .ct-ket .n { width: 20px; }
        .ct-ket tr.gap td { height: 12px; font-size: 1px; line-height: 1px; }
        .ct-ket tr.gap4 td { height: 4px; font-size: 1px; line-height: 1px; }
        .ct-ta { height: 55px; padding: 2px; border-bottom: 1px solid #111; line-height: 1.5; }
        .ct-sg { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 28px; }
        .ct-sg td { padding: 0; vertical-align: top; }
        .ct-sg .l { width: 54.07%; padding-right: 56px; }
        .ct-sg .top { height: 138px; }
        .ct-sg .sig { height: 100px; text-align: center; vertical-align: middle; }
        .ct-sg .sig img { max-height: 90px; max-width: 220px; }
        .ct-sg .par { padding-top: 10px; }
        .ct-sg .tgl { padding-top: 10px; }
        .ct-sg .mt4 { margin-top: 4px; }
        .ct-sg .mt14 { margin-top: 14px; }
        .ct-cap { margin: 0; line-height: 1.6; }
        .ct-par { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .ct-par td { padding: 0; vertical-align: bottom; }
        .ct-par .br { width: 3.2%; text-align: center; padding-bottom: 4px; }
        .ct-par .nm { width: 93.6%; height: 23px; padding: 0 4px 6px; border-bottom: 1px solid #111; text-align: center; }
        .rdx { display: inline-block; width: 14px; height: 14px; border: 1.5px solid #111; border-radius: 7px; margin-right: 7px; vertical-align: middle; }
        .rdx.on { background: #111; }
        .ct-rd .rdx { width: 16px; height: 16px; border-radius: 8px; margin-right: 6px; vertical-align: -3px; }
        .rw-tbl { width: 100%; border-collapse: collapse; margin-bottom: 0; }
        .rw-tbl td { height: 36px; padding: 0 2px; vertical-align: bottom; }
        .rw-tbl.sp td { height: 42px; }
        .rw-tbl.sp .rw-lb,
        .rw-tbl.sp .rw-cl,
        .rw-tbl.sp .rw-mid { padding-bottom: 4px; }
        .rw-lb { width: 150px; white-space: nowrap; padding-bottom: 4px; }
        .rw-lb.wr { white-space: normal; line-height: 1.3; }
        .rw-cl { width: 12px; text-align: center; padding-bottom: 4px; }
        .rw-v { height: 30px; border-bottom: 1px solid #111; padding: 2px 4px; }
        .rw-v.dot { border-bottom-style: dotted; }
        .rw-mid { width: 60px; text-align: center; padding: 0 6px 4px; white-space: nowrap; }
        .rd-line { margin: 14px 0 0; font-size: 13px; }
        .rd-item { display: inline-block; margin-right: 24px; }
        .kt { margin: 22px 0 8px; }
        .ib { border: 1px solid #111; padding: 6px 14px; margin-bottom: 14px; }
        .ib p { margin: 0 0 4px; font-weight: bold; font-size: 13px; }
        .ib-opt { margin: 10px 0 10px 24px; font-size: 13px; }
        .tb { width: 100%; border-collapse: collapse; margin: 6px 0 10px; font-size: 11px; table-layout: fixed; }
        .tb th, .tb td { border: 1px solid #111; padding: 4px 5px; vertical-align: middle; height: 26px; }
        .tb th { background: #fff; font-weight: bold; text-align: center; line-height: 1.3; }
        .tb td.n { text-align: center; }
        .kv { margin: 12px 0 14px; font-size: 11px; }
        .kbox { display: inline-block; width: 150px; height: 24px; line-height: 22px; border: 1px solid #111; padding: 0 6px; font-size: 11px; vertical-align: middle; }
        .ln2 { display: inline-block; min-width: 140px; border-bottom: 1px dotted #111; padding: 0 4px; }
        .kt2 { border: 1px solid #111; padding: 8px 14px; font-size: 10px; line-height: 1.5; }
        .kt2 ul { margin: 4px 0 0; padding-left: 16px; }
        .kt2 li { margin: 2px 0; text-align: justify; }
        .rk-hd { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .rk-hd td { padding: 0; }
        .rk-hd img { height: 52px; width: auto; }
        .rk-ttl { text-align: center; font-size: 16px; font-weight: bold; margin: 6px 0 16px; }
        .rk .sh { font-size: 10px; font-weight: bold; letter-spacing: 0.4px; margin: 11px 0 5px; padding-bottom: 3px; border-bottom: 1px solid #b8c0c8; text-transform: uppercase; }
        .rk-r { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 2px; }
        .rk-r td { padding: 0 2px 3px; vertical-align: bottom; height: 21px; font-size: 11px; }
        .rk-r .l { width: 100px; white-space: nowrap; }
        .rk-r .l.sm { width: 80px; }
        .rk-r .c { width: 10px; text-align: center; }
        .rk-r .v { border-bottom: 1px solid #111; padding: 1px 4px 3px; overflow-wrap: break-word; }
        .rk-r .v.top { height: auto; min-height: 38px; white-space: pre-wrap; }
        .rk-g2 { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .rk-g2 > tbody > tr > td { width: 50%; vertical-align: top; padding: 0 10px 0 0; }
        .rk-g2 > tbody > tr > td + td { padding: 0 0 0 10px; }
        .rk .inv { margin: 2px 0; }
        .rk .inv span { display: inline-block; width: 32%; font-size: 11px; margin: 1px 0; white-space: nowrap; }
        .rk .ck { display: inline-block; width: 10px; height: 10px; border: 1.2px solid #111; border-radius: 1px; vertical-align: -1px; margin-right: 4px; }
        .rk .ck.on { background: #111; }
        .rk .ck img { display: block; width: 10px; height: 8px; }
        .rk .stmt { margin: 12px 0; font-size: 11px; line-height: 1.5; text-align: justify; }
        .rk .sg3 { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 10px; }
        .rk .sg3 > tbody > tr > td { width: 33.33%; vertical-align: top; padding: 0 8px; text-align: center; }
        .rk .sg3 .capline { margin: 0 0 4px; font-weight: bold; font-size: 11px; line-height: 1.3; text-align: left; }
        .rk .sg3 .sigbox { height: 54px; text-align: center; }
        .rk .sg3 .sigbox img { max-height: 50px; max-width: 140px; }
        .rk .sg3 .nm { width: 94%; margin: 2px auto 0; border-bottom: 1px solid #111; min-height: 16px; padding: 1px 3px; font-size: 11px; }
        .rk .sg3 .dt { margin-top: 5px; font-size: 10.5px; }
        .no { text-align: center; margin: 0 0 12px; }
        .no .ln2 { width: 190px; text-align: left; }
        .nj-wrap { width: 64%; margin: 0 auto 9px; }
        .sh { font-weight: bold; text-decoration: underline; margin: 10px 0 6px; }
        .tg { text-align: left; margin: 6px 0 2px; }
        .sg-tbl { width: 100%; border-collapse: collapse; margin-top: 28px; }
        .sg-tbl td { width: 50%; text-align: center; vertical-align: top; padding: 0 14px; }
        .cap { margin: 0 0 4px; line-height: 1.4; }
        .cap-left { text-align: left; margin: 0 0 4px; }
        .sig-box { height: 100px; text-align: center; }
        .sig-box img { max-height: 90px; max-width: 180px; }
        .par-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 10px; }
        .par-tbl td { padding: 0 2px; vertical-align: bottom; }
        .par-br { width: 10px; text-align: center; padding-bottom: 4px; }
        .par-nm { height: 30px; border-bottom: 1px solid #111; text-align: center; padding: 2px 4px; }
        .kk-par .par-br { width: 5%; }
        .kk-par .par-nm { width: 90%; white-space: nowrap; }
        .dl .par-br { width: 5%; }
        .dl .par-nm { width: 90%; white-space: nowrap; }
        .ul-nm { width: 72%; margin: 4px auto 0; border-bottom: 1px dotted #111; text-align: center; padding: 2px; min-height: 20px; }
        .sub-rw td { height: 44px; padding: 0 2px 10px; font-size: 13px; vertical-align: bottom; }
        .sub-rw .rw-lb,
        .sub-rw .rw-cl { padding-bottom: 4px; }
        .nj .rw-tbl td { height: 33px; padding: 0 2px; }
        .nj .rw-tbl .rw-lb,
        .nj .rw-tbl .rw-cl { padding-bottom: 4px; }
    </style>
</head>
<body>
@if ($isFramed)<div class="frm dk {{ $type === 'izin-dinas-luar-kota' ? 'dl' : '' }} {{ $type === 'izin-dinas-dalam-kota' ? 'dd' : '' }}">@endif

@if ($type === 'izin-cuti-atau-sakit')
    @php
        $jenis = is_array($d['jenis'] ?? null) ? implode(', ', $d['jenis']) : ($d['jenis'] ?? '');
        $tampilDokter = ($d['keperluan'] ?? '') === 'Sakit' || ! empty($d['surat']);
        $tampilLain = ($d['keperluan'] ?? '') === 'Lainnya' || ! empty($d['keterangan_lain']);
        $cbFullday = str_contains($jenis, 'Cuti Fullday');
        $cbHalfday = str_contains($jenis, 'Cuti Halfday');
    @endphp
    <table class="ct-hd">
        <tr>
            <td class="l">@if($logo)<img src="{{ $logo }}" alt="Logo">@endif</td>
            <td class="t">FORMULIR PERMINTAAN CUTI / SAKIT</td>
            <td class="r"></td>
        </tr>
    </table>

    <table class="ct-cb">
        <tr>
            <td class="h">
                <table class="opt"><tr>
                    <td class="bx {{ $cbFullday ? 'on' : '' }}"><img src="{{ $check }}" alt=""></td>
                    <td class="lb">Cuti Fullday</td>
                </tr></table>
            </td>
            <td class="h">
                <table class="opt"><tr>
                    <td class="bx {{ $cbHalfday ? 'on' : '' }}"><img src="{{ $check }}" alt=""></td>
                    <td class="lb">Cuti Halfday</td>
                </tr></table>
            </td>
        </tr>
    </table>

    <table class="ct-rw">
        <tr class="r">
            <td class="lb">Tanggal Cuti / Sakit</td><td class="cl">:</td>
            <td class="v">{{ $fmtDate($d['tgl_mulai'] ?? null) }}</td>
            <td class="mid">Sampai</td>
            <td class="v">{{ $fmtDate($d['tgl_sampai'] ?? null) }}</td>
        </tr>
        <tr class="sp"><td colspan="5"></td></tr>
        <tr class="r">
            <td class="lb">Waktu</td><td class="cl">:</td>
            <td class="v">{{ $d['waktu_mulai'] ?? '' }}</td>
            <td class="mid">Sampai</td>
            <td class="v">{{ $d['waktu_sampai'] ?? '' }}</td>
        </tr>
        <tr class="sp"><td colspan="5"></td></tr>
        <tr class="r"><td class="lb">Tanggal Kembali Kerja</td><td class="cl">:</td><td class="v" colspan="3">{{ $fmtDate($d['tgl_kembali'] ?? null) }}</td></tr>
        <tr class="sp"><td colspan="5"></td></tr>
        <tr class="r"><td class="lb">Waktu</td><td class="cl">:</td><td class="v" colspan="3">{{ $d['waktu_kembali'] ?? '' }}</td></tr>
        <tr class="sp"><td colspan="5"></td></tr>
        <tr class="r"><td class="lb">Untuk Keperluan</td><td class="cl">:</td><td class="v" colspan="3">{{ $d['keperluan'] ?? '' }}</td></tr>
        @if ($tampilLain)
            <tr class="sp"><td colspan="5"></td></tr>
            <tr class="r"><td class="lb">Keterangan</td><td class="cl">:</td><td class="v" colspan="3">{{ $d['keterangan_lain'] ?? '' }}</td></tr>
        @endif
    </table>

    @if ($tampilDokter)
        <div class="rd-line ct-rd">
            <span class="rd-item"><span class="rdx {{ ($d['surat'] ?? '') === 'Sertakan surat dokter' ? 'on' : '' }}"></span>Sertakan surat dokter</span>
            <span class="rd-item"><span class="rdx {{ ($d['surat'] ?? '') === 'Surat dokter menyusul' ? 'on' : '' }}"></span>Surat dokter menyusul</span>
        </div>
    @endif

    <p class="kt">Keterangan</p>
    <table class="ct-ket">
        <tr>
            <td class="n">1.</td>
            <td>Selama menjalankan cuti / sakit saya beralamat di :</td>
        </tr>
        <tr class="gap4"><td colspan="2"></td></tr>
        <tr>
            <td></td>
            <td><div class="ct-ta">{{ $d['alamat'] ?? '' }}</div></td>
        </tr>
        <tr class="gap"><td colspan="2"></td></tr>
        <tr>
            <td class="n">2.</td>
            <td>Apabila dalam 5 (lima) hari sejak tanggal tersebut saya tidak kembali tanpa pemberitahuan dan alasan yang kuat, maka saya dianggap telah mengundurkan diri dari perusahaan.</td>
        </tr>
    </table>

    <table class="ct-sg">
        <tr>
            <td class="l top"><p class="ct-cap">Diketahui / disetujui :<br>Kepala Unit / Bagian</p></td>
            <td class="top">
                <table class="ct-rw2 mt4"><tr><td class="lb">Nama</td><td class="cl">:</td><td class="v">{{ $k['nama'] ?? $r['nama'] ?? '' }}</td></tr></table>
                <table class="ct-rw2 mt14"><tr><td class="lb">Bagian</td><td class="cl">:</td><td class="v">{{ $k['bagian'] ?? $d['bagian'] ?? '' }}</td></tr></table>
                <table class="ct-rw2 mt14"><tr><td class="lb">NIK</td><td class="cl">:</td><td class="v">{{ $k['nik'] ?? $r['nik'] ?? '' }}</td></tr></table>
            </td>
        </tr>
        <tr>
            <td class="l sig">@if (! empty($r['signature_approver']))<img src="{{ $r['signature_approver'] }}" alt="TTD">@endif</td>
            <td class="sig">@if (! empty($r['signature_applicant']))<img src="{{ $r['signature_applicant'] }}" alt="TTD">@endif</td>
        </tr>
        <tr>
            <td class="l par">
                <table class="ct-par"><tr><td class="br">(</td><td class="nm">{{ $approverName }}</td><td class="br">)</td></tr></table>
            </td>
            <td class="par">
                <table class="ct-par"><tr><td class="br">(</td><td class="nm">{{ $d['nama_jelas'] ?? $r['nama'] ?? '' }}</td><td class="br">)</td></tr></table>
            </td>
        </tr>
        <tr>
            <td class="l tgl">
                <table class="ct-rw2"><tr><td class="lb">Tanggal</td><td class="cl">:</td><td class="v">{{ $fmtDate($d['atasan_tanggal'] ?? null) }}</td></tr></table>
            </td>
            <td class="tgl">
                <table class="ct-rw2"><tr><td class="lb">Tanggal</td><td class="cl">:</td><td class="v">{{ $fmtDate($d['tanggal_ttd'] ?? $r['tgl'] ?? null) }}</td></tr></table>
            </td>
        </tr>
    </table>

@elseif ($type === 'izin-keluar-kantor')
    <table class="hd-tbl"><tr><td class="hd-logo">@if($logo)<img src="{{ $logo }}" alt="Logo">@endif</td><td></td></tr></table>
    <div class="tt">SURAT IZIN KELUAR KANTOR</div>
    <p class="jus">Yang bertanda tangan di bawah ini, dengan ini memberikan izin kepada tersebut karyawan yang namanya tertera di bawah ini untuk izin keluar kantor pada jam kerja:</p>
    <table class="rw-tbl sp">
        <tr><td class="rw-lb" style="width:150px">Nama Karyawan</td><td class="rw-cl">:</td><td class="rw-v">{{ $r['nama'] ?? '' }}</td></tr>
        <tr><td class="rw-lb" style="width:150px">Jabatan</td><td class="rw-cl">:</td><td class="rw-v">{{ $r['jabatan'] ?? '' }}</td></tr>
        <tr><td class="rw-lb" style="width:150px">Hari/Tanggal</td><td class="rw-cl">:</td><td class="rw-v">{{ $fmtDate($d['tanggal'] ?? null) }}</td></tr>
    </table>
    <table class="rw-tbl sp">
        <tr>
            <td class="rw-lb" style="width:150px">Jam Keluar /Masuk</td><td class="rw-cl">:</td>
            <td class="rw-v">{{ $d['jam_keluar'] ?? '' }}</td>
            <td class="rw-mid" style="width:20px">/</td>
            <td class="rw-v">{{ $d['jam_masuk'] ?? '' }}</td>
        </tr>
    </table>
    <table class="rw-tbl sp">
        <tr><td class="rw-lb" style="width:150px">Tujuan</td><td class="rw-cl">:</td><td class="rw-v">{{ $d['tujuan'] ?? '' }}</td></tr>
        <tr><td class="rw-lb wr">Kendaraan yang Digunakan</td><td class="rw-cl">:</td><td class="rw-v">{{ $d['kendaraan'] ?? '' }}</td></tr>
    </table>
    <table class="sg-tbl" style="margin-top:36px">
        <tr>
            <td>
                <p class="cap">Karyawan,</p>
                <div class="sig-box">@if (! empty($r['signature_applicant']))<img src="{{ $r['signature_applicant'] }}" alt="TTD">@endif</div>
                <table class="par-tbl kk-par"><tr><td class="par-br">(</td><td class="par-nm">{{ $d['nama_jelas'] ?? $r['nama'] ?? '' }}</td><td class="par-br">)</td></tr></table>
                <p class="cap" style="margin-top:6px">Pemohon Izin</p>
            </td>
            <td>
                <p class="cap">Atasan Langsung,</p>
                <div class="sig-box">@if (! empty($r['signature_approver']))<img src="{{ $r['signature_approver'] }}" alt="TTD">@endif</div>
                <table class="par-tbl kk-par"><tr><td class="par-br">(</td><td class="par-nm">{{ $approverName }}</td><td class="par-br">)</td></tr></table>
                <p class="cap" style="margin-top:6px">Pemberi Izin</p>
            </td>
        </tr>
    </table>

@elseif ($type === 'izin-dinas-dalam-kota')
    @php $baris = is_array($d['baris'] ?? null) ? $d['baris'] : []; @endphp
    <table class="hd-tbl"><tr><td class="hd-logo">@if($logo)<img src="{{ $logo }}" alt="Logo">@endif</td><td></td></tr></table>
    <div class="tt">FORM IZIN DINAS DALAM KOTA</div>
    <div class="ib">
        <table class="rw-tbl">
            <tr><td class="rw-lb" style="width:66px">Nama</td><td class="rw-cl">:</td><td class="rw-v dot">{{ $k['nama'] ?? $r['nama'] ?? '' }}</td></tr>
            <tr><td class="rw-lb" style="width:66px">NPK</td><td class="rw-cl">:</td><td class="rw-v dot">{{ $k['npk'] ?? $r['nik'] ?? '' }}</td></tr>
            <tr><td class="rw-lb" style="width:66px">Jabatan</td><td class="rw-cl">:</td><td class="rw-v dot">{{ $k['jabatan'] ?? $r['jabatan'] ?? '' }}</td></tr>
            <tr><td class="rw-lb" style="width:66px">Dept/ Bag</td><td class="rw-cl">:</td><td class="rw-v dot">{{ $k['dept'] ?? '' }}</td></tr>
        </table>
    </div>
    <table class="tb">
        <thead>
            <tr>
                <th style="width:16%">Hari/<br>Tanggal</th>
                <th style="width:10%">Dari<br>Jam</th>
                <th style="width:10%">Selesai<br>Jam</th>
                <th>Tujuan</th>
                <th style="width:15%">Langsung dr<br>Rumah (Ya/ Tdk)</th>
                <th style="width:15%">Kembali ke<br>Kantor ( Ya/ Tdk )</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < max(5, count($baris)); $i++)
                @php $b = $baris[$i] ?? []; @endphp
                <tr>
                    <td>{{ $fmtDate($b['tanggal'] ?? null) }}</td>
                    <td>{{ $b['dari'] ?? '' }}</td>
                    <td>{{ $b['selesai'] ?? '' }}</td>
                    <td>{{ $b['tujuan'] ?? '' }}</td>
                    <td>{{ $b['langsung'] ?? '' }}</td>
                    <td>{{ $b['kembali'] ?? '' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>
    <p class="kv"><b>Kendaraan yang digunakan :</b> <span class="kbox">{{ $d['kendaraan'] ?? '' }}</span> <i style="font-size:10px;color:#555">(pilih salah satu)</i></p>
    <div class="kt2">
        <b>Keterangan :</b>
        <ul>
            <li>Untuk tugas rutin atau tugas luar kota &gt; 3 kali dalam seminggu, maka formulir harus diserahkan ke Departemen HRD pada hari terakhir ybs bertugas di minggu tersebut.</li>
            <li>Untuk tugas-tugas luar insidental, formulir harus diserahkan pada hari itu juga/keesokan harinya.</li>
            <li>Formulir tugas luar dianggap tidak sah apabila tidak ada persetujuan dari atasan langsung/ pemberi tugas</li>
        </ul>
    </div>
    <table class="sg-tbl">
        <tr>
            <td>
                <p class="cap-left" style="font-size:13px">Dibuat oleh,</p>
                <div class="sig-box">@if (! empty($r['signature_applicant']))<img src="{{ $r['signature_applicant'] }}" alt="TTD">@endif</div>
                <div class="ul-nm" style="margin:2px 0 0;text-align:left">{{ $d['nama_jelas'] ?? $r['nama'] ?? '' }}</div>
            </td>
            <td class="dd-approved">
                <p class="cap-left" style="font-size:13px">Disetujui oleh,</p>
                <div class="sig-box">@if (! empty($r['signature_approver']))<img src="{{ $r['signature_approver'] }}" alt="TTD">@endif</div>
                <div class="ul-nm" style="margin:2px 0 0;text-align:left">{{ $approverName }}</div>
            </td>
        </tr>
    </table>

@elseif ($type === 'izin-dinas-luar-kota')
    @php
        $itinerary = is_array($d['itinerary'] ?? null) ? $d['itinerary'] : [];
        $transportasi = is_array($d['transportasi'] ?? null) ? $d['transportasi'] : [];
        $lokasi = is_array($d['lokasi'] ?? null) ? $d['lokasi'] : [];
    @endphp
    <table class="hd-tbl" style="margin-bottom:4px"><tr><td class="hd-logo">@if($logo)<img src="{{ $logo }}" alt="Logo">@endif</td><td></td></tr></table>
    <div class="tt">SURAT PERINTAH TUGAS</div>
    <p class="no"><b>NO :</b> <span class="ln2">{{ $d['nomor'] ?? '' }}</span></p>
    <p class="jus">Kami yang bertanda tangan di bawah ini, Direksi/General Manager/Kepala Departemen/Product Manager/Kepala Bagian/Area Manager PT. Hamana Works Indonesia, menerangkan bahwa :</p>
    <div class="nj-wrap">
        <table class="rw-tbl" style="margin-bottom:4px">
            <tr><td class="rw-lb" style="width:60px">Nama</td><td class="rw-cl">:</td><td class="rw-v dot">{{ $r['nama'] ?? '' }}</td></tr>
            <tr><td class="rw-lb" style="width:60px">Jabatan</td><td class="rw-cl">:</td><td class="rw-v dot">{{ $r['jabatan'] ?? '' }}</td></tr>
        </table>
    </div>
    <p class="jus">Untuk melaksanakan Tugas Perjalanan Dinas Dalam Negeri/Luar Negeri</p>
    <p class="sh">Detail Acara (Itinerary):</p>
    <table class="tb">
        <thead><tr><th style="width:6%">No.</th><th>Tempat yang dikunjungi</th><th style="width:28%">Hari, Tanggal dan Waktu keberangkatan</th><th>Keperluan</th></tr></thead>
        <tbody>
            @for ($i = 0; $i < max(3, count($itinerary)); $i++)
                @php $it = $itinerary[$i] ?? []; @endphp
                <tr>
                    <td class="n">{{ $i + 1 }}</td>
                    <td>{{ $it['tempat'] ?? '' }}</td>
                    <td>{{ $fmtDate($it['tanggal'] ?? null) }}{{ ! empty($it['jam']) ? ', '.$it['jam'] : '' }}</td>
                    <td>{{ $it['keperluan'] ?? '' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>
    <p class="jus" style="margin-top:8px">Demikian Surat Perintah Tugas ini dibuat untuk dipergunakan sebagaimana mestinya.<br>Atas perhatian dan kerjasamanya, kami mengucapkan terima kasih.</p>
    <p class="tg">Tegal, <span class="ln2">{{ $fmtDate($d['tanggal'] ?? $r['tgl'] ?? null) }}</span></p>
    <table class="sg-tbl" style="margin-top:4px">
        <tr>
            <td>
                <p class="cap">Pemberi Tugas,</p>
                <div class="sig-box" style="height:68px">@if (! empty($r['signature_approver']))<img src="{{ $r['signature_approver'] }}" alt="TTD" style="max-height:66px">@endif</div>
                <table class="par-tbl"><tr><td class="par-br">(</td><td class="par-nm">{{ trim((string) ($d['pemberi_nama'] ?? '')) ?: $approverName }}</td><td class="par-br">)</td></tr></table>
            </td>
            <td>
                <p class="cap">Penerima Tugas,</p>
                <div class="sig-box" style="height:68px">@if (! empty($r['signature_applicant']))<img src="{{ $r['signature_applicant'] }}" alt="TTD" style="max-height:66px">@endif</div>
                <table class="par-tbl"><tr><td class="par-br">(</td><td class="par-nm">{{ $d['penerima_nama'] ?? $r['nama'] ?? '' }}</td><td class="par-br">)</td></tr></table>
            </td>
        </tr>
    </table>
    <p class="sh">Detail Transportasi:</p>
    <table class="tb">
        <thead><tr><th style="width:6%">No.</th><th>Transportasi</th><th>Pergi</th><th>Pulang</th></tr></thead>
        <tbody>
            @for ($i = 0; $i < max(2, count($transportasi)); $i++)
                @php $tp = $transportasi[$i] ?? []; @endphp
                <tr><td class="n">{{ $i + 1 }}</td><td>{{ $tp['transportasi'] ?? '' }}</td><td>{{ $tp['pergi'] ?? '' }}</td><td>{{ $tp['pulang'] ?? '' }}</td></tr>
            @endfor
        </tbody>
    </table>
    <table class="tb" style="margin-top:8px">
        <thead><tr><th style="width:6%">No.</th><th>Lokasi</th><th>Estimasi Jarak</th><th>Total Jarak Tempuh</th></tr></thead>
        <tbody>
            @for ($i = 0; $i < max(2, count($lokasi)); $i++)
                @php $lk = $lokasi[$i] ?? []; @endphp
                <tr><td class="n">{{ $i + 1 }}</td><td>{{ $lk['lokasi'] ?? '' }}</td><td>{{ $lk['estimasi_jarak'] ?? '' }}</td><td>{{ $lk['total_jarak'] ?? '' }}</td></tr>
            @endfor
        </tbody>
    </table>

@elseif ($type === 'permohonan-resign')
    @php
        $inventaris = is_array($d['inventaris'] ?? null) ? $d['inventaris'] : [];
        $notice = $noticeStatus($d['tgl_pengajuan'] ?? null, $d['tgl_efektif'] ?? null);
        $empNama = $d['nama'] ?? $k['nama'] ?? $r['nama'] ?? '';
        $empNik = $d['nik'] ?? $k['nik'] ?? $r['nik'] ?? '';
        $empJabatan = $d['jabatan'] ?? $r['jabatan'] ?? '';
        $atasNama = trim((string) ($d['nama_atasan'] ?? '')) ?: $approverName;
        $hrdNama = trim((string) ($d['nama_hrd'] ?? '')) ?: trim((string) ($r['hrd']['n'] ?? ''));
    @endphp
    <div class="rk">
        <table class="rk-hd"><tr><td>@if ($logo)<img src="{{ $logo }}" alt="Logo">@endif</td></tr></table>
        <div class="rk-ttl">FORMULIR PENGAJUAN RESIGN</div>

        <div class="sh">DATA KARYAWAN</div>
        <table class="rk-g2"><tr>
            <td>
                <table class="rk-r">
                    <tr><td class="l">Nama</td><td class="c">:</td><td class="v">{{ $empNama }}</td></tr>
                    <tr><td class="l">NIK</td><td class="c">:</td><td class="v">{{ $empNik }}</td></tr>
                    <tr><td class="l">Jabatan</td><td class="c">:</td><td class="v">{{ $empJabatan }}</td></tr>
                    <tr><td class="l">Tanggal Masuk</td><td class="c">:</td><td class="v">{{ $fmtDate($d['tanggal_masuk'] ?? null) }}</td></tr>
                </table>
            </td>
            <td>
                <table class="rk-r">
                    <tr><td class="l">Departemen</td><td class="c">:</td><td class="v">{{ $d['departemen'] ?? '' }}</td></tr>
                    <tr><td class="l">Divisi</td><td class="c">:</td><td class="v">{{ $d['divisi'] ?? '' }}</td></tr>
                    <tr><td class="l">No. HP</td><td class="c">:</td><td class="v">{{ $d['no_hp'] ?? '' }}</td></tr>
                    <tr><td class="l">Email</td><td class="c">:</td><td class="v">{{ $d['email'] ?? '' }}</td></tr>
                </table>
            </td>
        </tr></table>

        <div class="sh">PENGUNDURAN DIRI</div>
        <table class="rk-g2"><tr>
            <td>
                <table class="rk-r"><tr><td class="l sm">Tgl. Pengajuan</td><td class="c">:</td><td class="v">{{ $fmtDate($d['tgl_pengajuan'] ?? null) }}</td></tr></table>
            </td>
            <td>
                <table class="rk-r"><tr><td class="l sm">Tgl. Efektif</td><td class="c">:</td><td class="v">{{ $fmtDate($d['tgl_efektif'] ?? null) }}</td></tr></table>
            </td>
        </tr></table>
        <table class="rk-r">
            <tr><td class="l">Status</td><td class="c">:</td><td class="v" @if ($notice[1]) style="color:#e02424;font-weight:bold" @endif>{{ $notice[0] }}</td></tr>
            <tr><td class="l">Alasan</td><td class="c">:</td><td class="v">{{ $d['alasan'] ?? '' }}</td></tr>
            <tr><td class="l">Keterangan</td><td class="c">:</td><td class="v top">{{ $d['keterangan'] ?? '' }}</td></tr>
        </table>

        <div class="sh">SERAH TERIMA INVENTARIS</div>
        <div class="inv">
            @foreach ($inventarisList as $inv)
                @php $on = $hasInventaris($inventaris, $inv); @endphp
                <span><span class="ck {{ $on ? 'on' : '' }}">@if ($on)<img src="{{ $check }}" alt="">@endif</span>{{ $inv }}</span>
            @endforeach
        </div>
        <p class="stmt">Pengunduran diri ini saya ajukan atas kemauan sendiri, paling lambat 30 hari sebelum tanggal efektif. Saya akan menyelesaikan serah terima pekerjaan dan menjaga kerahasiaan data perusahaan.</p>

        <table class="sg3"><tr>
            <td>
                <p class="capline">Pemohon</p>
                <div class="sigbox">@if (! empty($r['signature_applicant']))<img src="{{ $r['signature_applicant'] }}" alt="TTD">@endif</div>
                <div class="nm">{{ $d['nama_pemohon'] ?? $empNama }}</div>
                <div class="dt">{{ $fmtDate($d['tgl_ttd_pemohon'] ?? null) }}</div>
            </td>
            <td>
                <p class="capline">Atasan / Kepala Unit</p>
                <div class="sigbox">@if (! empty($r['signature_approver']))<img src="{{ $r['signature_approver'] }}" alt="TTD">@endif</div>
                <div class="nm">{{ $atasNama }}</div>
                <div class="dt">{{ $fmtDate($d['tgl_ttd_atasan'] ?? null) }}</div>
            </td>
            <td>
                <p class="capline">HRD</p>
                <div class="sigbox"></div>
                <div class="nm">{{ $hrdNama }}</div>
                <div class="dt">{{ $fmtDate($d['tgl_ttd_hrd'] ?? null) }}</div>
            </td>
        </tr></table>
    </div>

@elseif ($type === 'permohonan-tidak-memperpanjang-kontrak')
    @php
        $inventaris = is_array($d['inventaris'] ?? null) ? $d['inventaris'] : [];
        $notice = $noticeStatus($d['tgl_surat'] ?? null, $d['hari_terakhir'] ?? null);
        $empNama = $d['nama'] ?? $k['nama'] ?? $r['nama'] ?? '';
        $empNik = $d['nik'] ?? $k['nik'] ?? $r['nik'] ?? '';
        $empJabatan = $d['jabatan'] ?? $r['jabatan'] ?? '';
        $atasNama = trim((string) ($d['nama_atasan'] ?? '')) ?: $approverName;
        $hrdNama = trim((string) ($d['nama_hrd'] ?? '')) ?: trim((string) ($r['hrd']['n'] ?? ''));
    @endphp
    <div class="rk">
        <table class="rk-hd"><tr><td>@if ($logo)<img src="{{ $logo }}" alt="Logo">@endif</td></tr></table>
        <div class="rk-ttl">PEMBERITAHUAN TIDAK MEMPERPANJANG KONTRAK</div>

        <div class="sh">DATA KARYAWAN</div>
        <table class="rk-g2"><tr>
            <td>
                <table class="rk-r">
                    <tr><td class="l">Nama</td><td class="c">:</td><td class="v">{{ $empNama }}</td></tr>
                    <tr><td class="l">NIK</td><td class="c">:</td><td class="v">{{ $empNik }}</td></tr>
                    <tr><td class="l">Jabatan</td><td class="c">:</td><td class="v">{{ $empJabatan }}</td></tr>
                    <tr><td class="l">Tanggal Masuk</td><td class="c">:</td><td class="v">{{ $fmtDate($d['tanggal_masuk'] ?? null) }}</td></tr>
                </table>
            </td>
            <td>
                <table class="rk-r">
                    <tr><td class="l">Departemen</td><td class="c">:</td><td class="v">{{ $d['departemen'] ?? '' }}</td></tr>
                    <tr><td class="l">Divisi</td><td class="c">:</td><td class="v">{{ $d['divisi'] ?? '' }}</td></tr>
                    <tr><td class="l">No. HP</td><td class="c">:</td><td class="v">{{ $d['no_hp'] ?? '' }}</td></tr>
                    <tr><td class="l">Email</td><td class="c">:</td><td class="v">{{ $d['email'] ?? '' }}</td></tr>
                </table>
            </td>
        </tr></table>

        <div class="sh">INFORMASI KONTRAK</div>
        <table class="rk-g2"><tr>
            <td>
                <table class="rk-r">
                    <tr><td class="l sm">Mulai Kontrak</td><td class="c">:</td><td class="v">{{ $fmtDate($d['mulai_kontrak'] ?? $d['tanggal_masuk'] ?? null) }}</td></tr>
                    <tr><td class="l sm">Tgl. Pengajuan</td><td class="c">:</td><td class="v">{{ $fmtDate($d['tgl_surat'] ?? null) }}</td></tr>
                </table>
            </td>
            <td>
                <table class="rk-r">
                    <tr><td class="l sm">Akhir Kontrak</td><td class="c">:</td><td class="v">{{ $fmtDate($d['akhir_kontrak'] ?? null) }}</td></tr>
                    <tr><td class="l sm">Tgl. Efektif</td><td class="c">:</td><td class="v">{{ $fmtDate($d['hari_terakhir'] ?? null) }}</td></tr>
                </table>
            </td>
        </tr></table>
        <table class="rk-r">
            <tr><td class="l">Status</td><td class="c">:</td><td class="v" @if ($notice[1]) style="color:#e02424;font-weight:bold" @endif>{{ $notice[0] }}</td></tr>
            <tr><td class="l">Alasan</td><td class="c">:</td><td class="v">{{ $d['alasan'] ?? '' }}</td></tr>
            <tr><td class="l">Keterangan</td><td class="c">:</td><td class="v top">{{ $d['keterangan'] ?? '' }}</td></tr>
        </table>

        <div class="sh">SERAH TERIMA INVENTARIS</div>
        <div class="inv">
            @foreach ($inventarisList as $inv)
                @php $on = $hasInventaris($inventaris, $inv); @endphp
                <span><span class="ck {{ $on ? 'on' : '' }}">@if ($on)<img src="{{ $check }}" alt="">@endif</span>{{ $inv }}</span>
            @endforeach
        </div>
        <p class="stmt">Dengan ini perusahaan memberitahukan bahwa kontrak kerja Saudara tidak akan diperpanjang setelah berakhir pada tanggal di atas. Saudara diminta menyelesaikan serah terima pekerjaan dan mengembalikan inventaris perusahaan sebelum hari terakhir bekerja. Hak-hak Saudara akan diselesaikan sesuai ketentuan yang berlaku.</p>

        <table class="sg3"><tr>
            <td>
                <p class="capline">HRD</p>
                <div class="sigbox"></div>
                <div class="nm">{{ $hrdNama }}</div>
                <div class="dt">{{ $fmtDate($d['tgl_ttd_hrd'] ?? null) }}</div>
            </td>
            <td>
                <p class="capline">Atasan / Kepala Unit</p>
                <div class="sigbox">@if (! empty($r['signature_approver']))<img src="{{ $r['signature_approver'] }}" alt="TTD">@endif</div>
                <div class="nm">{{ $atasNama }}</div>
                <div class="dt">{{ $fmtDate($d['tgl_ttd_atasan'] ?? null) }}</div>
            </td>
            <td>
                <p class="capline">Karyawan (mengetahui)</p>
                <div class="sigbox">@if (! empty($r['signature_applicant']))<img src="{{ $r['signature_applicant'] }}" alt="TTD">@endif</div>
                <div class="nm">{{ $d['nama_karyawan'] ?? $empNama }}</div>
                <div class="dt">{{ $fmtDate($d['tgl_ttd_karyawan'] ?? null) }}</div>
            </td>
        </tr></table>
    </div>

@elseif ($type === 'form-absensi')
    @php $jenis = $d['jenis'] ?? ''; @endphp
    <div style="margin-bottom:18px">
        @if($logo)<div style="margin-bottom:4px"><img src="{{ $logo }}" alt="Logo" style="height:48px;width:auto"></div>@endif
        <div style="text-align:center;font-size:22px;font-weight:normal">FORM ABSENSI</div>
    </div>
    <div class="ib" style="margin-bottom:20px">
        <p>PILIH SALAH SATU BILA :</p>
        <div class="ib-opt"><span class="rdx {{ $jenis === 'cuti_haid' ? 'on' : '' }}"></span>1. CUTI HAID (KHUSUS KARYAWATI)</div>
        <div class="ib-opt"><span class="rdx {{ $jenis === 'mesin_error' ? 'on' : '' }}"></span>2. MESIN ABSENSI ERROR</div>
        <div class="ib-opt"><span class="rdx {{ $jenis === 'lupa_absen' ? 'on' : '' }}"></span>3. TIDAK ABSEN / LUPA ABSEN</div>
    </div>
    <table class="rw-tbl">
        <tr><td class="rw-lb" style="width:72px">NAMA</td><td class="rw-cl" style="text-align:left">:</td><td class="rw-v dot">{{ $r['nama'] ?? '' }}</td></tr>
        <tr><td class="rw-lb" style="width:72px">DIVISI</td><td class="rw-cl" style="text-align:left">:</td><td class="rw-v dot">{{ $d['divisi'] ?? '' }}</td></tr>
        <tr><td class="rw-lb" style="width:72px">POSISI</td><td class="rw-cl" style="text-align:left">:</td><td class="rw-v dot">{{ $d['posisi'] ?? '' }}</td></tr>
        <tr><td class="rw-lb" style="width:72px">TANGGAL</td><td class="rw-cl" style="text-align:left">:</td><td class="rw-v dot">{{ $fmtDate($d['tanggal'] ?? null) }}</td></tr>
        <tr><td class="rw-lb" style="width:72px">JAM</td><td class="rw-cl" style="text-align:left">:</td><td class="rw-v dot">{{ $d['jam'] ?? '' }}</td></tr>
        <tr><td class="rw-lb" style="width:72px;vertical-align:top">ALASAN</td><td class="rw-cl" style="text-align:left;vertical-align:top">:</td><td class="rw-v dot" style="min-height:60px">{{ $d['alasan'] ?? '' }}</td></tr>
    </table>
    <table class="sg-tbl" style="margin-top:60px">
        <tr>
            <td>
                <p class="cap-left" style="min-height:40px;margin-left:14px">Diajukan oleh,</p>
                <div class="sig-box">@if (! empty($r['signature_applicant']))<img src="{{ $r['signature_applicant'] }}" alt="TTD">@endif</div>
                <div class="ul-nm" style="width:100%">{{ $d['pengaju_nama'] ?? $r['nama'] ?? '' }}</div>
            </td>
            <td>
                <p class="cap-left" style="min-height:40px;margin-left:14px">Disetujui oleh,<br>Kepala Bagian</p>
                <div class="sig-box">@if (! empty($r['signature_approver']))<img src="{{ $r['signature_approver'] }}" alt="TTD">@endif</div>
                <div class="ul-nm" style="width:100%">{{ $approverName }}</div>
            </td>
        </tr>
    </table>
@endif

@if ($isFramed)</div>@endif
</body>
</html>
