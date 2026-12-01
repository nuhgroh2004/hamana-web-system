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
                    <div class="ttl">
                        <h1>BOM-PR {{ $customer->nama }}</h1>
                        <div class="tools">
                            <button type="button" class="tool" id="bom-pr-save" title="Simpan" aria-label="Simpan">
                                <x-master-komponen::icon name="save" />
                            </button>
                            <button type="button" class="tool" id="bom-pr-undo" title="Undo (Ctrl+Z)" aria-label="Undo" disabled>
                                <x-master-komponen::icon name="undo" />
                            </button>
                            <button type="button" class="tool" id="bom-pr-redo" title="Redo (Ctrl+Y)" aria-label="Redo" disabled>
                                <x-master-komponen::icon name="redo" />
                            </button>
                        </div>
                    </div>
                    <p class="ds">{{ $project->nama }} / {{ $type->nama }}</p>
                </div>
                <span class="status" id="bom-pr-status">Tersimpan</span>
            </div>

            <div id="bom-pr-grid" class="bom-pr-grid"></div>
        </div>
    </div>
</x-layouts.app>
