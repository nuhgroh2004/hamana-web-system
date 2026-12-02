<x-layouts.app title="BOM {{ $customer->nama }}" active="project">
    <a class="back" href="{{ route('project.customers', ['project' => $project, 'type' => $type]) }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke Customer
    </a>

    <div id="bom-customer-menu" class="bom bom-customer-menu">
        <div class="pg">
            <div class="top">
                <div class="tt">
                    <h1>BOM {{ $customer->nama }}</h1>
                    <p class="ds">{{ $project->nama }} / {{ $type->nama }}</p>
                </div>
            </div>

            <div class="box">
                <table>
                    <thead>
                        <tr>
                            <th class="no">No</th>
                            <th>Nama BOM</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr data-href="{{ route('project.part-fabrikasi', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}" tabindex="0">
                            <td class="no">1</td>
                            <td class="nm">BOM Part Fabrikasi</td>
                        </tr>
                        <tr data-href="{{ route('project.comon-part', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}" tabindex="0">
                            <td class="no">2</td>
                            <td class="nm">BOM Comon Part</td>
                        </tr>
                        <tr data-href="{{ route('project.material', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}" tabindex="0">
                            <td class="no">3</td>
                            <td class="nm">BOM Material</td>
                        </tr>
                        <tr data-href="{{ route('project.painting', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}" tabindex="0">
                            <td class="no">4</td>
                            <td class="nm">BOM Painting</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
