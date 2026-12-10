@php($awal = app(\App\Services\Payroll\GetDaftarPayrollPegawaiService::class)->handle())

<div id="payroll-master-data-pegawai">
<!-- Halaman Kelola Data Pegawai tanpa sidebar/navbar. Pasang di dalam layout sistem Anda. -->
<div class="pg">
  <div class="top">
    <h1>Kelola Data Pegawai</h1>
    <div class="acts">
      <button type="button" class="btn" id="ex"><svg class="i" viewBox="0 0 16 16"><path d="M8 2v8M4.5 7L8 10.5 11.5 7M2.5 13.5h11"/></svg>Export Data (Excel)</button>
      <button type="button" class="btn" id="im"><svg class="i" viewBox="0 0 16 16"><path d="M8 10.5v-8M4.5 6L8 2.5 11.5 6M2.5 13.5h11"/></svg>Import</button>
      <input type="file" id="fi" accept=".xlsx" hidden>
    </div>
  </div>

  <div class="stats">
    <div class="st"><span>Aktif</span><b id="sa"></b></div>
    <div class="st"><span>Tidak aktif</span><b id="sn"></b></div>
  </div>

  <div class="box">
    <div class="tl">
      <div class="sw"><svg class="i" viewBox="0 0 16 16"><circle cx="7" cy="7" r="4.5"/><path d="M10.5 10.5L14 14"/></svg><input class="fld" id="q" type="search" placeholder="Cari nama, NIK, email, atau rekening" autocomplete="off"></div>
      <div class="seg" id="sg"><button type="button" data-f="all">Semua</button><button type="button" data-f="aktif" class="on">Aktif</button><button type="button" data-f="off">Tidak aktif</button></div>
      <select class="fld srt" id="sr" aria-label="Urutkan"></select>
    </div>
    <table>
      <thead><tr>
        <th class="s" data-k="nama">Pegawai<span class="so"></span></th>
        <th class="s" data-k="nik">NIK<span class="so"></span></th>
        <th class="s" data-k="rek">No. Rekening<span class="so"></span></th>
        <th class="s" data-k="aktif">Status<span class="so"></span></th>
        <th class="s r" data-k="gaji">Gaji Pokok<span class="so"></span></th>
        <th>Aksi</th>
      </tr></thead>
      <tbody id="tb"></tbody>
    </table>
  </div>
</div>

<div class="pov" id="dlg" hidden>
<div class="pdlg" role="dialog" aria-modal="true" aria-labelledby="dt">
  <form id="df">
    <div class="dh">
      <h2 id="dt">Edit Data Payroll</h2>
      <button type="button" class="mx" id="dx" aria-label="Tutup"><x-master-komponen::icon name="x-lg" /></button>
    </div>
    <div class="db">
      <div class="fg"><label for="f-bpjs">Gol. BPJS</label><input class="fld" id="f-bpjs" maxlength="100" autocomplete="off"></div>
      <div class="fg"><label for="f-gaji">Gaji Pokok (Rp)</label><input class="fld" id="f-gaji" type="text" inputmode="numeric" autocomplete="off" data-num></div>
      <div class="fg"><label for="f-prof">Profesional/Keahlian (Rp)</label><input class="fld" id="f-prof" type="text" inputmode="numeric" autocomplete="off" data-num></div>
      <div class="fg"><label for="f-pos">Position/Jabatan (Rp)</label><input class="fld" id="f-pos" type="text" inputmode="numeric" autocomplete="off" data-num></div>
      <div class="fg"><label for="f-ext">External PR Allowance (Rp)</label><input class="fld" id="f-ext" type="text" inputmode="numeric" autocomplete="off" data-num></div>
      <div class="fg"><label for="f-add">Add Job (Rp)</label><input class="fld" id="f-add" type="text" inputmode="numeric" autocomplete="off" data-num></div>
      <div class="fg"><label for="f-trans">Transport/Day (Rp)</label><input class="fld" id="f-trans" type="text" inputmode="numeric" autocomplete="off" data-num></div>
      <div class="fg"><label for="f-lunch">Lunch/Day (Rp)</label><input class="fld" id="f-lunch" type="text" inputmode="numeric" autocomplete="off" data-num></div>
      <div class="fg"><label for="f-perf">Performance (Rp)</label><input class="fld" id="f-perf" type="text" inputmode="numeric" autocomplete="off" data-num></div>
    </div>
    <div class="df">
      <button type="button" class="btn" id="dx2">Batal</button>
      <button type="submit" class="btn go" id="ds">Simpan</button>
    </div>
  </form>
</div>
</div>

<script type="application/json" id="payroll-pegawai-awal">@json($awal)</script>
</div>
