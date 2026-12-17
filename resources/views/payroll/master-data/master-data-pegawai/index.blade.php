@php($awal = app(\App\Services\Payroll\GetDaftarPayrollPegawaiService::class)->handle())
@php($golonganBpjs = app(\App\Services\Payroll\GetGolonganBpjsService::class)->handle())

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
      <div class="dav" id="dav">AM</div>
      <div class="dhi">
        <h2 id="dt">Edit Payroll</h2>
        <p id="dsub"></p>
      </div>
      <span class="bg" id="dst">Aktif</span>
      <button type="button" class="mx" id="dx" aria-label="Tutup"><x-master-komponen::icon name="x-lg" /></button>
    </div>
    <div class="db">
      <section class="sec">
        <h3>Informasi dasar</h3>
        <p>Golongan BPJS dan gaji pokok pegawai.</p>
        <div class="g2">
          <div class="fg"><label for="fb-btn">Gol. BPJS</label>
            <div class="sel">
              <button type="button" class="fld selb" id="fb-btn" aria-haspopup="listbox" aria-expanded="false">
                <span id="fb-lbl">--Pilih--</span>
                <x-master-komponen::icon name="down" />
              </button>
              <div class="mn" id="fb-menu" role="listbox" aria-labelledby="fb-btn" hidden></div>
              <select id="f-bpjs" hidden tabindex="-1" aria-hidden="true">
                <option value="">--Pilih--</option>
                @foreach ($golonganBpjs as $golongan)
                  <option value="{{ $golongan['kode'] }}">{{ $golongan['nama'] }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="fg"><label for="f-gaji">Gaji Pokok</label><div class="rp"><span>Rp</span><input class="fld" id="f-gaji" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
        </div>
      </section>

      <section class="sec">
        <h3>Tunjangan</h3>
        <p>Komponen tetap yang dibayarkan setiap bulan.</p>
        <div class="g2">
          <div class="fg"><label for="f-prof">Profesional / Keahlian</label><div class="rp"><span>Rp</span><input class="fld" id="f-prof" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
          <div class="fg"><label for="f-pos">Position / Jabatan</label><div class="rp"><span>Rp</span><input class="fld" id="f-pos" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
          <div class="fg"><label for="f-ext">External PR Allowance</label><div class="rp"><span>Rp</span><input class="fld" id="f-ext" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
          <div class="fg"><label for="f-add">Add Job</label><div class="rp"><span>Rp</span><input class="fld" id="f-add" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
        </div>
      </section>

      <section class="sec">
        <h3>Harian &amp; kinerja</h3>
        <p>Dihitung berdasarkan hari kerja dan penilaian kinerja.</p>
        <div class="g2">
          <div class="fg"><label for="f-trans">Transport / Hari</label><div class="rp"><span>Rp</span><input class="fld" id="f-trans" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
          <div class="fg"><label for="f-lunch">Lunch / Hari</label><div class="rp"><span>Rp</span><input class="fld" id="f-lunch" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
          <div class="fg"><label for="f-perf">Performance</label><div class="rp"><span>Rp</span><input class="fld" id="f-perf" type="text" inputmode="numeric" autocomplete="off" data-num></div></div>
        </div>
      </section>

      <section class="sec">
        <h3>Dependent</h3>
        <p>Nama tanggungan dan status aktifnya.</p>
        <div class="g2">
          <div class="fg">
            <label for="f-dep1">Dependent 1</label>
            <div class="dep">
              <input class="fld" id="f-dep1" type="text" maxlength="100" autocomplete="off">
              <label class="ck" for="f-dep1-aktif"><input type="checkbox" id="f-dep1-aktif" aria-label="Dependent 1 aktif"><span>Aktif</span></label>
            </div>
          </div>
          <div class="fg">
            <label for="f-dep2">Dependent 2</label>
            <div class="dep">
              <input class="fld" id="f-dep2" type="text" maxlength="100" autocomplete="off">
              <label class="ck" for="f-dep2-aktif"><input type="checkbox" id="f-dep2-aktif" aria-label="Dependent 2 aktif"><span>Aktif</span></label>
            </div>
          </div>
          <div class="fg">
            <label for="f-dep3">Dependent 3</label>
            <div class="dep">
              <input class="fld" id="f-dep3" type="text" maxlength="100" autocomplete="off">
              <label class="ck" for="f-dep3-aktif"><input type="checkbox" id="f-dep3-aktif" aria-label="Dependent 3 aktif"><span>Aktif</span></label>
            </div>
          </div>
        </div>
      </section>
    </div>
    <div class="df">
      <button type="button" class="btn" id="dx2">Batal</button>
      <button type="submit" class="btn go" id="ds">Simpan perubahan</button>
    </div>
  </form>
</div>
</div>

<script type="application/json" id="payroll-pegawai-awal">@json($awal)</script>
<x-import-preview />
</div>
