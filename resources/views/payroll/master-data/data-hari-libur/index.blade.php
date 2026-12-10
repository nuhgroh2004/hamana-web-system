@php($awal = app(\App\Services\Payroll\GetHariLiburService::class)->handle())

<div id="payroll-data-hari-libur">
    <div class="pg">
        <h1>Hari Libur</h1>

        <div class="two">
            <div class="box">
                <div class="hd"><span>Input Hari Libur</span></div>
                <div class="bd">
                    <div class="f">
                        <label for="ket">Keterangan</label>
                        <input class="fld" id="ket" autocomplete="off">
                    </div>
                    <div class="row">
                        <div class="f">
                            <label for="tgl">Tanggal</label>
                            <input class="fld" type="date" id="tgl">
                        </div>
                        <button type="button" class="btn go" id="sv">
                            <x-master-komponen::icon name="save" />
                            <span>Simpan</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="box">
                <div class="hd"><span>Ambil Data Hari Libur dari API</span></div>
                <div class="bd">
                    <div class="row">
                        <div class="f">
                            <label for="th">Tahun</label>
                            <select class="fld" id="th"></select>
                        </div>
                        <button type="button" class="btn go" id="ap">
                            <span id="at">Ambil dari API</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="box">
            <div class="hd"><span id="t3">Data Hari Libur</span></div>

            <div class="tl">
                <input class="fld" id="q" type="search" placeholder="Cari keterangan atau tanggal" autocomplete="off" aria-label="Cari hari libur">
                <label for="th3" class="yr">Tahun</label>
                <select class="fld" id="th3" aria-label="Tahun"></select>
                <span class="sc" id="sc"></span>
            </div>

            <div class="tw">
                <table>
                    <thead>
                        <tr>
                            <th>Keterangan</th>
                            <th class="tg">Tanggal</th>
                            <th class="ac">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ov" id="ov" hidden>
        <div class="dlg" role="dialog" aria-modal="true" aria-labelledby="dlg-t">
            <div class="dh">
                <span id="dlg-t">Edit Hari Libur</span>
                <button type="button" class="x" data-close aria-label="Tutup">
                    <x-master-komponen::icon name="x-lg" />
                </button>
            </div>
            <div class="db">
                <div class="f">
                    <label for="e-nama">Keterangan</label>
                    <input class="fld" id="e-nama" autocomplete="off">
                </div>
                <div class="f">
                    <label for="e-tanggal">Tanggal</label>
                    <input class="fld" id="e-tanggal" type="date">
                </div>
            </div>
            <div class="df">
                <button type="button" class="btn" data-close>Batal</button>
                <button type="button" class="btn go" id="save">
                    <x-master-komponen::icon name="save" />
                    <span>Simpan</span>
                </button>
            </div>
        </div>
    </div>

    <template id="ico-edit"><x-master-komponen::icon name="pencil" /></template>
    <template id="ico-hapus"><x-master-komponen::icon name="trash-can" /></template>

    <script type="application/json" id="hari-libur-awal">@json($awal)</script>
</div>
