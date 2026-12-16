<div id="izin-cuti-atau-sakit">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <form class="pg" id="fm" autocomplete="off">
        <div class="stage" id="stage">
            <div class="fit">
                <div class="paper">
                    <div class="hd">
                        <img src="{{ asset('assets/logo-hamana-forms.png') }}" alt="Hamana Works">
                        <h1>{{ __('FORMULIR PERMINTAAN CUTI / SAKIT') }}</h1>
                    </div>

                    <div class="cb">
                        <label class="cbx"><input type="checkbox" name="jenis" value="Cuti Fullday">{{ __('Cuti Fullday') }}</label>
                        <label class="cbx"><input type="checkbox" name="jenis" value="Cuti Halfday">{{ __('Cuti Halfday') }}</label>
                    </div>

                    <div class="rw p">
                        <label for="t1">{{ __('Tanggal Cuti / Sakit') }}</label>
                        <span>:</span>
                        <input class="u" id="t1" name="tgl_mulai" type="date" required>
                        <label class="sm" for="t2">{{ __('Sampai') }}</label>
                        <input class="u" id="t2" name="tgl_sampai" type="date">
                    </div>
                    <div class="rw p">
                        <label for="w1">{{ __('Waktu') }}</label>
                        <span>:</span>
                        <input class="u" id="w1" name="waktu_mulai" type="time">
                        <label class="sm" for="w2">{{ __('Sampai') }}</label>
                        <input class="u" id="w2" name="waktu_sampai" type="time">
                    </div>
                    <div class="rw">
                        <label for="k1">{{ __('Tanggal Kembali Kerja') }}</label>
                        <span>:</span>
                        <input class="u" id="k1" name="tgl_kembali" type="date" required>
                    </div>
                    <div class="rw">
                        <label for="k2">{{ __('Waktu') }}</label>
                        <span>:</span>
                        <input class="u" id="k2" name="waktu_kembali" type="time">
                    </div>
                    <div class="rw">
                        <label for="kp">{{ __('Untuk Keperluan') }}</label>
                        <span>:</span>
                        <select class="u" id="kp" name="keperluan" required>
                            <option value="" selected hidden></option>
                            <option value="Sakit">{{ __('Sakit') }}</option>
                            <option value="Lainnya">{{ __('Lainnya') }}</option>
                        </select>
                    </div>
                    <div class="rw" id="lain" hidden>
                        <label for="kt">{{ __('Keterangan') }}</label>
                        <span>:</span>
                        <input class="u" id="kt" name="keterangan_lain" type="text" placeholder="{{ __('Tulis keperluan cuti') }}">
                    </div>

                    <div class="rd" id="sk">
                        <label class="rdo"><input type="radio" name="surat" value="Sertakan surat dokter">{{ __('Sertakan surat dokter') }}</label>
                        <label class="rdo"><input type="radio" name="surat" value="Surat dokter menyusul">{{ __('Surat dokter menyusul') }}</label>
                    </div>

                    <p class="kt">{{ __('Keterangan') }}</p>
                    <ol>
                        <li>
                            <span>1.</span>
                            <div>
                                <label for="al">{{ __('Selama menjalankan cuti / sakit saya beralamat di :') }}</label>
                                <textarea class="u" id="al" name="alamat" rows="2"></textarea>
                            </div>
                        </li>
                        <li>
                            <span>2.</span>
                            <p>{{ __('Apabila dalam 5 (lima) hari sejak tanggal tersebut saya tidak kembali tanpa pemberitahuan dan alasan yang kuat, maka saya dianggap telah mengundurkan diri dari perusahaan.') }}</p>
                        </li>
                    </ol>

                    <div class="sg">
                        <div class="col">
                            <p class="ttl">{{ __('Diketahui / disetujui :') }}<br>{{ __('Kepala Unit / Bagian') }}</p>
                            <div class="sigx" aria-hidden="true"></div>
                            <div class="par">
                                <span>(</span>
                                <input class="u c" id="n1" name="atasan_nama" type="text" placeholder="{{ __('Nama jelas') }}">
                                <span>)</span>
                            </div>
                            <div class="rw">
                                <label for="d1">{{ __('Tanggal') }}</label>
                                <span>:</span>
                                <input class="u" id="d1" name="atasan_tanggal" type="date">
                            </div>
                        </div>
                        <div class="col">
                            <div class="rw">
                                <label for="en">{{ __('Nama') }}</label>
                                <span>:</span>
                                <input class="u" id="en" readonly>
                            </div>
                            <div class="rw">
                                <label for="eb">{{ __('Bagian') }}</label>
                                <span>:</span>
                                <input class="u" id="eb" readonly>
                            </div>
                            <div class="rw">
                                <label for="ek">NIK</label>
                                <span>:</span>
                                <input class="u" id="ek" readonly>
                            </div>
                            <div class="sigw">
                                <button type="button" class="sigb" id="sb" aria-haspopup="listbox" aria-label="{{ __('Pilih tanda tangan') }}">{{ __('Pilih tanda tangan') }}</button>
                                <div class="mn" id="mn" role="listbox" hidden>
                                    <b>{{ __('Pilih Tanda Tangan') }}</b>
                                    <button type="button" role="option" id="mo">
                                        <span class="th"></span>
                                        <span id="mnm"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="par">
                                <span>(</span>
                                <input class="u c" id="n2" name="nama_jelas" type="text" placeholder="{{ __('Nama jelas') }}">
                                <span>)</span>
                            </div>
                            <div class="rw">
                                <label for="d2">{{ __('Tanggal') }}</label>
                                <span>:</span>
                                <input class="u" id="d2" name="tanggal_ttd" type="date">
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
                    <span id="att-t">{{ __('Lampiran') }}</span>
                </h2>
                <span class="bdg" id="cnt">0 / 10 {{ __('berkas') }}</span>
            </div>
            <div class="cbd">
                <p class="note" id="att-n">{{ __('Opsional. JPG, PNG, atau PDF. Maksimal 5 MB per berkas — foto besar otomatis dikompres.') }}</p>
                <label class="opt"><input type="checkbox" id="ms">{{ __('Lampiran akan menyusul') }}</label>
                <div class="row">
                    <button type="button" class="btn bl" id="pb">{{ __('Pilih Berkas') }}</button>
                    <button type="button" class="btn" id="fb">
                        <svg class="i" viewBox="0 0 16 16"><path d="M2 5h2.5L6 3h4l1.5 2H14v8H2z"/><circle cx="8" cy="9" r="2.4"/></svg>
                        {{ __('Ambil Foto') }}
                    </button>
                </div>
                <input type="file" id="fp" accept="image/jpeg,image/png,application/pdf" multiple class="sr-only">
                <input type="file" id="fc" accept="image/*" capture="environment" class="sr-only">
                <p class="err" id="fe" hidden></p>
                <div class="fls" id="fls"></div>
                <p class="em" id="fem">{{ __('Belum ada lampiran dipilih.') }}</p>
            </div>
        </div>

        <div class="acts">
            <button type="button" class="btn" id="cetak">{{ __('Cetak') }}</button>
            <button type="button" class="btn" id="draft">{{ __('Simpan Draft') }}</button>
            <button type="submit" class="btn go" id="kirim">{{ __('Pilih Penerima') }}</button>
        </div>
    </form>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</div>
