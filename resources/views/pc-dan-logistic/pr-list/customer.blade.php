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
                            <th>Nomor PR</th>
                            <th class="tg">Tanggal Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr data-href="{{ route('pr-list.show', 1) }}" tabindex="0" role="link">
                            <td class="no">1</td>
                            <td class="nm">PR/2026/0001</td>
                            <td class="tg">01/12/2026 10:24</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
