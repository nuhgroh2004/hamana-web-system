<x-layouts.app title="BOM-PR {{ $customer->nama }}" active="bom-project">
    <a class="back" href="{{ route('bom.customers', ['project' => $project, 'type' => $type]) }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke Customer
    </a>

    <div id="bom-pr" class="bom-pr">
        <div class="pg">
            <div class="top">
                <h1>BOM-PR {{ $customer->nama }}</h1>
            </div>
        </div>
    </div>
</x-layouts.app>
