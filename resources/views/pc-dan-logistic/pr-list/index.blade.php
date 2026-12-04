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
                            <th>Status</th>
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
                                <td class="st">
                                    @if ($canEditStatus)
                                        <div class="pr-status" data-url="{{ route('api.pr-list.customers.status', $customer) }}"
                                             data-current="{{ $customer->pr_status }}">
                                            <button type="button" class="pr-status-btn {{ $customer->pr_status }}"
                                                    aria-haspopup="listbox" aria-expanded="false"
                                                    aria-label="Status PR {{ $customer->nama }}">
                                                <span class="pr-status-dot"></span>
                                                <span class="pr-status-label">{{ \App\Models\ProjectCustomer::PR_STATUSES[$customer->pr_status] ?? $customer->pr_status }}</span>
                                                <x-master-komponen::icon name="chevron-down" class="pr-status-caret" />
                                            </button>
                                            <div class="pr-status-menu" role="listbox" aria-label="Pilih status PR {{ $customer->nama }}" hidden>
                                                @foreach (\App\Models\ProjectCustomer::PR_STATUSES as $value => $label)
                                                    <button type="button" class="pr-status-opt {{ $customer->pr_status === $value ? 'on' : '' }}"
                                                            role="option" aria-selected="{{ $customer->pr_status === $value ? 'true' : 'false' }}"
                                                            data-value="{{ $value }}">
                                                        <span class="pr-status-dot {{ $value }}"></span>
                                                        <span class="pr-status-opt-label">{{ $label }}</span>
                                                        <x-master-komponen::icon name="check2" class="pr-status-check" />
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <span class="pr-status-view {{ $customer->pr_status }}">
                                            <span class="pr-status-dot {{ $customer->pr_status }}"></span>
                                            <span>{{ \App\Models\ProjectCustomer::PR_STATUSES[$customer->pr_status] ?? $customer->pr_status }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="tg">{{ $customer->created_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="empty" colspan="6">Belum ada PR List.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
