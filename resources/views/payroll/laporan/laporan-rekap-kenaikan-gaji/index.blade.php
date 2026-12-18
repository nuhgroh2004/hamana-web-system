<div id="payroll-laporan-rekap-kenaikan-gaji">
  <script type="application/json" id="lrg-karyawan">@json($initialData['karyawan'] ?? [])</script>
  <script type="application/json" id="lrg-thp">@json($initialData['thp'] ?? [])</script>
  <div class="lm-bar">
    <label class="lm-f" for="lrg-cari">Cari</label>
    <input type="search" class="fld" id="lrg-cari" placeholder="NIK atau Nama" autocomplete="off">
    <label class="lm-f" for="lrg-bulan">Bulan</label>
    <select class="fld" id="lrg-bulan"></select>
    <label class="lm-f" for="lrg-tahun">Tahun</label>
    <select class="fld" id="lrg-tahun"></select>
    <button type="button" class="btn go" id="lrg-download">
      <x-master-komponen::icon name="download" /><span>Download Excel</span>
    </button>
  </div>
  <div class="lm-scroll">
    <table id="lrg-table" class="lm-t" aria-label="Rekap kenaikan gaji payroll"></table>
  </div>
</div>
