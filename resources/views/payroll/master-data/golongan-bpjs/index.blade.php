@php($awal = app(\App\Services\Payroll\GetGolonganBpjsService::class)->handle())

<div id="payroll-golongan-bpjs">
<div class="pg">
  <div class="pg-head">
    <h1>Aturan Potongan BPJS</h1>
    <p class="ds">Kelola golongan potongan BPJS beserta komponen jaminan yang termasuk. Tekan Edit untuk mengubah data golongan.</p>
  </div>

  <div class="box">
    <div class="hd"><h2 id="t1">Tambah Golongan BPJS</h2><p>Isi kode dan nama golongan, lalu pilih komponen BPJS yang termasuk di dalamnya.</p></div>
    <div class="bd">
      <div class="g2">
        <div class="f"><label for="kode">Kode Golongan</label><input class="fld" id="kode" placeholder="Contoh: 1" autocomplete="off"></div>
        <div class="f"><label for="nama">Nama Golongan</label><input class="fld" id="nama" placeholder="Contoh: Golongan 1" autocomplete="off"></div>
      </div>
      <div class="f"><span class="lb">Komponen BPJS</span><div class="chips">
        <label class="chip"><input type="checkbox" data-c="jkk">JKK (Jaminan Kecelakaan Kerja)</label>
        <label class="chip"><input type="checkbox" data-c="jkm">JKM (Jaminan Kematian)</label>
        <label class="chip"><input type="checkbox" data-c="jht">JHT (Jaminan Hari Tua)</label>
        <label class="chip"><input type="checkbox" data-c="jp">JP (Jaminan Pensiun)</label>
        <label class="chip"><input type="checkbox" data-c="reg">BPJS Kesehatan Regular</label>
      </div></div>
      <div class="f"><label for="ket">Keterangan</label><textarea class="fld" id="ket" placeholder="Keterangan (opsional)"></textarea></div>
      <div class="ft">
        <button type="button" class="btn go" id="sv">
          <x-master-komponen::icon name="save" />
          <span>Simpan</span>
        </button>
        <button type="button" class="btn" id="rs">
          <x-master-komponen::icon name="undo" />
          <span>Reset</span>
        </button>
      </div>
    </div>
  </div>

  <div class="box">
    <div class="hd"><h2>Data Golongan BPJS</h2><p>Daftar golongan yang sudah tersimpan beserta komponen jaminannya.</p></div>
    <table>
      <thead><tr><th class="kd">Kode</th><th>Nama Golongan</th><th class="c">JKK</th><th class="c">JKM</th><th class="c">JHT</th><th class="c">JP</th><th class="c">BPJS Regular</th><th>Keterangan</th><th class="ac">Aksi</th></tr></thead>
      <tbody id="tb"></tbody>
    </table>
  </div>
</div>

<template id="ico-ok"><x-master-komponen::icon name="check" /></template>
<template id="ico-no"><x-master-komponen::icon name="minus" /></template>
<template id="ico-edit"><x-master-komponen::icon name="pencil" /></template>
<template id="ico-hapus"><x-master-komponen::icon name="trash-can" /></template>

<script type="application/json" id="golongan-bpjs-awal">@json($awal)</script>
</div>
