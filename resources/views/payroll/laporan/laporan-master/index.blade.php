<div id="payroll-laporan-master">
  <script type="application/json" id="lm-karyawan">@json($initialData['karyawan'] ?? [])</script>
  <div class="lm-bar">
    <label class="lm-f" for="lm-bulan">Bulan</label>
    <select class="fld" id="lm-bulan"></select>
    <label class="lm-f" for="lm-tahun">Tahun</label>
    <select class="fld" id="lm-tahun"></select>
    <button type="button" class="btn go" id="lm-download">
      <x-master-komponen::icon name="download" /><span>Download Excel</span>
    </button>
  </div>
  <div class="lm-scroll">
    <table id="lm-table" class="lm-t" aria-label="Laporan master payroll"></table>
  </div>
</div>
