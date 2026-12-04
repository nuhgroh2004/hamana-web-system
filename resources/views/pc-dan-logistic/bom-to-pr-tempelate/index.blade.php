<x-layouts.app title="Project" active="project">
    <div id="bom-project" class="bom" data-kind="project" data-noun="project" data-cols="4"
        data-api="{{ route('api.project.projects.index') }}"
        data-row-url="{{ route('project.types', ['project' => '__id__']) }}"
        data-can-create="{{ auth()->user()?->canAccess('project-create') ? '1' : '0' }}"
        data-can-edit="{{ auth()->user()?->canAccess('project-edit') ? '1' : '0' }}"
        data-can-delete="{{ auth()->user()?->canAccess('project-delete') ? '1' : '0' }}">
        <div class="pg">
            <div class="top">
                <h1>Project</h1>
                <button type="button" class="btn go add" id="add" title="Tambah project" aria-label="Tambah project">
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
                            <th>Nama Project</th>
                            <th>Deskripsi</th>
                            <th class="ac">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
        </div>

        <dialog id="dlg">
            <div class="hd">
                <span id="dt">Tambah Project</span>
                <button type="button" class="ib" id="x" aria-label="Tutup" style="margin:0">
                    <x-master-komponen::icon name="x-lg" />
                </button>
            </div>
            <div class="bd">
                <div class="f">
                    <label for="f-nama">Nama Project</label>
                    <input class="fld" id="f-nama" autocomplete="off">
                </div>
                <div class="f">
                    <label for="f-desk">Deskripsi</label>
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
