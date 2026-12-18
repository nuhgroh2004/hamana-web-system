<div id="data-admin-data-alasan-resign">
    <script type="application/json" id="data-admin-data-alasan-resign-initial-data">{!! json_encode($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <div class="pg">
        <h1>Data Alasan Resign</h1>
        <p class="ds">Daftar alasan pengajuan resign karyawan.</p>

        <div class="tbar">
            <label class="srch">
                <x-master-komponen::icon name="search" />
                <input class="fld" id="q" type="search" placeholder="Cari alasan resign" autocomplete="off" aria-label="Cari alasan resign">
            </label>
            <button type="button" class="btn go" id="add">
                <x-master-komponen::icon name="plus-lg" />
                Tambah Data
            </button>
        </div>

        <div class="box">
            <div class="tw">
                <table>
                    <thead>
                        <tr><th class="c1">Aksi</th><th class="c2">No</th><th>Alasan Resign</th></tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
            <div class="empty" id="empty" hidden>Belum ada alasan resign.</div>
            <div class="ft"><span id="cnt"></span></div>
        </div>
    </div>

    <div class="mn" id="mn" role="menu" hidden></div>
    <div class="ov2" id="ov" hidden></div>

    <template data-ico="aksi"><x-master-komponen::icon name="down" /></template>
    <template data-ico="edit"><x-master-komponen::icon name="pencil" /></template>
    <template data-ico="hapus"><x-master-komponen::icon name="trash-can" /></template>
    <template data-ico="tutup"><x-master-komponen::icon name="x-lg" /></template>
</div>
