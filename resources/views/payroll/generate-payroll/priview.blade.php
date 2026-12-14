<div id="payroll-generate-payroll-priview">
  <script type="application/json" id="gpv-karyawan">@json($initialData['karyawan'] ?? [])</script>
  <div class="lm-bar">
    <a class="gpv-back" href="{{ route('module', 'generate-payroll') }}">
      <x-master-komponen::icon name="back" /><span>Kembali</span>
    </a>
    <label class="lm-f" for="gpv-cari">Cari</label>
    <input type="search" class="fld" id="gpv-cari" placeholder="NIK atau Nama" autocomplete="off">
    <button type="button" class="btn go" id="gpv-simpan">
      <x-master-komponen::icon name="save" /><span>Simpan</span>
    </button>
  </div>
  <div class="lm-scroll">
    <table id="gpv-table" class="lm-t" aria-label="Preview generate payroll"></table>
  </div>
</div>
