<div id="profil-anggota-keluarga">
    <script type="application/json" data-profile-initial>@json($initialData)</script>
    <div class="pg">
        <x-master-komponen::back />
        <h1>Anggota Keluarga</h1>
        <p class="ds">Mengelola Anggota Keluarga Saya</p>
        <div class="note">
            <svg class="i" viewBox="0 0 16 16"><circle cx="8" cy="8" r="6.2"/><path d="M8 7.2v4M8 5v.1"/></svg>
            <span>Kolom dengan tanda <b>*)</b> wajib diisi.</span>
        </div>

        <div class="box">
            <div class="tw">
                <table id="tbl">
                    <thead>
                        <tr>
                            <th class="c2"><span style="position:absolute;left:-9999px">Hubungan</span></th>
                            <th>Nama Lengkap</th>
                            <th class="c3">Usia</th>
                            <th>Hidup</th>
                            <th>Pekerjaan</th>
                            <th class="c6"><span style="position:absolute;left:-9999px">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
        </div>

        <div class="act">
            <button type="button" class="btn" id="edit">
                <svg class="i" viewBox="0 0 16 16"><path d="M2 14l1-3.5 8-8 2.5 2.5-8 8zM9.5 4l2.5 2.5"/></svg>
                Edit
            </button>
            <button type="button" class="btn go" id="save" hidden disabled>Simpan</button>
        </div>
    </div>

    <div class="mn" id="mn" role="listbox" aria-label="Hidup" hidden></div>

    <template id="hidup-chev"><x-master-komponen::icon name="down" /></template>

    <template id="hidup-opt">
        <button type="button" role="option" data-v="" aria-selected="false">
            <x-master-komponen::icon name="minus" />
            <span class="l">-</span>
        </button>
        <button type="button" role="option" data-v="hidup" aria-selected="false">
            <x-master-komponen::icon name="person-check" />
            <span class="l">Hidup</span>
        </button>
        <button type="button" role="option" data-v="meninggal" aria-selected="false">
            <x-master-komponen::icon name="person-x" />
            <span class="l">Meninggal</span>
        </button>
    </template>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</div>
