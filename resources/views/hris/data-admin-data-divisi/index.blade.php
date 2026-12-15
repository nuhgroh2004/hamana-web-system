<div id="data-admin-data-divisi">
    <script type="application/json" id="data-admin-data-divisi-initial-data">{!! json_encode($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <div class="pg">
        <a class="back" href="{{ url('/modul/data-admin-departement') }}" wire:navigate>
            <x-master-komponen::icon name="back" />
            Kembali ke Data Departement
        </a>
        <h1>Data Divisi</h1>
        <p class="ds">Divisi pada departement {{ $initialData['departement']['nama'] }}.</p>

        <div class="tbar">
            <label class="srch">
                <x-master-komponen::icon name="search" />
                <input class="fld" id="q" type="search" placeholder="Cari divisi" autocomplete="off" aria-label="Cari divisi">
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
                        <tr><th class="c1">Aksi</th><th class="c2">No</th><th>Divisi</th></tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
            <div class="empty" id="empty" hidden>Belum ada divisi pada departement ini.</div>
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
