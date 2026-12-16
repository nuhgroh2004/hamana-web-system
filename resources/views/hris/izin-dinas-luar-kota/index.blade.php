<div id="izin-dinas-luar-kota">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <form class="pg" id="fm" autocomplete="off">
        <div class="stage" id="stage">
            <div class="fit">
                <div class="paper dk">
                    <div class="frm">
                        <div class="hd">
                            <img src="{{ asset('assets/logo-hamana-forms.png') }}" alt="Hamana Works">
                        </div>

                        <h1 class="tt">{{ __('SURAT PERINTAH TUGAS') }}</h1>

                        <p class="no">
                            <b>{{ __('NO :') }}</b>
                            <input class="u dt" name="nomor" type="text" aria-label="{{ __('Nomor surat') }}">
                        </p>

                        <p class="jus">{{ __('Kami yang bertanda tangan di bawah ini, Direksi/General Manager/Kepala Departemen/Product Manager/Kepala Bagian/Area Manager PT. Hamana Works Indonesia, menerangkan bahwa :') }}</p>

                        <div class="nj">
                            <div class="rw">
                                <label for="en">{{ __('Nama') }}</label>
                                <span>:</span>
                                <input class="u dt" id="en" readonly>
                            </div>
                            <div class="rw">
                                <label for="jb">{{ __('Jabatan') }}</label>
                                <span>:</span>
                                <input class="u dt" id="jb" readonly>
                            </div>
                        </div>

                        <p class="jus">{{ __('Untuk melaksanakan Tugas Perjalanan Dinas Dalam Negeri/Luar Negeri') }}</p>

                        <p class="sh">{{ __('Detail Acara (Itinerary):') }}</p>
                        <table class="tb" id="it">
                            <colgroup>
                                <col style="width: 36px">
                                <col>
                                <col style="width: 184px">
                                <col>
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>{{ __('No.') }}</th>
                                    <th>{{ __('Tempat yang dikunjungi') }}</th>
                                    <th>{{ __('Hari, Tanggal dan Waktu keberangkatan') }}</th>
                                    <th>{{ __('Keperluan') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($row = 1; $row <= 3; $row++)
                                    <tr>
                                        <td class="n">{{ $row }}</td>
                                        <td><textarea aria-label="{{ __('Tempat yang dikunjungi :n', ['n' => $row]) }}"></textarea></td>
                                        <td>
                                            <input type="date" aria-label="{{ __('Tanggal keberangkatan :n', ['n' => $row]) }}">
                                            <input type="time" aria-label="{{ __('Waktu keberangkatan :n', ['n' => $row]) }}">
                                        </td>
                                        <td><textarea aria-label="{{ __('Keperluan :n', ['n' => $row]) }}"></textarea></td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>

                        <p class="jus">{{ __('Demikian Surat Perintah Tugas ini dibuat untuk dipergunakan sebagaimana mestinya.') }}</p>
                        <p class="jus">{{ __('Atas perhatian dan kerjasamanya, kami mengucapkan terima kasih.') }}</p>
                        <p class="tg">{{ __('Tegal,') }}<input class="u dt" id="tg" name="tanggal" type="date" required aria-label="{{ __('Tanggal surat') }}"></p>

                        <div class="sg">
                            <div class="col">
                                <p class="cap">{{ __('Pemberi Tugas,') }}</p>
                                <div class="sgz">
                                    <div class="par">
                                        <span>(</span>
                                        <input class="u c" id="n1" name="pemberi_nama" type="text" placeholder="{{ __('Nama jelas') }}">
                                        <span>)</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col">
                                <p class="cap">{{ __('Penerima Tugas,') }}</p>
                                <div class="sgz">
                                    <button type="button" class="sigb" id="sb" aria-haspopup="listbox" aria-label="{{ __('Pilih tanda tangan') }}">{{ __('Pilih tanda tangan') }}</button>
                                    <div class="mn" id="mn" role="listbox" hidden>
                                        <b>{{ __('Pilih Tanda Tangan') }}</b>
                                        <button type="button" role="option" id="mo">
                                            <span class="th"></span>
                                            <span id="mnm"></span>
                                        </button>
                                    </div>
                                    <div class="par">
                                        <span>(</span>
                                        <input class="u c" id="n2" name="penerima_nama" type="text" placeholder="{{ __('Nama jelas') }}">
                                        <span>)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="sh">{{ __('Detail Transportasi:') }}</p>
                        <table class="tb" id="tp">
                            <colgroup>
                                <col style="width: 36px">
                                <col>
                                <col>
                                <col>
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>{{ __('No.') }}</th>
                                    <th>{{ __('Transportasi') }}</th>
                                    <th>{{ __('Pergi') }}</th>
                                    <th>{{ __('Pulang') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($row = 1; $row <= 2; $row++)
                                    <tr>
                                        <td class="n">{{ $row }}</td>
                                        <td><input type="text" aria-label="{{ __('Transportasi :n', ['n' => $row]) }}"></td>
                                        <td><input type="text" aria-label="{{ __('Pergi :n', ['n' => $row]) }}"></td>
                                        <td><input type="text" aria-label="{{ __('Pulang :n', ['n' => $row]) }}"></td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>

                        <table class="tb" id="lk">
                            <colgroup>
                                <col style="width: 36px">
                                <col>
                                <col>
                                <col>
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>{{ __('No.') }}</th>
                                    <th>{{ __('Lokasi') }}</th>
                                    <th>{{ __('Estimasi Jarak') }}</th>
                                    <th>{{ __('Total Jarak Tempuh') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($row = 1; $row <= 2; $row++)
                                    <tr>
                                        <td class="n">{{ $row }}</td>
                                        <td><input type="text" aria-label="{{ __('Lokasi :n', ['n' => $row]) }}"></td>
                                        <td><input type="text" aria-label="{{ __('Estimasi jarak :n', ['n' => $row]) }}"></td>
                                        <td><input type="text" aria-label="{{ __('Total jarak tempuh :n', ['n' => $row]) }}"></td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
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
