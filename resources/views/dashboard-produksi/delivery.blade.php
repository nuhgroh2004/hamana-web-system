<x-layouts.app title="Delivery - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <script type="application/json" id="project-data">@json($projects)</script>
    <script type="application/json" id="incident-data">@json($incidents)</script>
    <script type="application/json" id="delivery-data">@json($deliveries)</script>

    <div id="dashboard-produksi" data-tab="delivery">
        <div class="app nosb">
            <div class="center">
                <div class="hd">
                    {{-- Kolom kiri dikosongkan agar tab tetap di tengah. --}}
                    <span></span>
                    @include('dashboard-produksi._nav', ['tab' => 'delivery'])
                    <span class="tag" id="tag"></span>
                </div>
                <div class="box" id="sum"></div>
                <div class="content" id="view"></div>
            </div>
        </div>

        <dialog class="pdlg" id="del-dlg" aria-labelledby="del-title">
            <form id="del-form">
                <div class="ph">
                    <b id="del-title">Jadwal pengambilan</b>
                    <button type="button" class="pbtn x" data-close aria-label="Tutup"><x-master-komponen::icon name="close" /></button>
                </div>
                <div class="pbody">
                    <input type="hidden" name="project_id">
                    <div><small>Proyek</small><b data-project>-</b></div>
                    <label>Tanggal pengambilan<input name="pickup_date" type="date"></label>
                    <label>Jam<input name="pickup_time" type="time"></label>
                    <label>Pengambil<input name="picker" maxlength="150" autocomplete="off"></label>
                    <label>Status
                        <select name="status" required>
                            <option value="wait">Belum dijadwalkan</option>
                            <option value="sched">Belum diambil</option>
                            <option value="done">Sudah diambil</option>
                        </select>
                    </label>
                </div>
                <div class="pf">
                    <button type="button" class="pbtn danger" data-del-hapus hidden>Hapus</button>
                    <button type="button" class="pbtn" data-close>Batal</button>
                    <button type="submit" class="pbtn go">Simpan</button>
                </div>
            </form>
        </dialog>
    </div>
</x-layouts.app>
