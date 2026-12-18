<div id="permohonan-tidak-memperpanjang-kontrak">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <form class="pg" id="fm" autocomplete="off">
        <div class="stage" id="stage">
            <div class="fit">
                <div class="paper">
                    <div class="hd">
                        <img src="{{ asset('assets/logo-hamana-forms.png') }}" alt="Hamana Works">
                    </div>

                    <h1 class="ttl">{{ __('PEMBERITAHUAN TIDAK MEMPERPANJANG KONTRAK') }}</h1>

                    <h2 class="sh">{{ __('DATA KARYAWAN') }}</h2>
                    <div class="g2">
                        <div class="rw">
                            <label for="nama">{{ __('Nama') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="nama" name="nama" type="text" readonly>
                        </div>
                        <div class="rw">
                            <label for="nik">NIK</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="nik" name="nik" type="text" readonly>
                        </div>
                        <div class="rw">
                            <label for="jabatan">{{ __('Jabatan') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="jabatan" name="jabatan" type="text" readonly>
                        </div>
                        <div class="rw">
                            <label for="departemen">{{ __('Departemen') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="departemen" name="departemen" type="text" placeholder="{{ __('Nama departemen') }}">
                        </div>
                        <div class="rw">
                            <label for="divisi">{{ __('Divisi') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="divisi" name="divisi" type="text" placeholder="{{ __('Nama divisi') }}">
                        </div>
                        <div class="rw">
                            <label for="tanggal_masuk">{{ __('Tanggal Masuk') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="tanggal_masuk" name="tanggal_masuk" type="date">
                        </div>
                        <div class="rw">
                            <label for="no_hp">{{ __('No. HP') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="no_hp" name="no_hp" type="tel" placeholder="08xx-xxxx-xxxx">
                        </div>
                        <div class="rw">
                            <label for="email">{{ __('Email') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="email" name="email" type="email" placeholder="nama@perusahaan.com">
                        </div>
                    </div>

                    <h2 class="sh">{{ __('INFORMASI KONTRAK') }}</h2>
                    <div class="g2">
                        <div class="rw">
                            <label for="mulai_kontrak">{{ __('Mulai Kontrak') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="mulai_kontrak" name="mulai_kontrak" type="date" readonly>
                        </div>
                        <div class="rw">
                            <label for="akhir_kontrak">{{ __('Akhir Kontrak') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="akhir_kontrak" name="akhir_kontrak" type="date" readonly>
                        </div>
                        <div class="rw">
                            <label for="tgl_surat">{{ __('Tgl. Pengajuan') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="tgl_surat" name="tgl_surat" type="date" required>
                        </div>
                        <div class="rw">
                            <label for="hari_terakhir">{{ __('Tgl. Efektif') }}</label>
                            <span class="cl" aria-hidden="true">:</span>
                            <input class="u" id="hari_terakhir" name="hari_terakhir" type="date" required>
                        </div>
                    </div>
                    <div class="rw">
                        <span class="lb">{{ __('Status') }}</span>
                        <span class="cl" aria-hidden="true">:</span>
                        <p class="stat" id="status" aria-live="polite">---</p>
                    </div>
                    <div class="rw">
                        <label for="alasan">{{ __('Alasan') }}</label>
                        <span class="cl" aria-hidden="true">:</span>
                        <select class="u" id="alasan" name="alasan" required>
                            <option value="" selected hidden>{{ __('Pilih alasan') }}</option>
                            <option value="Kontrak berakhir">{{ __('Kontrak berakhir') }}</option>
                            <option value="Kesepakatan bersama">{{ __('Kesepakatan bersama') }}</option>
                            <option value="Kebutuhan perusahaan">{{ __('Kebutuhan perusahaan') }}</option>
                            <option value="Lainnya">{{ __('Lainnya') }}</option>
                        </select>
                    </div>
                    <div class="rw top">
                        <label for="keterangan">{{ __('Keterangan') }}</label>
                        <span class="cl" aria-hidden="true">:</span>
                        <textarea class="u area" id="keterangan" name="keterangan" rows="2" placeholder="{{ __('Tuliskan keterangan secara singkat') }}"></textarea>
                    </div>

                    <h2 class="sh">{{ __('SERAH TERIMA INVENTARIS') }}</h2>
                    <div class="inv">
                        <label class="cbx"><input type="checkbox" name="inventaris" value="ID Card">{{ __('ID Card') }}</label>
                        <label class="cbx"><input type="checkbox" name="inventaris" value="Kartu asuransi">{{ __('Kartu asuransi') }}</label>
                        <label class="cbx"><input type="checkbox" name="inventaris" value="Laptop / HP kantor">{{ __('Laptop / HP kantor') }}</label>
                        <label class="cbx"><input type="checkbox" name="inventaris" value="Kasbon lunas">{{ __('Kasbon lunas') }}</label>
                        <label class="cbx"><input type="checkbox" name="inventaris" value="Seragam">{{ __('Seragam') }}</label>
                        <label class="cbx"><input type="checkbox" name="inventaris" value="Akses sistem / absen">{{ __('Akses sistem / absen') }}</label>
                    </div>

                    <p class="stmt">{{ __('Dengan ini perusahaan memberitahukan bahwa kontrak kerja Saudara tidak akan diperpanjang setelah berakhir pada tanggal di atas. Saudara diminta menyelesaikan serah terima pekerjaan dan mengembalikan inventaris perusahaan sebelum hari terakhir bekerja. Hak-hak Saudara akan diselesaikan sesuai ketentuan yang berlaku.') }}</p>

                    <div class="sg">
                        <div class="col">
                            <p class="cap">{{ __('HRD') }}</p>
                            <div class="sigx" aria-hidden="true">{{ __('Tanda tangan') }}</div>
                            <input class="u" id="nama_hrd" name="nama_hrd" type="text" placeholder="{{ __('Nama jelas') }}" aria-label="{{ __('Nama HRD') }}">
                            <input class="u" id="tgl_ttd_hrd" name="tgl_ttd_hrd" type="date" aria-label="{{ __('Tanggal tanda tangan') }}">
                        </div>
                        <div class="col">
                            <p class="cap">{{ __('Atasan / Kepala Unit') }}</p>
                            <div class="sigx" aria-hidden="true">{{ __('Tanda tangan') }}</div>
                            <input class="u" id="nama_atasan" name="nama_atasan" type="text" placeholder="{{ __('Nama jelas') }}" aria-label="{{ __('Nama atasan') }}">
                            <input class="u" id="tgl_ttd_atasan" name="tgl_ttd_atasan" type="date" aria-label="{{ __('Tanggal tanda tangan') }}">
                        </div>
                        <div class="col">
                            <p class="cap">{{ __('Karyawan (mengetahui)') }}</p>
                            <div class="sigw">
                                <button type="button" class="sigb" id="sb" aria-haspopup="listbox" aria-expanded="false" aria-label="{{ __('Pilih tanda tangan') }}">{{ __('Tanda tangan') }}</button>
                                <div class="mn" id="mn" role="listbox" hidden>
                                    <b>{{ __('Pilih Tanda Tangan') }}</b>
                                    <button type="button" role="option" id="mo">
                                        <span class="th"></span>
                                        <span id="mnm"></span>
                                    </button>
                                </div>
                            </div>
                            <input class="u" id="nama_karyawan" name="nama_karyawan" type="text" placeholder="{{ __('Nama jelas') }}" aria-label="{{ __('Nama karyawan') }}">
                            <input class="u" id="tgl_ttd_karyawan" name="tgl_ttd_karyawan" type="date" aria-label="{{ __('Tanggal tanda tangan') }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card att">
            <div class="ch">
                <h2 class="h">
                    <x-master-komponen::icon name="paperclip" />
                    <span id="att-t">{{ __('Lampiran') }}</span>
                </h2>
                <span class="bdg" id="cnt">0 / 10 {{ __('berkas') }}</span>
            </div>
            <div class="cbd">
                <p class="note" id="att-n">{{ __('Opsional. JPG, PNG, atau PDF. Maksimal 5 MB per berkas, foto besar otomatis dikompres.') }}</p>
                <label class="opt"><input type="checkbox" id="ms">{{ __('Lampiran akan menyusul') }}</label>
                <div class="row">
                    <button type="button" class="btn bl" id="pb">{{ __('Pilih Berkas') }}</button>
                    <button type="button" class="btn" id="fb">
                        <x-master-komponen::icon name="camera" />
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
