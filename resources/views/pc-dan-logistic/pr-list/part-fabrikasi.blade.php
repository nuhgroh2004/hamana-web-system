<x-layouts.app title="PR List BOM Part Fabrikasi" active="pr-list">
    <div id="pr-sheet" class="bom-pr pr-list" data-pr="part-fabrikasi"
        data-api="{{ $customer ? route('api.pr-list.customers.sheet', $customer) : '' }}"
        data-export="{{ $customer ? route('api.pr-list.customers.sheet.export', $customer) : '' }}"
        data-pr-access="{{ auth()->user()?->canAccess('pr-list-fabrikasi-edit') ? 'edit' : 'view' }}"
        data-sheet="{{ json_encode($customer?->sheet) }}"
        data-pr-sheet="{{ json_encode($customer?->pr_sheet) }}">
        <div class="pg">
            <div class="top">
                <a class="back" href="{{ $customer ? route('pr-list.customer', $customer) : route('pr-list.index') }}">
                    <x-master-komponen::icon name="arrow-left" />
                    Kembali ke PR List{{ $customer ? ' ' . $customer->nama : '' }}
                </a>
                <h1>PR BOM Part Fabrikasi</h1>
                <p class="ds">
                    {{ $customer ? $customer->type->project->nama.' / '.$customer->type->nama.' / '.$customer->nama : '' }}
                </p>
                <label class="unit" for="pr-unit">Unit
                    <input type="number" id="pr-unit" min="1" step="1" inputmode="numeric" value="1">
                </label>
                <span class="status" id="pr-status">Tersimpan</span>
                <button type="button" class="export" id="pr-export">
                    <x-master-komponen::icon name="download" />
                    Export
                </button>
            </div>

            <div id="sheet-0" class="bom-pr-grid pr-sheet" role="tabpanel" aria-labelledby="tab-0"></div>
            <div id="sheet-1" class="bom-pr-grid pr-sheet" role="tabpanel" aria-labelledby="tab-1" hidden></div>
            <div id="sheet-2" class="bom-pr-grid pr-sheet" role="tabpanel" aria-labelledby="tab-2" hidden></div>

            <div class="pr-tabs" role="tablist" aria-label="Sheet">
                <button type="button" role="tab" id="tab-0" data-sheet="0" aria-selected="true">Requisitions</button>
                <button type="button" role="tab" id="tab-1" data-sheet="1" aria-selected="false">Requisition_Lines</button>
                <button type="button" role="tab" id="tab-2" data-sheet="2" aria-selected="false">Requisition_Header_Opt__Fields</button>
            </div>
        </div>
    </div>
</x-layouts.app>
