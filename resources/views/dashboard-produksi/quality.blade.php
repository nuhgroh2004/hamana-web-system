<x-layouts.app title="Quality - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <div id="dashboard-produksi" data-tab="quality">
        <div class="app">
            @include('dashboard-produksi._sidebar')

            <div class="center">
                <div class="hd">
                    <span class="lg"><x-master-komponen::icon name="factory" /></span>
                    @include('dashboard-produksi._nav', ['tab' => 'quality'])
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
