<x-layouts.app title="BOM Comon Part {{ $customer->nama }}" active="project">
    <a class="back" href="{{ route('project.customer', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke BOM {{ $customer->nama }}
    </a>

    <div class="bom">
        <div class="pg">
            <div class="top">
                <div class="tt">
                    <h1>BOM Comon Part</h1>
                    <p class="ds">{{ $project->nama }} / {{ $type->nama }} / {{ $customer->nama }}</p>
                </div>
            </div>

            <div class="box">
                <table>
                    <tbody>
                        <tr><td class="empty">Halaman BOM Comon Part belum tersedia.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
