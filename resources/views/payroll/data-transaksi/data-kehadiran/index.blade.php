@php
    $bulan = (int) request()->query('bulan', now()->month);
    $tahun = (int) request()->query('tahun', now()->year);
    $awal = app(\App\Services\Payroll\GetKehadiranService::class)->handle($bulan, $tahun);
@endphp

<div id="payroll-data-kehadiran">
<div class="pg">

  <!-- Header Halaman Utama -->
  <div class="pg-head">
    <h1>Data Kehadiran</h1>
    <p class="ds">Kelola jumlah kehadiran karyawan per bulan.</p>
  </div>

  <!-- Card 1: Import Data Kehadiran (Excel) -->
  <div class="box">
    <div class="hd">
      <div>
        <h2>Import data kehadiran (Excel)</h2>
        <p>Format kolom: NIK, Nama Karyawan, Jumlah Kehadiran. Periode mengikuti bulan yang dipilih.</p>
      </div>
      <a class="btn bl" id="tpl" href="{{ url('/api/kehadiran/template?bulan='.$bulan.'&tahun='.$tahun) }}">
        <x-master-komponen::icon name="download" /><span>Download Template</span>
      </a>
    </div>
    <div class="bd">
      <div class="fb imp">
        <input class="fld" type="file" id="file-imp" accept=".xlsx" style="max-width:340px" aria-label="Pilih file Excel">
        <button type="button" class="btn go" id="btn-imp">
          <x-master-komponen::icon name="upload" /><span>Import</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Card 2: Data Kehadiran Karyawan -->
  <div class="box">
    <div class="hd">
      <div>
        <h2>Data Kehadiran Karyawan</h2>
      </div>
      <span class="lbl">
        <x-master-komponen::icon name="clock" />
        <span id="lbl-cnt">0 karyawan</span>
      </span>
    </div>

    <!-- Baris Pencarian, Periode & Tombol Tambah Manual -->
    <div class="bd" style="border-bottom:1px solid var(--bd)">
      <div class="bar">
        <div class="srch">
          <input class="fld" id="q" type="search" placeholder="Cari nama atau NIK karyawan..." autocomplete="off">
        </div>
        <input class="fld mon" type="month" id="periode" aria-label="Periode kehadiran">
        <button type="button" class="btn sm" id="btn-toggle-add">
          <x-master-komponen::icon name="plus" /><span>Tambah Manual</span>
        </button>
      </div>
    </div>

    <!-- Panel Tambah Kehadiran Manual -->
    <div class="add-box" id="add-box" hidden>
      <div class="f">
        <label id="m-emp-lbl">Karyawan tidak aktif</label>
        <div class="cb" id="cb">
          <button type="button" class="cb-btn" id="cb-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="m-emp-lbl">
            <span class="cb-val ph" id="cb-val">-- Pilih karyawan --</span>
            <x-master-komponen::icon name="down" />
          </button>
          <div class="cb-menu">
            <div class="cb-sw">
              <input type="search" class="cb-s" id="cb-s" placeholder="Cari nama atau NIK karyawan..." autocomplete="off">
            </div>
            <div class="cb-list" id="cb-list" role="listbox" aria-labelledby="m-emp-lbl"></div>
          </div>
        </div>
        <div class="er" id="m-emp-er"></div>
      </div>
      <div class="f">
        <label for="m-jml">Jumlah Hadir</label>
        <input class="fld n" type="number" id="m-jml" min="0" max="31" step="1" placeholder="0">
      </div>
      <button type="button" class="btn go" id="m-save">
        <x-master-komponen::icon name="save" /><span>Simpan</span>
      </button>
      <button type="button" class="btn" id="m-cancel">Batal</button>
    </div>

    <!-- Tabel Data Kehadiran -->
    <div class="tw">
      <table>
        <thead>
          <tr>
            <th class="no">No.</th>
            <th>Detail Karyawan</th>
            <th>Periode</th>
            <th>Jumlah Kehadiran</th>
            <th>Tgl. Input</th>
          </tr>
        </thead>
        <tbody id="tb"></tbody>
      </table>
    </div>
  </div>

</div>

<template id="ico-hapus"><x-master-komponen::icon name="trash-can" /></template>

<script type="application/json" id="kehadiran-awal">@json($awal)</script>
<x-import-preview />
</div>
