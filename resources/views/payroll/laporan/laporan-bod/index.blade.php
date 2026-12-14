<div id="payroll-laporan-bod">
  <script type="application/json" id="lb-karyawan">@json($initialData['karyawan'] ?? [])</script>
  <div class="lm-bar">
    <label class="lm-f" for="lb-cari">Cari</label>
    <input type="search" class="fld" id="lb-cari" placeholder="NIK atau Nama" autocomplete="off">
    <label class="lm-f" for="lb-bulan">Bulan</label>
    <select class="fld" id="lb-bulan"></select>
    <label class="lm-f" for="lb-tahun">Tahun</label>
    <select class="fld" id="lb-tahun"></select>
    <button type="button" class="btn go" id="lb-download">
      <x-master-komponen::icon name="download" /><span>Download Excel</span>
    </button>
  </div>
  <div class="lm-scroll">
    <table id="lb-table" class="lm-t" aria-label="Laporan BOD payroll"></table>
  </div>
</div>
