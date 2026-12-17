<div id="data-bagan-jabatan">
    <div class="pg">
        <h1>Bagan Jabatan</h1>
        <p class="ds">Atur susunan jabatan dan tempatkan karyawan pada setiap posisi.</p>

        <div class="bgj-main">
            <aside id="side">
                <div class="top">
                    <input class="fld" id="qk" type="search" placeholder="Cari nama karyawan" aria-label="Cari nama karyawan" autocomplete="off">
                </div>
                <div id="list"></div>
                <h2 id="count"></h2>
            </aside>

            <section class="panel">
                <div class="ph">
                    <div>
                        <h2>Struktur organisasi</h2>
                        <p>Dari Presiden Direktur sampai karyawan.</p>
                    </div>
                </div>
                <div class="tools">
                    <input class="fld" id="qj" type="search" placeholder="Cari jabatan atau nama karyawan" aria-label="Cari jabatan atau nama karyawan" autocomplete="off">
                </div>
                <div id="tree"></div>
            </section>
        </div>
    </div>

    <template id="bgj-ic-plus"><x-master-komponen::icon name="plus" /></template>
    <template id="bgj-ic-move"><x-master-komponen::icon name="swap" /></template>
    <template id="bgj-ic-trash"><x-master-komponen::icon name="trash-can" /></template>
</div>
