@php
    $fields = [
        'reguler_c' => 'Reguler C %',
        'reguler_e' => 'Reguler E %',
        'dependent_1' => 'Dependent 1 %',
        'dependent_2' => 'Dependent 2 %',
        'dependent_3' => 'Dependent 3 %',
    ];
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $record = app(\App\Services\Payroll\GetPengaturanBpjsKesehatanService::class)->handle()[0] ?? null;
    $persen = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $tahun = range((int) date('Y') - 1, (int) date('Y') + 5);

    if ($record) {
        $tahun[] = (int) $record['tahun_mulai'];
        $tahun = array_values(array_unique($tahun));
        sort($tahun);
    }
@endphp

<div id="payroll-pengaturan-bpjs-kesehatan">
    <div class="pg">
        <h1>Pengaturan BPJS Kesehatan</h1>
        <p class="ds">Nilai persentase diisi dalam bentuk angka, mis. 0.04 untuk 4%. Tekan Edit untuk mengubah pengaturan.</p>

        <div class="box">
            <div class="hd"><span>Iuran</span></div>
            <div class="bd">
                <div id="iuran">
                    @foreach ($fields as $key => $label)
                        <div class="f" data-f="{{ $key }}">
                            <label for="{{ $key }}">{{ $label }}<i>*</i></label>
                            <div class="ig">
                                <input class="fld" id="{{ $key }}" inputmode="decimal" autocomplete="off"
                                    value="{{ $record ? $persen($record[$key]) : '' }}" disabled>
                                <span class="r">%</span>
                            </div>
                            <div class="er"></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="box">
            <div class="hd"><span>Batas upah &amp; periode</span></div>
            <div class="bd">
                <div class="f" data-f="batas_upah">
                    <label for="batas_upah">Batas Atas Upah<i>*</i></label>
                    <div class="ig">
                        <span class="l">Rp</span>
                        <input class="fld" id="batas_upah" inputmode="numeric" autocomplete="off"
                            value="{{ $record ? number_format((float) $record['batas_upah'], 0, ',', '.') : '' }}" disabled>
                    </div>
                    <div class="er"></div>
                </div>
                <div class="f" data-f="bulan_mulai">
                    <label for="bulan_mulai">Bulan Mulai<i>*</i></label>
                    <select class="fld" id="bulan_mulai" disabled>
                        <option value="">--Pilih--</option>
                        @foreach ($bulan as $i => $nama)
                            <option value="{{ $i + 1 }}" @selected($record && (int) $record['bulan_mulai'] === $i + 1)>{{ $nama }}</option>
                        @endforeach
                    </select>
                    <div class="er"></div>
                </div>
                <div class="f" data-f="tahun_mulai">
                    <label for="tahun_mulai">Tahun Mulai<i>*</i></label>
                    <select class="fld" id="tahun_mulai" disabled>
                        <option value="">--Pilih--</option>
                        @foreach ($tahun as $y)
                            <option value="{{ $y }}" @selected($record && (int) $record['tahun_mulai'] === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                    <div class="er"></div>
                </div>
                <p class="note">Perubahan berlaku untuk payroll pada periode yang dipilih.</p>
                <div class="ft">
                    <button type="button" class="btn" id="ed">
                        <x-master-komponen::icon name="pencil" />
                        <span>Edit</span>
                    </button>
                    <button type="button" class="btn go" id="sv" hidden>
                        <x-master-komponen::icon name="save" />
                        <span>Simpan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="bpjs-kes-record">@json($record)</script>
</div>
