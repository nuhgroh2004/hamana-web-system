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

                        <h1 class="tt">{{ __('FORM IZIN DINAS DALAM KOTA') }}</h1>

                        <div class="ib">
                            <div class="rw">
                                <label for="en">{{ __('Nama') }}</label>
                                <span>:</span>
                                <input class="u dt" id="en" readonly>
                            </div>
                            <div class="rw">
                                <label for="np">NPK</label>
                                <span>:</span>
                                <input class="u dt" id="np" readonly>
                            </div>
                            <div class="rw">
                                <label for="jb">{{ __('Jabatan') }}</label>
                                <span>:</span>
                                <input class="u dt" id="jb" readonly>
                            </div>
                            <div class="rw">
                                <label for="dt">{{ __('Dept/ Bag') }}</label>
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
                                    <th>{!! __('Hari/<br>Tanggal') !!}</th>
                                    <th>{!! __('Dari<br>Jam') !!}</th>
                                    <th>{!! __('Selesai<br>Jam') !!}</th>
                                    <th>{{ __('Tujuan') }}</th>
                                    <th>{!! __('Langsung dr<br>Rumah (Ya/ Tdk)') !!}</th>
                                    <th>{!! __('Kembali ke<br>Kantor ( Ya/ Tdk )') !!}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($row = 1; $row <= 5; $row++)
                                    <tr>
                                        <td><input type="date" aria-label="{{ __('Hari/Tanggal baris :n', ['n' => $row]) }}"></td>
                                        <td><input class="tm" type="time" aria-label="{{ __('Dari jam baris :n', ['n' => $row]) }}"></td>
                                        <td><input class="tm" type="time" aria-label="{{ __('Selesai jam baris :n', ['n' => $row]) }}"></td>
                                        <td><input type="text" aria-label="{{ __('Tujuan baris :n', ['n' => $row]) }}"></td>
                                        <td>
                                            <select class="ys" aria-label="{{ __('Langsung dari rumah baris :n', ['n' => $row]) }}">
                                                <option value="" selected hidden></option>
                                                <option value="Ya">{{ __('Ya') }}</option>
                                                <option value="Tidak">{{ __('Tidak') }}</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select class="ys" aria-label="{{ __('Kembali ke kantor baris :n', ['n' => $row]) }}">
                                                <option value="" selected hidden></option>
                                                <option value="Ya">{{ __('Ya') }}</option>
                                                <option value="Tidak">{{ __('Tidak') }}</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>

                        <p class="kv">
                            <b>{{ __('Kendaraan yang digunakan :') }}</b>
                            <select id="kd" name="kendaraan" required aria-label="{{ __('Kendaraan yang digunakan') }}">
                                <option value="" selected hidden></option>
                                <option value="Operasional">{{ __('Operasional') }}</option>
                                <option value="Pribadi">{{ __('Pribadi') }}</option>
                            </select>
                            <i>{{ __('(pilih salah satu)') }}</i>
                        </p>

                        <div class="kt2">
                            <b>{{ __('Keterangan :') }}</b>
                            <ul>
                                <li>{{ __('Untuk tugas rutin atau tugas luar kota > 3 kali dalam seminggu, maka formulir harus diserahkan ke Departemen HRD pada hari terakhir ybs bertugas di minggu tersebut.') }}</li>
                                <li>{{ __('Untuk tugas-tugas luar insidental, formulir harus diserahkan pada hari itu juga/keesokan harinya.') }}</li>
                                <li>{{ __('Formulir tugas luar dianggap tidak sah apabila tidak ada persetujuan dari atasan langsung/ pemberi tugas') }}</li>
                            </ul>
                        </div>

                        <div class="sg2">
                            <div>
                                <p class="by">{{ __('Dibuat oleh,') }}</p>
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
                                <input class="u dt" id="n2" name="nama_jelas" type="text" placeholder="{{ __('Nama jelas') }}" aria-label="{{ __('Nama pembuat') }}">
                            </div>
                            <div>
                                <p class="by">{{ __('Disetujui oleh,') }}</p>
                                <div class="sigx" aria-hidden="true"></div>
                                <input class="u dt" id="n1" name="atasan_nama" type="text" placeholder="{{ __('Nama jelas') }}" aria-label="{{ __('Nama atasan') }}">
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
                    {{ __('Lampiran') }}
                </h2>
                <span class="bdg" id="cnt">0 / 10 {{ __('berkas') }}</span>
            </div>
            <div class="cbd">
                <p class="note">{{ __('Opsional. JPG, PNG, atau PDF. Maksimal 5 MB per berkas — foto besar otomatis dikompres.') }}</p>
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
