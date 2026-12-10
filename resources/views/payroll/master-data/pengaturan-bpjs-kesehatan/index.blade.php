<div id="payroll-pengaturan-bpjs-kesehatan">
    <div class="pg">
        <h1>Pengaturan BPJS Kesehatan</h1>
        <p class="ds">Nilai persentase diisi dalam bentuk angka, mis. 0.04 untuk 4%. Tekan Edit untuk mengubah pengaturan.</p>

        <div class="box">
            <div class="hd"><span>Iuran</span></div>
            <div class="bd">
                <div id="iuran"></div>
            </div>
        </div>

        <div class="box">
            <div class="hd"><span>Batas upah &amp; periode</span></div>
            <div class="bd">
                <div class="f" data-f="batas_upah">
                    <label for="batas_upah">Batas Atas Upah<i>*</i></label>
                    <div class="ig">
                        <span class="l">Rp</span>
                        <input class="fld" id="batas_upah" inputmode="numeric" autocomplete="off" disabled>
                    </div>
                    <div class="er"></div>
                </div>
                <div class="f" data-f="bulan_mulai">
                    <label for="bulan_mulai">Bulan Mulai<i>*</i></label>
                    <select class="fld" id="bulan_mulai" disabled></select>
                    <div class="er"></div>
                </div>
                <div class="f" data-f="tahun_mulai">
                    <label for="tahun_mulai">Tahun Mulai<i>*</i></label>
                    <select class="fld" id="tahun_mulai" disabled></select>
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
</div>
