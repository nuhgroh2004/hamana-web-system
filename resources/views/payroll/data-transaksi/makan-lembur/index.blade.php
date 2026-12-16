@php($awal = app(\App\Services\Payroll\GetMakanLemburService::class)->handle())

<div id="payroll-makan-lembur">
<div class="pg">

  <!-- Header Halaman Utama -->
  <div class="pg-head">
    <h1>Data Makan Lembur</h1>
    <p class="ds">Kelola data uang makan lembur karyawan berdasarkan periode gaji</p>
  </div>

  <!-- Card 1: Tambah / Edit Makan Lembur -->
  <div class="box">
    <div class="hd">
      <div>
        <h2 id="t1">Tambah makan lembur</h2>
        <p>Pilih karyawan dan periode gaji, lalu isi jumlah uang makan lembur untuk periode tersebut.</p>
      </div>
    </div>
    <div class="bd">
      <div class="fr f1">
        <div class="f" data-f="emp">
          <label id="emp-lbl">Pilih Karyawan <span class="req">*)</span></label>
          <div class="cb" id="cb">
            <button type="button" class="cb-btn" id="cb-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="emp-lbl">
              <span class="cb-val ph" id="cb-val">--Pilih Karyawan--</span>
              <x-master-komponen::icon name="down" />
            </button>
            <div class="cb-menu" id="cb-menu">
              <div class="cb-sw">
                <input type="search" class="cb-s" id="cb-s" placeholder="Cari nama atau NIK karyawan..." autocomplete="off">
              </div>
              <div class="cb-list" id="cb-list" role="listbox" aria-labelledby="emp-lbl"></div>
            </div>
          </div>
          <div class="er"></div>
        </div>

        <div class="f" data-f="bl">
          <label for="f-bl-btn">Periode Gaji (Bulan) <span class="req">*)</span></label>
          <div class="cb dd" id="dd-f-bl">
            <select class="fld" id="f-bl" hidden></select>
            <button type="button" class="cb-btn" id="f-bl-btn" aria-haspopup="listbox" aria-expanded="false">
              <span class="cb-val" id="f-bl-val"></span>
              <x-master-komponen::icon name="down" />
            </button>
            <div class="cb-menu">
              <div class="cb-list" id="f-bl-list" role="listbox"></div>
            </div>
          </div>
        </div>

        <div class="f" data-f="th">
          <label for="f-th-btn">Tahun <span class="req">*)</span></label>
          <div class="cb dd" id="dd-f-th">
            <select class="fld" id="f-th" hidden></select>
            <button type="button" class="cb-btn" id="f-th-btn" aria-haspopup="listbox" aria-expanded="false">
              <span class="cb-val" id="f-th-val"></span>
              <x-master-komponen::icon name="down" />
            </button>
            <div class="cb-menu">
              <div class="cb-list" id="f-th-list" role="listbox"></div>
            </div>
          </div>
        </div>

        <div class="f" data-f="jml">
          <label for="f-jml">Jumlah <span class="req">*)</span></label>
          <input class="fld n" type="number" id="f-jml" min="0" step="any" placeholder="0">
          <div class="er"></div>
        </div>
      </div>

      <div class="ft">
        <button type="button" class="btn go" id="sub">Simpan</button>
        <button type="button" class="btn" id="rs">Reset</button>
      </div>
    </div>
  </div>

  <!-- Card 2: Import Data Makan Lembur -->
  <div class="box">
    <div class="hd">
      <div>
        <h2>Import data makan lembur (Excel)</h2>
        <p>Format kolom: NIK, Nama Karyawan, Bulan (1-12 atau nama bulan), Tahun, Jumlah.</p>
      </div>
      <a class="btn bl" id="tpl" href="{{ url('/api/makan-lembur/template') }}">
        <x-master-komponen::icon name="download" /><span>Download Template</span>
      </a>
    </div>
    <div class="bd">
      <div class="fb imp" style="align-items:center">
        <input class="fld" type="file" id="file" accept=".xlsx" style="max-width:340px" aria-label="Pilih file Excel">
        <button type="button" class="btn go" id="imp">
          <x-master-komponen::icon name="upload" /><span>Import</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Card 3: Data Makan Lembur Karyawan -->
  <div class="box">
    <div class="hd">
      <h2>Data Makan Lembur Karyawan</h2>
      <a class="btn" id="exp" href="{{ url('/api/makan-lembur/export') }}">
        <x-master-komponen::icon name="download" /><span>Export Excel</span>
      </a>
    </div>
    <div class="bd" style="border-bottom:1px solid var(--bd)">
      <div class="fr f3">
        <div class="f">
          <label for="q">Cari Nama Karyawan</label>
          <input class="fld" id="q" type="search" placeholder="Ketik nama atau NIK karyawan..." autocomplete="off">
        </div>
        <div class="f">
          <label for="bl-btn">Bulan</label>
          <div class="cb dd" id="dd-bl">
            <select class="fld" id="bl" hidden></select>
            <button type="button" class="cb-btn" id="bl-btn" aria-haspopup="listbox" aria-expanded="false">
              <span class="cb-val" id="bl-val"></span>
              <x-master-komponen::icon name="down" />
            </button>
            <div class="cb-menu">
              <div class="cb-list" id="bl-list" role="listbox"></div>
            </div>
          </div>
        </div>
        <div class="f">
          <label for="th-btn">Tahun</label>
          <div class="cb dd" id="dd-th">
            <select class="fld" id="th" hidden></select>
            <button type="button" class="cb-btn" id="th-btn" aria-haspopup="listbox" aria-expanded="false">
              <span class="cb-val" id="th-val"></span>
              <x-master-komponen::icon name="down" />
            </button>
            <div class="cb-menu">
              <div class="cb-list" id="th-list" role="listbox"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="tw">
      <table>
        <thead>
          <tr>
            <th class="no">No.</th>
            <th>Detail Karyawan</th>
            <th>Periode</th>
            <th>Jumlah</th>
            <th>Tgl. Input</th>
            <th class="ac">Aksi</th>
          </tr>
        </thead>
        <tbody id="tb"></tbody>
      </table>
    </div>
  </div>

</div>

<template id="ico-edit"><x-master-komponen::icon name="pencil" /></template>
<template id="ico-hapus"><x-master-komponen::icon name="trash-can" /></template>

<script type="application/json" id="makan-lembur-awal">@json($awal)</script>
<x-import-preview />
</div>
