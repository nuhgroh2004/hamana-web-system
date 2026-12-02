<x-layouts.app title="PR List {{ $customer->nama }}" active="pr-list">
    <a class="back" href="{{ route('pr-list.index') }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke PR List
    </a>

    <div id="pr-list-customer" class="bom pr-list">
        <div class="pg">
            <div class="top">
                <div class="tt">
                    <h1>PR List {{ $customer->nama }}</h1>
                    <p class="ds">{{ $customer->type->project->nama }} / {{ $customer->type->nama }}</p>
                </div>
            </div>

            <div class="box">
                <table>
                    <thead>
                        <tr>
                            <th class="no">No</th>
                            <th>Nama PR</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr data-href="{{ route('pr-list.part-fabrikasi', ['id' => 1, 'customer' => $customer->id]) }}" tabindex="0" role="link">
                            <td class="no">1</td>
                            <td class="nm">BOM Part Fabrikasi</td>
                        </tr>
                        <tr data-href="{{ route('pr-list.comon-part', ['id' => 1, 'customer' => $customer->id]) }}" tabindex="0" role="link">
                            <td class="no">2</td>
                            <td class="nm">BOM Comon Part</td>
                        </tr>
                        <tr data-href="{{ route('pr-list.material', ['id' => 1, 'customer' => $customer->id]) }}" tabindex="0" role="link">
                            <td class="no">3</td>
                            <td class="nm">BOM Material</td>
                        </tr>
                        <tr data-href="{{ route('pr-list.painting', ['id' => 1, 'customer' => $customer->id]) }}" tabindex="0" role="link">
                            <td class="no">4</td>
                            <td class="nm">BOM Painting</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
