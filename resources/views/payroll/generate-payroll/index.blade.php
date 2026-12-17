<div id="payroll-generate-payroll">
<script type="application/json" id="gp-history">@json($initialData['history'] ?? [])</script>
<div class="pg">
  <h1>Generate Payroll</h1>
  <p class="ds">Membuat data payroll berdasarkan rentang tanggal periode</p>

  <div class="box">
    <div class="hd"><span id="ttl">Periode Payroll</span><span class="lbl"><svg class="i" viewBox="0 0 16 16"><rect x="2" y="3" width="12" height="11" rx="1.5"/><path d="M2 6.5h12M5.5 1.5v3M10.5 1.5v3"/></svg><span id="bln"></span></span></div>
    <div class="bd">
      <div class="f"><label for="dr">Dari Tanggal</label><input class="fld" type="date" id="dr"></div>
      <div class="f"><label for="sd">Sampai Tanggal</label><input class="fld" type="date" id="sd"></div>
      <button type="button" class="btn go" id="go"><span class="gp-spinner" id="gp-spinner" aria-hidden="true" hidden></span><svg class="i" viewBox="0 0 16 16"><path d="M4 2.5l9 5.5-9 5.5z"/></svg><span id="gt">Generate</span></button>
    </div>
    <div class="hint">Default: tanggal 16 bulan lalu sampai tanggal 15 bulan ini.</div>
  </div>

  <div class="box" style="margin-bottom:0">
    <div class="hd"><span>Riwayat Generate</span></div>
    <table>
      <thead><tr><th class="ac">Status</th><th>Di-generate Oleh</th><th>Periode</th><th>Label Bulan</th><th>Waktu Generate</th><th class="ac">Aksi</th></tr></thead>
      <tbody id="tb"></tbody>
    </table>
  </div>
</div>

<div class="menu" id="gp-menu" role="menu" aria-label="Aksi riwayat generate payroll" hidden></div>
<template id="gp-chevron"><x-master-komponen::icon name="down" /></template>
<template id="gp-icon-view"><x-master-komponen::icon name="eye" /></template>
<template id="gp-icon-edit"><x-master-komponen::icon name="pencil" /></template>
<template id="gp-icon-delete"><x-master-komponen::icon name="trash-can" /></template>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
</div>
