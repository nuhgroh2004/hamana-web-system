@php($awal = app(\App\Services\Payroll\GetLainLainService::class)->handle())

<div id="payroll-data-lain-lain">
<div class="pg">

  <!-- Header Halaman Utama -->
  <div class="pg-head">
    <h1>Tunjangan Lain-lain</h1>
    <p class="ds">Catat tunjangan lain-lain karyawan per periode (project, kompensasi, others, THR, bonus), manual atau lewat berkas Excel.</p>
  </div>

  <!-- Card 1: Tambah / Edit Tunjangan Lain-lain -->
  <div class="box">
    <div class="hd">
      <div>
        <h2 id="t1">Tambah tunjangan lain-lain</h2>
        <p>Pilih karyawan dan periode, lalu isi nominal tunjangan. Kolom yang kosong dianggap 0 dan keterangan muncul saat nominalnya diisi.</p>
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
      </div>

      <div class="fr f-money">
        <div class="f" data-f="pro">
          <label for="f-pro">Project (Rp)</label>
          <input class="fld n" type="number" id="f-pro" min="0" step="any" placeholder="0">
          <input class="fld ketin" type="text" id="f-ketp" maxlength="255" placeholder="Keterangan project" autocomplete="off" hidden>
          <div class="er"></div>
        </div>

        <div class="f" data-f="kom">
          <label for="f-kom">Kompensasi</label>
          <div class="kom">
            <select class="fld kom-mode" id="f-kom-mode" aria-label="Jenis kompensasi">
              <option value="kompensasi">Rp</option>
              <option value="pkwt">PKWT</option>
            </select>
            <input class="fld n" type="number" id="f-kom" min="0" step="any" placeholder="0">
          </div>
          <input class="fld ketin" type="text" id="f-ketk" maxlength="255" placeholder="Keterangan kompensasi" autocomplete="off" hidden>
          <div class="er"></div>
        </div>

        <div class="f" data-f="oth">
          <label for="f-oth">Others (Rp)</label>
          <input class="fld n" type="number" id="f-oth" min="0" step="any" placeholder="0">
          <input class="fld ketin" type="text" id="f-keto" maxlength="255" placeholder="Keterangan others" autocomplete="off" hidden>
          <div class="er"></div>
        </div>

        <div class="f" data-f="thr">
          <label for="f-thr">THR (Rp)</label>
          <input class="fld n" type="number" id="f-thr" min="0" step="any" placeholder="0">
          <input class="fld ketin" type="text" id="f-ketthr" maxlength="255" placeholder="Keterangan THR" autocomplete="off" hidden>
          <div class="er"></div>
        </div>

        <div class="f" data-f="bon">
          <label for="f-bon">Bonus (Rp)</label>
          <input class="fld n" type="number" id="f-bon" min="0" step="any" placeholder="0">
          <input class="fld ketin" type="text" id="f-ketbon" maxlength="255" placeholder="Keterangan bonus" autocomplete="off" hidden>
          <div class="er"></div>
        </div>
      </div>

      <div class="ft">
        <button type="button" class="btn go" id="sub">Simpan</button>
        <button type="button" class="btn" id="rs">Reset</button>
      </div>
    </div>
  </div>

  <!-- Card 2: Import Data Tunjangan Lain-lain -->
  <div class="box">
    <div class="hd">
      <div>
        <h2>Import data tunjangan lain-lain (Excel)</h2>
        <p>Format kolom: NIK, Nama Karyawan, Bulan (1-12 atau nama bulan), Tahun, Project, Kompensasi, Others, THR, Bonus, lalu kolom keterangan opsional. Isi nominal dalam rupiah.</p>
      </div>
      <a class="btn bl" id="tpl" href="{{ url('/api/tunjangan-lain-lain/template') }}">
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

  <!-- Card 3: Data Tunjangan Lain-lain Karyawan -->
  <div class="box">
    <div class="hd">
      <h2>Data tunjangan lain-lain karyawan</h2>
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
            <th class="no" rowspan="2">No</th>
            <th rowspan="2">Detail Karyawan</th>
            <th class="pd" rowspan="2">Periode</th>
            <th class="grp" colspan="5">Tunjangan Lain-lain (Rp)</th>
            <th class="tg" rowspan="2">Tanggal Input</th>
            <th class="ac" rowspan="2">Aksi</th>
          </tr>
          <tr>
            <th class="amt sub">Project</th>
            <th class="amt sub">Kompensasi</th>
            <th class="amt sub">Others</th>
            <th class="amt sub">THR</th>
            <th class="amt sub">Bonus</th>
          </tr>
        </thead>
        <tbody id="tb"></tbody>
      </table>
    </div>
  </div>

</div>

<template id="ico-edit"><x-master-komponen::icon name="pencil" /></template>
<template id="ico-hapus"><x-master-komponen::icon name="trash-can" /></template>

<script type="application/json" id="lain-lain-awal">@json($awal)</script>
<x-import-preview />
</div>
