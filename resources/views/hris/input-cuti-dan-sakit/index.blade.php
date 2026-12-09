<div id="input-cuti-dan-sakit">
    <div class="pg">
        <h1>Input Cuti dan Sakit</h1>
        <p class="ds">Klik baris karyawan untuk mengisi riwayat cuti atau sakit.</p>

        <div class="tbar">
            <label class="srch">
                <svg class="i" viewBox="0 0 16 16" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="M10.5 10.5L14 14"/></svg>
                <input class="fld" id="q" type="search" placeholder="Cari nama / NIK / departemen…" autocomplete="off" aria-label="Cari nama / NIK / departemen">
            </label>
        </div>

        <div class="box">
            <div class="tw" id="tw">
                <table class="rt">
                    <thead>
                        <tr>
                            <th>NIK</th>
                            <th>Nama</th>
                            <th>Departemen</th>
                            <th>Jabatan</th>
                            <th>Posisi</th>
                            <th>Cuti terpakai</th>
                            <th>Periode</th>
                            <th>Berlaku sampai</th>
                        </tr>
                    </thead>
                    <tbody id="rows"></tbody>
                </table>
            </div>
            <div class="empty" id="empty" hidden>Tidak ada data</div>
            <div class="ft">
                <span id="pTxt"></span>
                <div class="pgn">
                    <button type="button" class="btn sm" id="bPrev" disabled>‹ Sebelumnya</button>
                    <button type="button" class="btn sm" id="bNext" disabled>Berikutnya ›</button>
                </div>
            </div>
        </div>

        <p class="note">Riwayat cuti dan sakit tersimpan di server dan otomatis tampil pada kolom <b>status absensi</b> dan <b>keterangan</b> di modul Absensi (Hari Ini dan Tabel). <b>Cuti terpakai</b> sementara ditampilkan <b>0/8</b> untuk semua karyawan.</p>
    </div>

    <!-- Modal input -->
    <div class="ov" id="mIn" hidden>
        <div class="md lg" role="dialog" aria-modal="true" aria-labelledby="inT">
            <div class="mh">
                <h2 id="inT"></h2>
                <button type="button" class="mx" data-x aria-label="Tutup">✕</button>
            </div>
            <div class="mb">
                <div class="info" id="inBal"></div>

                <label for="jenis">Jenis</label>
                <select class="fld" id="jenis">
                    <optgroup label="Cuti">
                        <option value="Cuti Tahunan">Cuti Tahunan — mengurangi hak cuti</option>
                        <option value="Cuti Setengah Hari">Cuti Setengah Hari — mengurangi hak cuti</option>
                        <option value="Cuti Alasan Penting">Cuti Alasan Penting — tidak mengurangi hak cuti</option>
                        <option value="Cuti Haid">Cuti Haid (Full Day) — tidak mengurangi hak cuti</option>
                        <option value="Cuti Haid Setengah Hari">Cuti Haid (Setengah Hari) — tidak mengurangi hak cuti</option>
                        <option value="Cuti Melahirkan">Cuti Melahirkan — tidak mengurangi hak cuti</option>
                    </optgroup>
                    <optgroup label="Sakit">
                        <option value="Sakit">Sakit (Full Day) — mengurangi hak cuti</option>
                        <option value="Sakit Setengah Hari">Sakit (Setengah Hari) — mengurangi hak cuti</option>
                        <option value="Sakit Dengan Surat Dokter">Sakit (Full Day, dengan surat dokter) — tidak mengurangi hak cuti</option>
                        <option value="Sakit Setengah Hari Dokter">Sakit (Setengah Hari, dengan surat dokter) — tidak mengurangi hak cuti</option>
                    </optgroup>
                </select>

                <div class="g2">
                    <div>
                        <label for="d1" id="lD1">Tanggal mulai</label>
                        <input class="fld" type="date" id="d1">
                    </div>
                    <div id="wD2">
                        <label for="d2">Tanggal selesai</label>
                        <input class="fld" type="date" id="d2">
                    </div>
                    <div id="wJ1" hidden>
                        <label for="j1" id="lJ1">Jam mulai</label>
                        <input class="fld" type="time" id="j1">
                    </div>
                    <div id="wJ2" hidden>
                        <label for="j2" id="lJ2">Jam selesai</label>
                        <input class="fld" type="time" id="j2">
                    </div>
                </div>

                <div class="info" id="calc"></div>
                <div id="inRiwayat"></div>
            </div>
            <div class="mf">
                <button type="button" class="btn" data-x>Batal</button>
                <button type="button" class="btn go" id="bSave">Simpan</button>
            </div>
        </div>
    </div>
</div>
