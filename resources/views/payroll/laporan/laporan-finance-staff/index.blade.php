<div id="payroll-laporan-finance-staff">
  <script type="application/json" id="lfs-karyawan">@json($initialData['karyawan'] ?? [])</script>
  <div class="lm-bar">
    <label class="lm-f" for="lfs-cari">Cari</label>
    <input type="search" class="fld" id="lfs-cari" placeholder="NIK atau Nama" autocomplete="off">
    <label class="lm-f" for="lfs-bulan">Bulan</label>
    <select class="fld" id="lfs-bulan"></select>
    <label class="lm-f" for="lfs-tahun">Tahun</label>
    <select class="fld" id="lfs-tahun"></select>
    <button type="button" class="btn go" id="lfs-download">
      <x-master-komponen::icon name="download" /><span>Download Excel</span>
    </button>
  </div>
  <div class="lm-scroll">
    <table id="lfs-table" class="lm-t" aria-label="Laporan finance staff payroll"></table>
  </div>
</div>
