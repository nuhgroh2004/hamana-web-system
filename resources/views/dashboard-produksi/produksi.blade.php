<x-layouts.app title="Produksi - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <div id="dashboard-produksi" data-tab="produksi">
        <div class="app">
            @include('dashboard-produksi._sidebar')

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
    </div>
</x-layouts.app>
