@php($awal = app(\App\Services\Payroll\GetAdjustmentService::class)->handle())

<div id="payroll-data-adjustment">
<div class="pg">

  <!-- Header Halaman Utama -->
  <div class="pg-head">
    <h1>Data Adjustment</h1>
    <p class="ds">Catat adjustment proporsional dan deduction karyawan per periode, manual atau lewat berkas Excel.</p>
  </div>

  <!-- Card 1: Tambah / Edit Adjustment -->
  <div class="box">
    <div class="hd">
      <div>
        <h2 id="t1">Tambah adjustment</h2>
        <p>Pilih karyawan dan periode, lalu isi nominal adjustment. Kolom yang kosong dianggap 0.</p>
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
            <div class="cb-menu">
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

        <div class="f" data-f="pro">
          <label for="f-pro">Adjustment Proporsional (Rp)</label>
          <input class="fld n" type="number" id="f-pro" step="any" placeholder="0">
          <div class="er"></div>
        </div>
      </div>

      <div class="fr f2">
        <div class="f" data-f="ded">
          <label for="f-ded">Adjustment Deduction (Rp)</label>
          <div class="ded">
            <select class="fld ded-jenis" id="f-jenis" aria-label="Jenis adjustment deduction">
              <option value="potong">Pengurangan (-)</option>
              <option value="tambah">Penambahan (+)</option>
            </select>
            <input class="fld n" type="number" id="f-ded" min="0" step="any" placeholder="0">
          </div>
          <div class="er"></div>
        </div>

        <div class="f" data-f="ketp">
          <label for="f-ketp">Keterangan Proporsional</label>
          <input class="fld" type="text" id="f-ketp" maxlength="255" placeholder="Opsional" autocomplete="off">
        </div>

        <div class="f" data-f="ketd">
          <label for="f-ketd">Keterangan Deduction</label>
          <input class="fld" type="text" id="f-ketd" maxlength="255" placeholder="Opsional" autocomplete="off">
        </div>
      </div>

      <div class="ft">
        <button type="button" class="btn go" id="sub">Simpan</button>
        <button type="button" class="btn" id="rs">Reset</button>
      </div>
    </div>
  </div>

  <!-- Card 2: Import Data Adjustment -->
  <div class="box">
    <div class="hd">
      <div>
        <h2>Import data adjustment (Excel)</h2>
        <p>Format kolom: NIK, Nama Karyawan, Bulan (1-12 atau nama bulan), Tahun, Adjustment Proporsional, Adjustment Deduction, Ket Proporsional, Ket Deduction. Isi deduction negatif untuk penambahan.</p>
      </div>
      <a class="btn bl" id="tpl" href="{{ url('/api/adjustment/template') }}">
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

  <!-- Card 3: Data Adjustment Karyawan -->
  <div class="box">
    <div class="hd">
      <h2>Data Adjustment Karyawan</h2>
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
            <th>Proporsional (Rp)</th>
            <th>Deduction / Penambahan (Rp)</th>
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

<script type="application/json" id="adjustment-awal">@json($awal)</script>
</div>
