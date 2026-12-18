<div id="profil-data-pribadi" data-lock-kepegawaian="{{ auth()->user()?->canAccess('edit-data-kepegawaian') ? '0' : '1' }}">
    <script type="application/json" data-profile-initial>@json($initialData)</script>
    <div class="pg">
        <x-master-komponen::back />
        <div class="top cd">
            <div class="ph">
                <svg id="av" class="av" viewBox="0 0 5 5" aria-hidden="true"></svg>
                <img id="phimg" alt="{{ __('Foto profil') }}" hidden>
            </div>
            <div class="who">
                <h1 id="nm">{{ __('Karyawan HWI') }}</h1>
                <p id="sub" hidden></p>
                <label class="btn sm" id="phbtn" hidden>{{ __('Ganti foto') }}<input type="file" id="phfile" accept="image/*" hidden></label>
            </div>
            <button type="button" class="btn prim" id="edit">
                <svg class="i" viewBox="0 0 16 16"><path d="M2 14l1-3.5 8-8 2.5 2.5-8 8zM9.5 4l2.5 2.5"/></svg>
                {{ __('Edit Profil') }}
            </button>
            @if (auth()->user()?->canAccess('ubah-password'))
                @php
                    $targetNik = trim((string) request()->query('nik', ''));
                    $ubahPasswordUrl = route('pengaturan.panel', array_filter([
                        'panel' => 'ubah-password',
                        'nik' => $targetNik !== '' ? $targetNik : null,
                    ]));
                @endphp
                <a class="btn" href="{{ $ubahPasswordUrl }}" wire:navigate>{{ __('Ubah Password') }}</a>
            @endif
        </div>

        <div class="note">
            <x-master-komponen::icon name="info" />
            <span>{!! __('Kolom dengan tanda <b>*)</b> wajib diisi.') !!}</span>
        </div>

        <form id="f" class="view" novalidate>
            <section class="cd">
                <div class="hd"><h2>{{ __('Identitas Pribadi') }}</h2><p>{{ __('Data dasar sesuai dokumen resmi.') }}</p></div>
                <div class="gr">
                    <div class="f"><label class="lb" for="nik">{{ __('Nomor Induk Karyawan') }} <span class="rq">*)</span></label><input class="fld" id="nik" name="nik" type="text" required></div>
                    <div class="f"><label class="lb" for="nama">{{ __('Nama Lengkap') }} <span class="rq">*)</span></label><input class="fld" id="nama" name="nama" type="text" required></div>
                    <div class="f">
                        <span class="lb">{{ __('Jenis Kelamin') }} <span class="rq">*)</span></span>
                        <div class="rd">
                            <label><input type="radio" name="gender" value="Laki-Laki"> {{ __('Laki-Laki') }}</label>
                            <label><input type="radio" name="gender" value="Perempuan"> {{ __('Perempuan') }}</label>
                        </div>
                    </div>
                    <div class="f"><label class="lb" for="tempat_lahir">{{ __('Tempat Lahir') }} <span class="rq">*)</span></label><input class="fld" id="tempat_lahir" name="tempat_lahir" type="text" required></div>
                    <div class="f"><label class="lb" for="tgl_lahir">{{ __('Tanggal Lahir') }} <span class="rq">*)</span></label><input class="fld" id="tgl_lahir" name="tgl_lahir" type="date" required></div>
                    <div class="f">
                        <label class="lb" for="agama">{{ __('Agama') }}</label>
                        <select class="fld" id="agama" name="agama">
                            <option value="">{{ __('--Pilih--') }}</option>
                            <option value="Islam">{{ __('Islam') }}</option>
                            <option value="Kristen">{{ __('Kristen') }}</option>
                            <option value="Katholik">{{ __('Katholik') }}</option>
                            <option value="Hindu">{{ __('Hindu') }}</option>
                            <option value="Budha">{{ __('Budha') }}</option>
                            <option value="Penganut Kepercayaan">{{ __('Penganut Kepercayaan') }}</option>
                            <option value="Lainnya">{{ __('Lainnya') }}</option>
                        </select>
                    </div>
                    <div class="f">
                        <label class="lb" for="status_nikah">{{ __('Status Nikah') }} <span class="rq">*)</span></label>
                        <select class="fld" id="status_nikah" name="status_nikah" required>
                            <option value="">{{ __('--Pilih--') }}</option>
                            <option value="Menikah">{{ __('Menikah') }}</option>
                            <option value="Duda atau Janda">{{ __('Duda atau Janda') }}</option>
                            <option value="Belum Menikah">{{ __('Belum Menikah') }}</option>
                        </select>
                    </div>
                    <div class="f"><label class="lb" for="jml_anak">{{ __('Jumlah Anak') }}</label><input class="fld" id="jml_anak" name="jml_anak" type="number"></div>
                </div>
            </section>

            <section class="cd">
                <div class="hd"><h2>{{ __('Kepegawaian') }}</h2><p>{{ __('Divisi dan masa kerja Anda.') }}</p></div>
                <div class="gr">
                    <div class="f">
                        <label class="lb" for="jabatan">{{ __('Jabatan') }} <span class="rq">*)</span></label>
                        <select class="fld" id="jabatan" name="jabatan" required>
                            <option value="">{{ __('--Pilih--') }}</option>
                            @foreach ($initialData['jabatan_list'] ?? [] as $jabatan)
                                <option value="{{ $jabatan }}">{{ $jabatan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-searchable-select
                        id="tingkat"
                        label="{{ __('Tingkat') }}"
                        name="tingkat"
                        :options="$initialData['tingkat_list'] ?? []"
                        required
                        search-placeholder="{{ __('Cari tingkat...') }}"
                        empty-text="{{ __('Tingkat tidak ditemukan.') }}"
                    />
                    <div class="f">
                        <label class="lb" for="status_pegawai">{{ __('Status Pegawai') }} <span class="rq">*)</span></label>
                        <select class="fld" id="status_pegawai" name="status_pegawai" required>
                            <option value="">{{ __('--Pilih--') }}</option>
                            <option value="Aktif">{{ __('Aktif') }}</option>
                            <option value="Tidak Aktif">{{ __('Tidak Aktif') }}</option>
                        </select>
                    </div>
                    <div class="f">
                        <label class="lb" for="departemen">{{ __('Departemen') }} <span class="rq">*)</span></label>
                        <select class="fld" id="departemen" name="departemen" required>
                            <option value="">{{ __('--Pilih--') }}</option>
                            @foreach ($initialData['departemen_list'] ?? [] as $departemen)
                                <option value="{{ $departemen }}">{{ $departemen }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="f">
                        <label class="lb" for="divisi">{{ __('Divisi') }} <span class="rq">*)</span></label>
                        <select class="fld" id="divisi" name="divisi" required>
                            <option value="">{{ __('--Pilih--') }}</option>
                        </select>
                    </div>
                    <div class="f"><label class="lb" for="tgl_gabung">{{ __('Tanggal Bergabung') }} <span class="rq">*)</span></label><input class="fld" id="tgl_gabung" name="tgl_gabung" type="date" required></div>
                    <div class="f"><label class="lb" for="tgl_keluar">{{ __('Tanggal Keluar') }}</label><input class="fld" id="tgl_keluar" name="tgl_keluar" type="date"></div>
                    <div class="f">
                        <label class="lb" for="durasi_pkwt">{{ __('Durasi PKWT') }}</label>
                        <div class="unit">
                            <input class="fld" id="durasi_pkwt" name="durasi_pkwt" type="number" min="1" max="120" step="1" inputmode="numeric" placeholder="6">
                            <span>{{ __('bulan') }}</span>
                        </div>
                        <p class="hint">{{ __('Contoh: 6 bulan. Abaikan jika kartap.') }}</p>
                    </div>
                </div>
            </section>

            <section class="cd">
                <div class="hd"><h2>{{ __('Kontak & Alamat') }}</h2><p>{{ __('Cara menghubungi dan tempat tinggal Anda.') }}</p></div>
                <div class="gr">
                    <div class="f"><label class="lb" for="email">{{ __('Email') }} <span class="rq">*)</span></label><input class="fld" id="email" name="email" type="email" required></div>
                    <div class="f"><label class="lb" for="hp1">{{ __('No. HP 1') }} <span class="rq">*)</span></label><input class="fld" id="hp1" name="hp1" type="tel" required></div>
                    <div class="f"><label class="lb" for="hp2">{{ __('No. HP 2') }}</label><input class="fld" id="hp2" name="hp2" type="tel"></div>
                    <div class="f wide"><label class="lb" for="alamat_ktp">{{ __('Alamat sesuai KTP') }} <span class="rq">*)</span></label><textarea class="fld" id="alamat_ktp" name="alamat_ktp" rows="3" required></textarea></div>
                    <div class="f wide"><label class="lb" for="alamat_dom">{{ __('Alamat Domisili') }} <span class="rq">*)</span></label><textarea class="fld" id="alamat_dom" name="alamat_dom" rows="3"></textarea></div>
                    <div class="f">
                        <label class="lb" for="rumah">{{ __('Rumah yang Ditinggali') }} <span class="rq">*)</span></label>
                        <select class="fld" id="rumah" name="rumah">
                            <option value="">{{ __('--Pilih--') }}</option>
                            <option value="Milik Sendiri">{{ __('Milik Sendiri') }}</option>
                            <option value="Sewa/Kontrak">{{ __('Sewa/Kontrak') }}</option>
                            <option value="Milik Orangtua">{{ __('Milik Orangtua') }}</option>
                            <option value="Lainnya">{{ __('Lainnya') }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="cd">
                <div class="hd"><h2>{{ __('Identitas & Jaminan') }}</h2><p>{{ __('Dokumen identitas, BPJS, dan rekening.') }}</p></div>
                <div class="gr">
                    <div class="f"><label class="lb" for="ktp">{{ __('No. KTP') }} <span class="rq">*)</span></label><input class="fld" id="ktp" name="ktp" type="text" required></div>
                    <div class="f"><label class="lb" for="passport">{{ __('No. Passport') }}</label><input class="fld" id="passport" name="passport" type="text"></div>
                    <div class="f"><label class="lb" for="npwp">{{ __('NPWP') }}</label><input class="fld" id="npwp" name="npwp" type="text"></div>
                    <div class="f"><label class="lb" for="bpjs_tk">{{ __('BPJS Ketenagakerjaan') }}</label><input class="fld" id="bpjs_tk" name="bpjs_tk" type="text"></div>
                    <div class="f"><label class="lb" for="bpjs_kes">{{ __('BPJS Kesehatan') }}</label><input class="fld" id="bpjs_kes" name="bpjs_kes" type="text"></div>
                    <div class="f"><label class="lb" for="rek_mandiri">{{ __('Rekening Mandiri') }} <span class="rq">*)</span></label><input class="fld" id="rek_mandiri" name="rek_mandiri" type="text"></div>
                    <div class="f wide">
                        <span class="lb">{{ __('Faskes Tingkat I') }} <span class="rq">*)</span></span>
                        <div class="fk" id="fksel" hidden>
                            <div class="fkh"><b>{{ __('Faskes terpilih') }}</b><button type="button" class="btn sm" id="fkdel" data-fk-del>{{ __('Hapus pilihan') }}</button></div>
                            <div class="fkd" id="fkd">
                                <div><label class="lb" for="faskes_provinsi">{{ __('Nama Provinsi') }}</label><input class="fld" id="faskes_provinsi" name="faskes_provinsi" type="text" data-fk-field="nama_provinsi"></div>
                                <div><label class="lb" for="faskes_kantor_regional">{{ __('Kantor Regional') }}</label><input class="fld" id="faskes_kantor_regional" name="faskes_kantor_regional" type="text" data-fk-field="kantor_regional"></div>
                                <div><label class="lb" for="faskes_kantor_cabang">{{ __('Kantor Cabang') }}</label><input class="fld" id="faskes_kantor_cabang" name="faskes_kantor_cabang" type="text" data-fk-field="kantor_cabang"></div>
                                <div><label class="lb" for="faskes_kabupaten_kota">{{ __('Kabupaten/Kota') }}</label><input class="fld" id="faskes_kabupaten_kota" name="faskes_kabupaten_kota" type="text" data-fk-field="kabupaten_kota"></div>
                                <div><label class="lb" for="faskes_kode_ppk">{{ __('Kode PPK') }}</label><input class="fld" id="faskes_kode_ppk" name="faskes_kode_ppk" type="text" data-fk-field="kode_ppk"></div>
                                <div><label class="lb" for="faskes_nama_ppk">{{ __('Nama PPK') }}</label><input class="fld" id="faskes_nama_ppk" name="faskes_nama_ppk" type="text" data-fk-field="nama_ppk"></div>
                                <div><label class="lb" for="faskes_alamat_ppk">{{ __('Alamat PPK') }}</label><input class="fld" id="faskes_alamat_ppk" name="faskes_alamat_ppk" type="text" data-fk-field="alamat_ppk"></div>
                                <div><label class="lb" for="faskes_telp_ppk">{{ __('Telp PPK') }}</label><input class="fld" id="faskes_telp_ppk" name="faskes_telp_ppk" type="text" data-fk-field="telp_ppk"></div>
                            </div>
                        </div>
                        <button type="button" class="fk-pick" id="fkpick">
                            <span class="fk-pick-i"><x-master-komponen::icon name="search" /></span>
                            <span class="fk-pick-t">
                                <b>{{ __('Pilih Faskes Tingkat I') }}</b>
                                <small>{{ __('Belum ada faskes dipilih. Klik untuk mencari faskes BPJS.') }}</small>
                            </span>
                        </button>
                    </div>
                </div>
            </section>

            <section class="cd">
                <div class="hd"><h2>{{ __('Code Grup') }}</h2><p>{{ __('Kode grup pajak dan status pernikahan. Semua kode otomatis disimpan dalam huruf kapital.') }}</p></div>
                <div class="gr">
                    <div class="f"><label class="lb" for="code_pajak">{{ __('Code Grup Pajak') }}</label><input class="fld up" id="code_pajak" name="code_pajak" type="text" autocapitalize="characters"></div>
                    <div class="f"><label class="lb" for="code_nikah">{{ __('Code Grup Status Pernikahan') }}</label><input class="fld up" id="code_nikah" name="code_nikah" type="text" autocapitalize="characters"></div>
                    <div class="f"><label class="lb" for="code_status">{{ __('Code Status Pajak') }}</label><input class="fld up" id="code_status" name="code_status" type="text" autocapitalize="characters"></div>
                </div>
            </section>

            <section class="cd">
                <div class="hd"><h2>{{ __('Kontak Darurat') }}</h2><p>{{ __('Orang yang dapat dihubungi dalam keadaan darurat.') }}</p></div>
                <div class="gr">
                    <div class="f"><label class="lb" for="dr_nama1">{{ __('Nama Darurat 1') }}</label><input class="fld" id="dr_nama1" name="dr_nama1" type="text"></div>
                    <div class="f"><label class="lb" for="dr_telp1">{{ __('No. Telp Darurat 1') }}</label><input class="fld" id="dr_telp1" name="dr_telp1" type="tel"></div>
                    <div class="f"><label class="lb" for="dr_hub1">{{ __('Hubungan Darurat 1') }}</label><input class="fld" id="dr_hub1" name="dr_hub1" type="text"></div>
                    <div class="f"><label class="lb" for="dr_nama2">{{ __('Nama Darurat 2') }}</label><input class="fld" id="dr_nama2" name="dr_nama2" type="text"></div>
                    <div class="f"><label class="lb" for="dr_telp2">{{ __('No. Telp Darurat 2') }}</label><input class="fld" id="dr_telp2" name="dr_telp2" type="tel"></div>
                    <div class="f"><label class="lb" for="dr_hub2">{{ __('Hubungan Darurat 2') }}</label><input class="fld" id="dr_hub2" name="dr_hub2" type="text"></div>
                </div>
            </section>

            <section class="cd">
                <div class="hd"><h2>{{ __('Media Sosial') }}</h2><p>{{ __('Opsional, isi bila ingin dibagikan.') }}</p></div>
                <div class="gr">
                    <div class="f"><label class="lb" for="facebook">{{ __('Facebook') }}</label><input class="fld" id="facebook" name="facebook" type="text"></div>
                    <div class="f"><label class="lb" for="instagram">{{ __('Instagram') }}</label><input class="fld" id="instagram" name="instagram" type="text"></div>
                    <div class="f"><label class="lb" for="twitter">{{ __('Twitter') }}</label><input class="fld" id="twitter" name="twitter" type="text"></div>
                </div>
            </section>

            <div class="bar" id="bar" hidden>
                <button type="button" class="btn" id="cancel">{{ __('Batal') }}</button>
                <button type="submit" class="btn prim">{{ __('Simpan') }}</button>
            </div>
        </form>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <div class="pk" id="fkm" hidden>
        <div class="pk-d" role="dialog" aria-modal="true" aria-labelledby="fkm-t">
            <div class="pk-h">
                <h2 id="fkm-t"><x-master-komponen::icon name="hospital" />{{ __('Pilih Faskes Tingkat I') }}</h2>
                <button type="button" class="pk-x" id="fkclose" data-fk-close aria-label="{{ __('Tutup') }}"><x-master-komponen::icon name="x-lg" /></button>
            </div>
            <div class="pk-b">
                <div class="pk-f">
                    <label class="pk-lb" for="fkq">{{ __('Cari Faskes') }}</label>
                    <div class="pk-s">
                        <x-master-komponen::icon name="search" />
                        <input id="fkq" type="search" placeholder="{{ __('Cari nama, kode PPK, atau alamat') }}" autocomplete="off">
                    </div>
                    <div class="pk-g">
                        <div>
                            <label class="pk-lb" for="fkp">{{ __('Provinsi') }}</label>
                            <select class="pk-sel" id="fkp"><option value="">{{ __('Semua Provinsi') }}</option></select>
                        </div>
                        <div>
                            <label class="pk-lb" for="fkk">{{ __('Kabupaten/Kota') }}</label>
                            <select class="pk-sel" id="fkk" disabled><option value="">{{ __('Pilih provinsi dulu') }}</option></select>
                        </div>
                    </div>
                </div>
                <p class="pk-info" id="fkinfo"></p>
                <div class="pk-l" id="fkl" aria-live="polite"></div>
            </div>
            <div class="pk-ft"><button type="button" class="btn" id="fktutup" data-fk-close>{{ __('Tutup') }}</button></div>
        </div>
    </div>
</div>
