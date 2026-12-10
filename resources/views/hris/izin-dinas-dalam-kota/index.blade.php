<div id="izin-dinas-dalam-kota">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <form class="pg" id="fm" autocomplete="off">
        <div class="stage" id="stage">
            <div class="fit">
                <div class="paper dk">
                    <div class="frm">
                        <div class="hd">
                            <img src="{{ asset('assets/logo-hamana-forms.png') }}" alt="Hamana Works">
                        </div>

                        <h1 class="tt">FORM IZIN DINAS DALAM KOTA</h1>

                        <div class="ib">
                            <div class="rw">
                                <label for="en">Nama</label>
                                <span>:</span>
                                <input class="u dt" id="en" readonly>
                            </div>
                            <div class="rw">
                                <label for="np">NPK</label>
                                <span>:</span>
                                <input class="u dt" id="np" readonly>
                            </div>
                            <div class="rw">
                                <label for="jb">Jabatan</label>
                                <span>:</span>
                                <input class="u dt" id="jb" readonly>
                            </div>
                            <div class="rw">
                                <label for="dt">Dept/ Bag</label>
                                <span>:</span>
                                <input class="u dt" id="dt" readonly>
                            </div>
                        </div>

                        <table class="tb">
                            <colgroup>
                                <col style="width: 112px">
                                <col style="width: 68px">
                                <col style="width: 68px">
                                <col>
                                <col style="width: 96px">
                                <col style="width: 96px">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>Hari/<br>Tanggal</th>
                                    <th>Dari<br>Jam</th>
                                    <th>Selesai<br>Jam</th>
                                    <th>Tujuan</th>
                                    <th>Langsung dr<br>Rumah (Ya/ Tdk)</th>
                                    <th>Kembali ke<br>Kantor ( Ya/ Tdk )</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><input type="date" aria-label="Hari/Tanggal baris 1"></td>
                                    <td><input class="tm" type="time" aria-label="Dari jam baris 1"></td>
                                    <td><input class="tm" type="time" aria-label="Selesai jam baris 1"></td>
                                    <td><input type="text" aria-label="Tujuan baris 1"></td>
                                    <td>
                                        <select class="ys" aria-label="Langsung dari rumah baris 1">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="ys" aria-label="Kembali ke kantor baris 1">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td><input type="date" aria-label="Hari/Tanggal baris 2"></td>
                                    <td><input class="tm" type="time" aria-label="Dari jam baris 2"></td>
                                    <td><input class="tm" type="time" aria-label="Selesai jam baris 2"></td>
                                    <td><input type="text" aria-label="Tujuan baris 2"></td>
                                    <td>
                                        <select class="ys" aria-label="Langsung dari rumah baris 2">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="ys" aria-label="Kembali ke kantor baris 2">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td><input type="date" aria-label="Hari/Tanggal baris 3"></td>
                                    <td><input class="tm" type="time" aria-label="Dari jam baris 3"></td>
                                    <td><input class="tm" type="time" aria-label="Selesai jam baris 3"></td>
                                    <td><input type="text" aria-label="Tujuan baris 3"></td>
                                    <td>
                                        <select class="ys" aria-label="Langsung dari rumah baris 3">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="ys" aria-label="Kembali ke kantor baris 3">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td><input type="date" aria-label="Hari/Tanggal baris 4"></td>
                                    <td><input class="tm" type="time" aria-label="Dari jam baris 4"></td>
                                    <td><input class="tm" type="time" aria-label="Selesai jam baris 4"></td>
                                    <td><input type="text" aria-label="Tujuan baris 4"></td>
                                    <td>
                                        <select class="ys" aria-label="Langsung dari rumah baris 4">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="ys" aria-label="Kembali ke kantor baris 4">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td><input type="date" aria-label="Hari/Tanggal baris 5"></td>
                                    <td><input class="tm" type="time" aria-label="Dari jam baris 5"></td>
                                    <td><input class="tm" type="time" aria-label="Selesai jam baris 5"></td>
                                    <td><input type="text" aria-label="Tujuan baris 5"></td>
                                    <td>
                                        <select class="ys" aria-label="Langsung dari rumah baris 5">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="ys" aria-label="Kembali ke kantor baris 5">
                                            <option value="" selected hidden></option>
                                            <option>Ya</option>
                                            <option>Tidak</option>
                                        </select>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <p class="kv">
                            <b>Kendaraan yang digunakan :</b>
                            <select id="kd" name="kendaraan" required aria-label="Kendaraan yang digunakan">
                                <option value="" selected hidden></option>
                                <option>Operasional</option>
                                <option>Pribadi</option>
                            </select>
                            <i>(pilih salah satu)</i>
                        </p>

                        <div class="kt2">
                            <b>Keterangan :</b>
                            <ul>
                                <li>Untuk tugas rutin atau tugas luar kota &gt; 3 kali dalam seminggu, maka formulir harus diserahkan ke Departemen HRD pada hari terakhir ybs bertugas di minggu tersebut.</li>
                                <li>Untuk tugas-tugas luar insidental, formulir harus diserahkan pada hari itu juga/keesokan harinya.</li>
                                <li>Formulir tugas luar dianggap tidak sah apabila tidak ada persetujuan dari atasan langsung/ pemberi tugas</li>
                            </ul>
                        </div>

                        <div class="sg2">
                            <div>
                                <p class="by">Dibuat oleh,</p>
                                <div class="sigw">
                                    <button type="button" class="sigb" id="sb" aria-haspopup="listbox" aria-label="Pilih tanda tangan">Pilih tanda tangan</button>
                                    <div class="mn" id="mn" role="listbox" hidden>
                                        <b>Pilih Tanda Tangan</b>
                                        <button type="button" role="option" id="mo">
                                            <span class="th"></span>
                                            <span id="mnm"></span>
                                        </button>
                                    </div>
                                </div>
                                <input class="u dt" id="n2" name="nama_jelas" type="text" placeholder="Nama jelas" aria-label="Nama pembuat">
                            </div>
                            <div>
                                <p class="by">Disetujui oleh,</p>
                                <div class="sigx" aria-hidden="true"></div>
                                <input class="u dt" id="n1" name="atasan_nama" type="text" placeholder="Nama jelas" aria-label="Nama atasan">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card att">
            <div class="ch">
                <h2 class="h">
                    <svg class="i" viewBox="0 0 16 16"><path d="M13 7.5l-5 5a3.2 3.2 0 01-4.5-4.5l5.5-5.5a2.1 2.1 0 013 3L6.5 11a1 1 0 01-1.5-1.5L10 4.5"/></svg>
                    Lampiran
                </h2>
                <span class="bdg" id="cnt">0 / 10 berkas</span>
            </div>
            <div class="cbd">
                <p class="note">Opsional. JPG, PNG, atau PDF. Maksimal 5 MB per berkas — foto besar otomatis dikompres.</p>
                <label class="opt"><input type="checkbox" id="ms">Lampiran akan menyusul</label>
                <div class="row">
                    <button type="button" class="btn bl" id="pb">Pilih Berkas</button>
                    <button type="button" class="btn" id="fb">
                        <svg class="i" viewBox="0 0 16 16"><path d="M2 5h2.5L6 3h4l1.5 2H14v8H2z"/><circle cx="8" cy="9" r="2.4"/></svg>
                        Ambil Foto
                    </button>
                </div>
                <input type="file" id="fp" accept="image/jpeg,image/png,application/pdf" multiple class="sr-only">
                <input type="file" id="fc" accept="image/*" capture="environment" class="sr-only">
                <p class="err" id="fe" hidden></p>
                <div class="fls" id="fls"></div>
                <p class="em" id="fem">Belum ada lampiran dipilih.</p>
            </div>
        </div>

        <div class="acts">
            <button type="button" class="btn" id="cetak">Cetak</button>
            <button type="button" class="btn" id="draft">Simpan Draft</button>
            <button type="submit" class="btn go" id="kirim">Pilih Penerima</button>
        </div>
    </form>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</div>
