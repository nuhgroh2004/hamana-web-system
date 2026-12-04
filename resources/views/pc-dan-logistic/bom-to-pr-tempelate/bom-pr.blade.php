<x-layouts.app title="BOM Part Fabrikasi {{ $customer->nama }}" active="project">
    @php
        $bomUser = auth()->user();
        $bomAccess = $bomUser?->canAccess('project-bom-edit')
            ? 'full'
            : ($bomUser?->canAccess('project-bom-engineering') ? 'drawing' : 'view');
    @endphp
    <div id="bom-pr" class="bom-pr"
        data-api="{{ route('api.project.customers.sheet', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}"
        data-units-api="{{ route('api.sage.stock-units') }}"
        data-bom-access="{{ $bomAccess }}"
        data-user-id="{{ auth()->id() }}"
        data-user-name="{{ auth()->user()?->name }}"
        data-sheet="{{ json_encode($customer->sheet) }}">
        <div class="pg">
            <div class="top">
                <a class="back" href="{{ route('project.customer', ['project' => $project, 'type' => $type, 'customer' => $customer]) }}">
                    <x-master-komponen::icon name="arrow-left" />
                    Kembali ke BOM {{ $customer->nama }}
                </a>
                <h1>BOM Part Fabrikasi {{ $customer->nama }}</h1>
                <div class="tools">
                    @if ($bomAccess === 'full')
                        <button type="button" class="tool" id="bom-pr-insert" title="Tambah baris di bawah baris aktif" aria-label="Tambah baris">
                            <x-master-komponen::icon name="plus-lg" />
                        </button>
                        <button type="button" class="tool" id="bom-pr-delete" title="Hapus baris aktif" aria-label="Hapus baris">
                            <x-master-komponen::icon name="trash-can" />
                        </button>
                    @endif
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
                <p class="ds">{{ $project->nama }} / {{ $type->nama }}</p>
                <span class="status" id="bom-pr-status">Tersimpan</span>
            </div>

            <div id="bom-pr-grid" class="bom-pr-grid"></div>

            <div class="bom-comment-pop" id="bom-comment-pop" role="dialog" aria-label="Komentar sel" hidden>
                <div class="bom-comment-pop-head">
                    <strong class="bom-comment-pop-title">Komentar</strong>
                    <button type="button" class="bom-comment-pop-close" aria-label="Tutup komentar">&times;</button>
                </div>
                <div class="bom-comment-list"></div>
                <button type="button" class="bom-comment-toggle">Tambah komentar</button>
                <form class="bom-comment-form" hidden>
                    <span class="bom-comment-form-label">Komentar baru</span>
                    <textarea class="bom-comment-input" rows="3" maxlength="2000" required placeholder="Tulis komentar..."></textarea>
                    <div class="bom-comment-form-actions">
                        <button type="button" class="bom-comment-cancel">Batal</button>
                        <button type="submit" class="bom-comment-send">Kirim</button>
                    </div>
                </form>
            </div>

            <div class="bom-cell-menu" id="bom-cell-menu" role="menu" hidden>
                <button type="button" class="bom-cell-menu-item" data-action="comment" role="menuitem">Komentar</button>
                <button type="button" class="bom-cell-menu-item" data-action="history" role="menuitem">History</button>
            </div>

            <div class="bom-comment-pop" id="bom-history-pop" role="dialog" aria-label="History sel" hidden>
                <div class="bom-comment-pop-head">
                    <strong class="bom-comment-pop-title bom-history-pop-title">History</strong>
                    <button type="button" class="bom-comment-pop-close bom-history-pop-close" aria-label="Tutup history">&times;</button>
                </div>
                <div class="bom-comment-list bom-history-list"></div>
            </div>
        </div>
    </div>
</x-layouts.app>
