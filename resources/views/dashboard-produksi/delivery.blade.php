<x-layouts.app title="Delivery - Dashboard Car Carrier" active="dashboard-produksi">
    @include('dashboard-produksi._icons')

    <div id="dashboard-produksi" data-tab="delivery">
        <div class="app nosb">
            <div class="center">
                <div class="hd">
                    <span class="lg"><x-master-komponen::icon name="factory" /></span>
                    @include('dashboard-produksi._nav', ['tab' => 'delivery'])
                    <span class="tag" id="tag"></span>
                </div>
                <div class="box" id="sum"></div>
                <div class="content" id="view"></div>
            </div>
        </div>
    </div>
</x-layouts.app>
