<x-layouts.app title="Produksi - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <div id="dashboard-produksi" data-tab="produksi">
        <div class="app">
            @include('dashboard-produksi._sidebar-proses')

            <div class="center">
                <div class="hd">
                    {{-- Kolom kiri dikosongkan agar tab tetap di tengah. --}}
                    <span></span>
                    @include('dashboard-produksi._nav', ['tab' => 'produksi'])
                    <span class="tag" id="tag"></span>
                </div>
                <div class="box sum" id="sum"></div>
                <div class="content" id="view"></div>
            </div>

            <div class="right">
                <div class="box">
                    <h3>Aktivitas terbaru</h3>
                    <ul class="tl" id="tl"></ul>
                </div>
            </div>
        </div>

        @include('dashboard-produksi._project_ui')

        {{-- Form progres per proses, tampilannya mengikuti dialog alert. --}}
        <dialog class="alert-dlg prog-dlg" id="prog-dlg" aria-labelledby="prog-title">
            <h2 class="alert-t" id="prog-title" data-title></h2>
            <p class="alert-m">Masukkan capaian proses ini dalam persen (0-100).</p>
            <form>
                <input name="percent" type="number" min="0" max="100" step="1" inputmode="numeric" required>
                <div class="alert-f">
                    <button type="button" class="alert-btn" data-close>Batal</button>
                    <button type="submit" class="alert-btn go">Simpan</button>
                </div>
            </form>
        </dialog>
    </div>
</x-layouts.app>
