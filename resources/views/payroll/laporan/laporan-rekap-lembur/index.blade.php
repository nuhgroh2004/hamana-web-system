<div id="payroll-laporan-rekap-lembur">
  <script type="application/json" id="lrl-data">@json($initialData ?? [])</script>
  <div class="lm-bar">
    <label class="lm-f" for="lrl-dari">Dari</label>
    <input type="date" class="fld" id="lrl-dari" value="{{ $initialData['dari'] ?? '' }}">
    <label class="lm-f" for="lrl-sampai">Sampai</label>
    <input type="date" class="fld" id="lrl-sampai" value="{{ $initialData['sampai'] ?? '' }}">
    <label class="lm-f" for="lrl-cari">Cari</label>
    <input type="search" class="fld" id="lrl-cari" placeholder="NIK atau Nama" autocomplete="off">
    <button type="button" class="btn go" id="lrl-download">
      <x-master-komponen::icon name="download" /><span>Export Rekap Rupiah</span>
    </button>
  </div>
  <div class="lm-scroll">
    <table id="lrl-table" class="lm-t" aria-label="Rekap upah lembur karyawan"></table>
  </div>
</div>
