<x-layouts.app title="Produksi - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <div id="dashboard-produksi" data-tab="produksi">
        <div class="app">
            <aside>
                <div class="acct">
                    <div class="av"><x-master-komponen::icon name="factory" /></div>
                    <div></div>
                    <span style="color:var(--mute)"><x-master-komponen::icon name="arrow-left-right" /></span>
                </div>
                <div class="sep"></div>
                <div class="ttl">
                    <label><span><x-master-komponen::icon name="search" /></span><input id="sq" placeholder="Cari proyek" aria-label="Cari proyek"></label>
                </div>
                <div class="ttl" style="padding-top:8px">Proyek berjalan</div>
                <div class="plist" id="list"></div>
                <div class="more" id="more"></div>
            </aside>

            <div class="center">
                <div class="hd">
                    <span class="lg"><x-master-komponen::icon name="factory" /></span>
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
    </div>
</x-layouts.app>
