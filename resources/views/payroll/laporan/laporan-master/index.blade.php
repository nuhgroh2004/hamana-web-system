<div id="payroll-laporan-master">
<div class="pg">

  <div class="pg-head">
    <h1>Laporan Master</h1>
    <p class="ds">Rekap payroll per periode. Tabel hanya bisa dibaca: klik atau seret sel, lalu tekan Ctrl+C untuk menyalin.</p>
  </div>

  <div class="box">
    <div class="hd">
      <div>
        <h2>Periode laporan</h2>
        <p>Data pada tabel adalah contoh untuk pratinjau tampilan, bukan data payroll sebenarnya.</p>
      </div>
      <button type="button" class="btn go" id="lm-download">
        <x-master-komponen::icon name="download" /><span>Download Excel</span>
      </button>
    </div>
    <div class="bd">
      <div class="lm-toolbar">
        <div class="f">
          <label for="lm-bulan">Bulan</label>
          <select class="fld" id="lm-bulan"></select>
        </div>
        <div class="f">
          <label for="lm-tahun">Tahun</label>
          <select class="fld" id="lm-tahun"></select>
        </div>
        <p class="lm-info" id="lm-info" aria-live="polite"></p>
      </div>
    </div>
  </div>

  <div class="box lm-box">
    <div class="bd lm-bd">
      <div id="lm-grid" class="lm-grid"></div>
    </div>
  </div>

</div>
</div>
