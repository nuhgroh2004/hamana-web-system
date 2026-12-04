<x-layouts.app title="Project / Type / Customer" active="project">
    <a class="back" href="{{ route('project.types', ['project' => $project]) }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke Type
    </a>

    <div id="bom-project-type-customer" class="bom" data-kind="customer" data-noun="customer" data-cols="6"
        data-api="{{ route('api.project.customers.index', ['project' => $project, 'type' => $type]) }}"
        data-row-url="{{ route('project.customer', ['project' => $project, 'type' => $type, 'customer' => '__id__']) }}"
        data-can-create="{{ auth()->user()?->canAccess('project-create') ? '1' : '0' }}"
        data-can-edit="{{ auth()->user()?->canAccess('project-edit') ? '1' : '0' }}"
        data-can-delete="{{ auth()->user()?->canAccess('project-delete') ? '1' : '0' }}">
        <div class="pg">
            <div class="top">
                <div class="tt">
                    <h1>Project / Type / Customer</h1>
                    <p class="ds">{{ $project->nama }} / {{ $type->nama }}</p>
                </div>
                <button type="button" class="btn go add" id="add" title="Tambah customer" aria-label="Tambah customer">
                    <x-master-komponen::icon name="plus-lg" />
                </button>
            </div>

            <div class="box">
                <div class="tl">
                    <label for="q">Search:</label>
                    <input class="fld" id="q" type="search" placeholder="Search" autocomplete="off">
                    <span class="sc" id="sc"></span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th class="no">No</th>
                            <th>Nama Customer</th>
                            <th>Deskripsi / Catatan</th>
                            <th class="tg">Dibuat</th>
                            <th class="tg">Diperbarui</th>
                            <th class="ac">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
        </div>

        <dialog id="dlg">
            <div class="hd">
                <span id="dt">Tambah Customer</span>
                <button type="button" class="ib" id="x" aria-label="Tutup" style="margin:0">
                    <x-master-komponen::icon name="x-lg" />
                </button>
            </div>
            <div class="bd">
                <div class="f">
                    <label for="f-nama">Nama Customer</label>
                    <input class="fld" id="f-nama" autocomplete="off">
                </div>
                <div class="f">
                    <label for="f-desk">Deskripsi / Catatan</label>
                    <textarea class="fld" id="f-desk"></textarea>
                </div>
            </div>
            <div class="ft2">
                <button type="button" class="btn" id="bt">Batal</button>
                <button type="button" class="btn go" id="sv">
                    <x-master-komponen::icon name="save" />
                    <span id="st">Simpan</span>
                </button>
            </div>
        </dialog>

        <template id="ic-edit"><x-master-komponen::icon name="pencil" /></template>
        <template id="ic-del"><x-master-komponen::icon name="trash-can" /></template>
    </div>
</x-layouts.app>
