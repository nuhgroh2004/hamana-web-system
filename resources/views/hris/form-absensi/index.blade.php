<div id="form-absensi">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <form class="pg" id="fm" autocomplete="off">
        <div class="stage" id="stage">
            <div class="fit">
                <div class="paper dk fa">
                    <div class="frm">
                        <div class="hd">
                            <img src="{{ asset('assets/logo-hamana-forms.png') }}" alt="Hamana Works">
                            <h1>{{ __('FORM ABSENSI') }}</h1>
                        </div>

                        <div class="ib" role="radiogroup" aria-label="{{ __('Jenis absensi') }}">
                            <p>{{ __('PILIH SALAH SATU BILA :') }}</p>
                            <label class="cbx"><input type="radio" name="jenis" value="cuti_haid" required>{{ __('1. CUTI HAID (KHUSUS KARYAWATI)') }}</label>
                            <label class="cbx"><input type="radio" name="jenis" value="mesin_error">{{ __('2. MESIN ABSENSI ERROR') }}</label>
                            <label class="cbx"><input type="radio" name="jenis" value="lupa_absen">{{ __('3. TIDAK ABSEN / LUPA ABSEN') }}</label>
                        </div>

                        <div class="rw">
                            <label for="en">{{ __('NAMA') }}</label>
                            <span>:</span>
                            <input class="u dt" id="en" name="nama" readonly>
                        </div>
                        <div class="rw">
                            <label for="bg">{{ __('DIVISI') }}</label>
                            <span>:</span>
                            <input class="u dt" id="bg" name="divisi" type="text" required>
                        </div>
                        <div class="rw">
                            <label for="ps">{{ __('POSISI') }}</label>
                            <span>:</span>
                            <input class="u dt" id="ps" name="posisi" type="text" required>
                        </div>
                        <div class="rw">
                            <label for="tgl">{{ __('TANGGAL') }}</label>
                            <span>:</span>
                            <input class="u dt" id="tgl" name="tanggal" type="date" required>
                        </div>
                        <div class="rw">
                            <label for="jam">{{ __('JAM') }}</label>
                            <span>:</span>
                            <input class="u dt" id="jam" name="jam" type="time" required>
                        </div>
                        <div class="rw top">
                            <label for="als">{{ __('ALASAN') }}</label>
                            <span>:</span>
                            <textarea class="u dt" id="als" name="alasan" rows="1" required></textarea>
                        </div>

                        <div class="sg2">
                            <div class="col">
                                <p class="cap">{{ __('Diajukan oleh,') }}</p>
                                <div class="sgz">
                                    <button type="button" class="sigb" id="sb" aria-haspopup="listbox" aria-label="{{ __('Pilih tanda tangan') }}">{{ __('Pilih tanda tangan') }}</button>
                                    <div class="mn" id="mn" role="listbox" hidden>
                                        <b>{{ __('Pilih Tanda Tangan') }}</b>
                                        <button type="button" role="option" id="mo">
                                            <span class="th"></span>
                                            <span id="mnm"></span>
                                        </button>
                                    </div>
                                </div>
                                <input class="u dt" id="n2" name="pengaju_nama" type="text" aria-label="{{ __('Nama pengaju') }}">
                            </div>
                            <div class="col r">
                                <p class="cap">{{ __('Disetujui oleh,') }}<br>{{ __('Kepala Bagian') }}</p>
                                <div class="ln"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card att">
            <div class="ch">
                <h2 class="h">
                    <x-master-komponen::icon name="paperclip" />
                    {{ __('Lampiran') }}
                </h2>
                <span class="bdg" id="cnt">0 / 10 {{ __('berkas') }}</span>
            </div>
            <div class="cbd">
                <p class="note">{{ __('Opsional. JPG, PNG, atau PDF. Maksimal 5 MB per berkas, foto besar otomatis dikompres.') }}</p>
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
    <template id="att-file"><x-master-komponen::icon name="req" /></template>
    <template id="att-x"><x-master-komponen::icon name="x-lg" /></template>
</div>
