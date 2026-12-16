<script type="application/json" id="project-data">@json($projects)</script>
<script type="application/json" id="incident-data">@json($incidents)</script>
<script type="application/json" id="delivery-data">@json($deliveries ?? [])</script>

<div class="pmenu" id="pmenu" hidden>
    <button type="button" data-act="edit"><x-master-komponen::icon name="edit" />Edit</button>
    <button type="button" data-act="delete" class="danger"><x-master-komponen::icon name="trash" />Hapus</button>
</div>

<dialog class="pdlg" id="project-dlg" aria-labelledby="project-dlg-title">
    <form id="project-form">
        <div class="ph">
            <b id="project-dlg-title" data-title>Tambah proyek</b>
            <button type="button" class="pbtn x" data-close aria-label="Tutup"><x-master-komponen::icon name="close" /></button>
        </div>
        <div class="pbody">
            <input type="hidden" name="step">
            <label>No produksi<input name="production_number" maxlength="50" autocomplete="off" required></label>
            <label>Model<input name="model" maxlength="100" autocomplete="off" required></label>
            <label>Type<input name="type" maxlength="100" autocomplete="off" required></label>
            <label>Customer<input name="customer" maxlength="150" autocomplete="off" required></label>
            <label>Start (tanggal &amp; jam)<input name="started_at" type="datetime-local"></label>
            <label>Selesai (tanggal &amp; jam)<input name="finished_at" type="datetime-local"></label>
            <label>Status defect
                <select name="defect_status">
                    <option>Tidak ada</option>
                    <option>Ada defect</option>
                    <option>Sudah diperbaiki</option>
                </select>
            </label>
            <label class="fw">Catatan<textarea name="notes" rows="2" maxlength="1000"></textarea></label>
        </div>
        <div class="pf">
            <button type="button" class="pbtn" data-close>Batal</button>
            <button type="submit" class="pbtn go">Simpan</button>
        </div>
    </form>
</dialog>
