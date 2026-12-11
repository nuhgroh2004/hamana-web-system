<x-layouts.app title="Safety - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <script type="application/json" id="project-data">@json($projects)</script>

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
                    <label>Judul<input name="title" maxlength="150" autocomplete="off" required></label>
                    <label>Skala<select name="severity" required></select></label>
                    <label>Di proses apa<select name="step" required></select></label>
                    <label>Berdampak pada proyek<select name="project_id" required></select></label>
                    <label>Keterangan<textarea name="note" rows="3" maxlength="500"></textarea></label>
                </div>
                <div class="pf">
                    <button type="button" class="pbtn" data-close>Batal</button>
                    <button type="submit" class="pbtn go">Simpan</button>
                </div>
            </form>
        </dialog>
    </div>
</x-layouts.app>
