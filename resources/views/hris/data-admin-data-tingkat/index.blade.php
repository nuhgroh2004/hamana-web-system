<div id="data-admin-data-tingkat">
    <script type="application/json" id="data-admin-data-tingkat-initial-data">{!! json_encode($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <div class="pg">
        <h1>Data Tingkat</h1>
        <p class="ds">Daftar tingkat karyawan.</p>

        <div class="tbar">
            <label class="srch">
                <svg class="i" viewBox="0 0 16 16"><circle cx="7" cy="7" r="4.5"/><path d="M10.5 10.5L14 14"/></svg>
                <input class="fld" id="q" type="search" placeholder="Cari tingkat" autocomplete="off" aria-label="Cari tingkat">
            </label>
            <button type="button" class="btn go" id="add">
                <svg class="i" viewBox="0 0 16 16"><path d="M8 3v10M3 8h10"/></svg>
                Tambah Data
            </button>
        </div>

        <div class="box">
            <div class="tw">
                <table>
                    <thead>
                        <tr><th class="c1">Aksi</th><th class="c2">No</th><th>Tingkat</th></tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
            <div class="empty" id="empty" hidden>Tidak ada tingkat yang cocok.</div>
            <div class="ft"><span id="cnt"></span><div class="pn" id="pn"></div></div>
        </div>
    </div>

    <div class="mn" id="mn" hidden></div>
    <div class="ov2" id="ov" hidden></div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</div>
