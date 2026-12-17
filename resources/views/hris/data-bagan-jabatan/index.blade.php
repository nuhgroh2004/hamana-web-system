<div id="data-bagan-jabatan">
    <script type="application/json" id="data-bagan-jabatan-initial-data">{!! json_encode($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <div class="pg">
        <h1>Bagan Jabatan</h1>
        <div class="pg-sub">
            <p class="ds">Atur susunan jabatan dan tempatkan karyawan pada setiap posisi.</p>
            <input class="fld" id="qj" type="search" placeholder="Cari jabatan atau nama karyawan" aria-label="Cari jabatan atau nama karyawan" autocomplete="off">
        </div>

        <div class="bgj-main">
            <aside id="side">
                <div class="top">
                    <input class="fld" id="qk" type="search" placeholder="Cari nama karyawan" aria-label="Cari nama karyawan" autocomplete="off">
                </div>
                <div id="list"></div>
                <h2 id="count"></h2>
            </aside>

            <section class="panel">
                <div id="tree"></div>
                <div class="zoom" role="group" aria-label="Zoom bagan">
                    <button type="button" id="zoom-out" aria-label="Perkecil bagan"><x-master-komponen::icon name="minus" /></button>
                    <button type="button" class="zval" id="zoom-reset" title="Kembalikan ukuran 100%">100%</button>
                    <button type="button" id="zoom-in" aria-label="Perbesar bagan"><x-master-komponen::icon name="plus" /></button>
                </div>
            </section>
        </div>
    </div>

    <template id="bgj-ic-plus"><x-master-komponen::icon name="plus" /></template>
    <template id="bgj-ic-move"><x-master-komponen::icon name="swap" /></template>
    <template id="bgj-ic-trash"><x-master-komponen::icon name="trash-can" /></template>
</div>
