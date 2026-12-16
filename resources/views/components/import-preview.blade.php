<div class="ip" id="import-preview" hidden>
    <div class="ip-d" id="ip-d" role="dialog" aria-modal="true" aria-labelledby="ip-title" tabindex="-1">
        <div class="ip-h">
            <div>
                <h2 id="ip-title">Verifikasi import</h2>
                <p id="ip-sub">Periksa baris sebelum menyimpan.</p>
            </div>
            <button type="button" class="ip-x" id="ip-x" aria-label="Tutup">
                <x-master-komponen::icon name="x-lg" />
            </button>
        </div>
        <div class="ip-b">
            <p class="ip-msg" id="ip-msg" role="status" aria-live="polite"></p>
            <div class="ip-scroll" id="ip-scroll" hidden>
                <table class="ip-t" id="ip-t" aria-label="Pratinjau data import"></table>
            </div>
        </div>
        <div class="ip-ft">
            <span class="ip-info" id="ip-info"></span>
            <button type="button" class="btn" id="ip-batal">Batal</button>
            <button type="button" class="btn go" id="ip-simpan" disabled>Simpan</button>
        </div>
    </div>
</div>
