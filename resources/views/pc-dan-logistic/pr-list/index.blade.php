<x-layouts.app title="PR List" active="pr-list">
    <div id="pr-list" class="bom pr-list">
        <div class="pg">
            <div class="top">
                <h1>PR List</h1>
            </div>

            <div class="box">
                <table>
                    <thead>
                        <tr>
                            <th class="no">No</th>
                            <th>Nama Project</th>
                            <th>Nama Type</th>
                            <th>Nama Customer</th>
                            <th class="tg">Tanggal Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr data-href="{{ route('pr-list.show', 1) }}" tabindex="0" role="link">
                            <td class="no">1</td>
                            <td class="nm">Asian Standard</td>
                            <td>ASTD 209</td>
                            <td>KPLM</td>
                            <td class="tg">01/12/2026 10:24</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
