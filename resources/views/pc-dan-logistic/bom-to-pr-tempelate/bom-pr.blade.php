<x-layouts.app title="BOM-PR {{ $customer->nama }}" active="bom-project">
    <a class="back" href="{{ route('bom.customers', ['project' => $project, 'type' => $type]) }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke Customer
    </a>

    <div id="bom-pr" class="bom-pr"
        data-api="{{ route('api.bom.customers.sheet', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}"
        data-sheet="{{ json_encode($customer->sheet) }}">
        <div class="pg">
            <div class="top">
                <div>
                    <h1>BOM-PR {{ $customer->nama }}</h1>
                    <p class="ds">{{ $project->nama }} / {{ $type->nama }}</p>
                </div>
                <span class="status" id="bom-pr-status">Tersimpan</span>
            </div>

            <div id="bom-pr-grid" class="bom-pr-grid"></div>
        </div>
    </div>
</x-layouts.app>
