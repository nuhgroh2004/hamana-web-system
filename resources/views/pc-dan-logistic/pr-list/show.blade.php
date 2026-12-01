<x-layouts.app title="PR List" active="pr-list">
    <a class="back" href="{{ route('pr-list.index') }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke PR List
    </a>

    <div class="bom pr-list">
        <div class="pg">
            <div class="top">
                <h1>PR List</h1>
            </div>

            <div class="box">
                <table>
                    <tbody>
                        <tr>
                            <td class="empty">Belum ada data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
