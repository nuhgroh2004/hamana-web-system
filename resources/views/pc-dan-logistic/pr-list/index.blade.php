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
                        @forelse ($customers as $customer)
                            <tr data-href="{{ route('pr-list.customer', $customer) }}" tabindex="0" role="link">
                                <td class="no">{{ $loop->iteration }}</td>
                                <td class="nm">{{ $customer->type->project->nama }}</td>
                                <td>{{ $customer->type->nama }}</td>
                                <td>{{ $customer->nama }}</td>
                                <td class="tg">{{ $customer->created_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="empty" colspan="5">Belum ada PR List.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
