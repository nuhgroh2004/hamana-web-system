<x-layouts.app title="Safety - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <script type="application/json" id="project-data">@json($projects)</script>
    <script type="application/json" id="incident-data">@json($incidents)</script>

    <div id="dashboard-produksi" data-tab="safety">
        <div class="app nosb">
            <div class="center">
                <div class="hd">
                    {{-- Kolom kiri dikosongkan agar tab tetap di tengah. --}}
                    <span></span>
                    @include('dashboard-produksi._nav', ['tab' => 'safety'])
                    <span class="tag" id="tag"></span>
                </div>
                <div class="box" id="sum"></div>
                <div class="content" id="view"></div>
            </div>
        </div>

        <dialog class="pdlg" id="inc-dlg" aria-labelledby="inc-title">
            <form id="inc-form">
                <div class="ph">
                    <b id="inc-title" data-title>Tambah insiden</b>
                    <button type="button" class="pbtn x" data-close aria-label="Tutup"><x-master-komponen::icon name="close" /></button>
                </div>
                <div class="pbody">
                    <label>Tanggal<input name="date" type="date" required></label>
                    <label class="fw">Insiden yang terjadi<input name="title" maxlength="150" autocomplete="off" required></label>
                    <label>Skala
                        <div class="dd" data-dd="severity">
                            <button type="button" class="ddb" aria-haspopup="listbox" aria-expanded="false"><span data-dd-label>Sedang</span><x-master-komponen::icon name="chevron-down" /></button>
                            <div class="ddm" role="listbox" hidden></div>
                            <input type="hidden" name="severity">
                        </div>
                    </label>
                    <label>Di proses apa
                        <div class="dd" data-dd="step">
                            <button type="button" class="ddb" aria-haspopup="listbox" aria-expanded="false"><span data-dd-label>Cutting</span><x-master-komponen::icon name="chevron-down" /></button>
                            <div class="ddm" role="listbox" hidden></div>
                            <input type="hidden" name="step">
                        </div>
                    </label>
                    <label class="fw">Berdampak pada proyek
                        <div class="dd" data-dd="project">
                            <button type="button" class="ddb" aria-haspopup="listbox" aria-expanded="false"><span data-dd-label>Tidak berdampak</span><x-master-komponen::icon name="chevron-down" /></button>
                            <div class="ddm" role="listbox" hidden></div>
                            <input type="hidden" name="project_id">
                        </div>
                    </label>
                    <label class="fw">Keterangan<textarea name="note" rows="2" maxlength="500"></textarea></label>
                </div>
                <div class="pf">
                    <button type="button" class="pbtn" data-close>Batal</button>
                    <button type="submit" class="pbtn go">Simpan</button>
                </div>
            </form>
        </dialog>

        <dialog class="pdlg" id="inc-view" aria-labelledby="inc-view-title">
            <div class="ph">
                <b id="inc-view-title" data-title></b>
                <button type="button" class="pbtn x" data-close aria-label="Tutup"><x-master-komponen::icon name="close" /></button>
            </div>
            <div class="pbody" data-body></div>
            <div class="pf">
                <button type="button" class="pbtn" data-close>Tutup</button>
                <button type="button" class="pbtn danger" data-view-del>Hapus</button>
                <button type="button" class="pbtn go" data-view-edit>Edit</button>
            </div>
        </dialog>
    </div>
</x-layouts.app>
