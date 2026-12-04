<x-layouts.app title="Project / Type" active="project">
    <a class="back" href="{{ route('project.index') }}">
        <x-master-komponen::icon name="arrow-left" />
        Kembali ke Project
    </a>

    <div id="bom-project-type" class="bom" data-kind="type" data-noun="type" data-cols="3"
        data-api="{{ route('api.project.types.index', ['project' => $project]) }}"
        data-row-url="{{ route('project.customers', ['project' => $project, 'type' => '__id__']) }}"
        data-can-create="{{ auth()->user()?->canAccess('project-create') ? '1' : '0' }}"
        data-can-edit="{{ auth()->user()?->canAccess('project-edit') ? '1' : '0' }}"
        data-can-delete="{{ auth()->user()?->canAccess('project-delete') ? '1' : '0' }}">
        <div class="pg">
            <div class="top">
                <div class="tt">
                    <h1>Project / Type</h1>
                    <p class="ds">{{ $project->nama }}</p>
                </div>
                <button type="button" class="btn go add" id="add" title="Tambah type" aria-label="Tambah type">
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
                            <th>Nama Type</th>
                            <th class="ac">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
        </div>

        <dialog id="dlg">
            <div class="hd">
                <span id="dt">Tambah Type</span>
                <button type="button" class="ib" id="x" aria-label="Tutup" style="margin:0">
                    <x-master-komponen::icon name="x-lg" />
                </button>
            </div>
            <div class="bd">
                <div class="f">
                    <label for="f-nama">Nama Type</label>
                    <input class="fld" id="f-nama" autocomplete="off">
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
