<div id="input-buku-hamana">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <div class="pg">
        <h1>Input Buku Hamana</h1>
        <p class="ds">Tambah dan kelola dokumen buku hamana (PDF atau gambar).</p>
        <div class="tb">
            <span class="cn2" id="cnt">0 dokumen</span>
            <button type="button" class="btn go" id="add"><svg class="i" viewBox="0 0 16 16"><path d="M8 3v10M3 8h10"/></svg>Tambah</button>
        </div>
        <div class="gr" id="gr"></div>
        <div class="emp2" id="em" hidden>Belum ada dokumen. Klik <b>Tambah</b> untuk mengunggah dokumen pertama.</div>
    </div>
</div>
