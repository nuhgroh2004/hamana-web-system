@php
    $jabatan = $jabatans ?: [
        'Direktur Utama', 'Direktur', 'Manager', 'Supervisor', 'Foreman', 'Head', 'Leader',
        'Officer', 'Operator', 'General Manager', 'Asisstant General Manager', 'Driver', 'Intern',
    ];
    $agama = ['Islam', 'Kristen', 'Katholik', 'Hindu', 'Budha', 'Penganut Kepercayaan', 'Lainnya'];
    $statusNikah = ['Menikah', 'Duda atau Janda', 'Belum Menikah'];
    $rumah = ['Milik Sendiri', 'Sewa/Kontrak', 'Milik Orangtua', 'Lainnya'];
@endphp

<div id="data-pegawai-wizard" data-employee="{{ $employeeId }}" data-back="{{ route('module', 'data-pegawai') }}">
    @if ($initialState)
        <script type="application/json" id="data-pegawai-wizard-initial-state">{!! json_encode($initialState, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @endif
    <script type="application/json" id="data-pegawai-wizard-divisi-map">{!! json_encode($divisiMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <div class="pg">
        <a class="wz-back" href="{{ route('module', 'data-pegawai') }}" wire:navigate>
            <svg class="i" viewBox="0 0 16 16" aria-hidden="true"><path d="M10 3L5 8l5 5"/></svg>
            Kembali ke Data Pegawai
        </a>

        <h1>Tambah Karyawan</h1>
        <p class="ds">Lengkapi data karyawan per bagian, lalu lanjut ke bagian berikutnya.</p>
        <div class="note">
            <svg class="i" viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="6.2"/><path d="M8 7.2v4M8 5v.1"/></svg>
            <span>Kolom dengan tanda <b>*)</b> wajib diisi.</span>
        </div>

        <div class="wz-progress" aria-label="Progres pengisian">
            <div class="wz-bars" id="wz-bars">
                <span class="wz-bar" data-step="1"></span>
                <span class="wz-bar" data-step="2"></span>
                <span class="wz-bar" data-step="3"></span>
                <span class="wz-bar" data-step="4"></span>
                <span class="wz-bar" data-step="5"></span>
            </div>
            <div class="wz-labels" id="wz-labels">
                <span data-step="1">Data Pribadi</span>
                <span data-step="2">Pendidikan</span>
                <span data-step="3">Keluarga</span>
                <span data-step="4">Ciri Fisik</span>
                <span data-step="5">File</span>
            </div>
        </div>

        <form id="wz-form" novalidate>
            <section class="wz-step" data-step="1">
                <div class="cd">
                    <div class="hd"><h2>Identitas Pribadi</h2><p>Data dasar sesuai dokumen resmi.</p></div>
                    <div class="gr">
                        <div class="f"><label class="lb" for="w-nik">Nomor Induk Karyawan <span class="rq">*)</span></label><input class="fld" id="w-nik" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-nama">Nama Lengkap <span class="rq">*)</span></label><input class="fld" id="w-nama" autocomplete="off"></div>
                        <div class="f">
                            <span class="lb">Jenis Kelamin</span>
                            <div class="rd">
                                <label><input type="radio" name="w-gender" value="Laki-Laki"> Laki-Laki</label>
                                <label><input type="radio" name="w-gender" value="Perempuan"> Perempuan</label>
                            </div>
                        </div>
                        <div class="f"><label class="lb" for="w-tempat_lahir">Tempat Lahir <span class="rq">*)</span></label><input class="fld" id="w-tempat_lahir" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-tgl_lahir">Tanggal Lahir <span class="rq">*)</span></label><input class="fld" id="w-tgl_lahir" type="date"></div>
                        <div class="f">
                            <label class="lb" for="w-agama">Agama</label>
                            <select class="fld" id="w-agama">
                                <option value="">--Pilih--</option>
                                @foreach ($agama as $item)
                                    <option>{{ $item }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f">
                            <label class="lb" for="w-status_nikah">Status Nikah <span class="rq">*)</span></label>
                            <select class="fld" id="w-status_nikah">
                                <option value="">--Pilih--</option>
                                @foreach ($statusNikah as $item)
                                    <option>{{ $item }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f"><label class="lb" for="w-jml_anak">Jumlah Anak</label><input class="fld" id="w-jml_anak" type="number" min="0" max="50"></div>
                        <div class="f wide">
                            <label class="lb" for="w-photo">Foto Profil</label>
                            <input class="fld" id="w-photo" type="file" accept="image/*">
                            <p class="hint" id="w-photo-info">Opsional. JPG atau PNG maksimal 5 MB.</p>
                        </div>
                    </div>
                </div>

                <div class="cd">
                    <div class="hd"><h2>Kepegawaian</h2><p>Divisi dan masa kerja karyawan.</p></div>
                    <div class="gr">
                        <div class="f">
                            <label class="lb" for="w-jabatan">Jabatan <span class="rq">*)</span></label>
                            <select class="fld" id="w-jabatan">
                                <option value="">--Pilih--</option>
                                @foreach ($jabatan as $item)
                                    <option>{{ $item }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-searchable-select
                            id="w-tingkat"
                            label="Tingkat"
                            :options="$tingkatList"
                            required
                            search-placeholder="Cari tingkat..."
                            empty-text="Tingkat tidak ditemukan."
                        />
                        <div class="f">
                            <label class="lb" for="w-status_pegawai">Status Pegawai <span class="rq">*)</span></label>
                            <select class="fld" id="w-status_pegawai">
                                <option>Aktif</option>
                                <option>Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="f">
                            <label class="lb" for="w-departemen">Departemen <span class="rq">*)</span></label>
                            <select class="fld" id="w-departemen">
                                <option value="">--Pilih--</option>
                                @foreach ($departemenList as $item)
                                    <option>{{ $item }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f">
                            <label class="lb" for="w-divisi">Divisi <span class="rq">*)</span></label>
                            <select class="fld" id="w-divisi">
                                <option value="">--Pilih--</option>
                            </select>
                        </div>
                        <div class="f"><label class="lb" for="w-tgl_gabung">Tanggal Bergabung <span class="rq">*)</span></label><input class="fld" id="w-tgl_gabung" type="date"></div>
                        @if (auth()->user()?->canAccess('edit-data-kepegawaian'))
                            <div class="f"><label class="lb" for="w-tgl_keluar">Tanggal Keluar</label><input class="fld" id="w-tgl_keluar" type="date"></div>
                            <div class="f">
                                <label class="lb" for="w-durasi_pkwt">Durasi PKWT</label>
                                <div class="unit">
                                    <input class="fld" id="w-durasi_pkwt" type="number" min="1" max="120" step="1" inputmode="numeric" placeholder="6">
                                    <span>bulan</span>
                                </div>
                                <p class="hint">Contoh: 6 bulan. Abaikan jika kartap.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="cd">
                    <div class="hd"><h2>Kontak &amp; Alamat</h2><p>Cara menghubungi dan tempat tinggal karyawan.</p></div>
                    <div class="gr">
                        <div class="f"><label class="lb" for="w-email">Email <span class="rq">*)</span></label><input class="fld" id="w-email" type="email"></div>
                        <div class="f"><label class="lb" for="w-hp1">No. HP 1 <span class="rq">*)</span></label><input class="fld" id="w-hp1" type="tel"></div>
                        <div class="f"><label class="lb" for="w-hp2">No. HP 2</label><input class="fld" id="w-hp2" type="tel"></div>
                        <div class="f wide"><label class="lb" for="w-alamat_ktp">Alamat sesuai KTP <span class="rq">*)</span></label><textarea class="fld" id="w-alamat_ktp" rows="3"></textarea></div>
                        <div class="f wide"><label class="lb" for="w-alamat_dom">Alamat Domisili</label><textarea class="fld" id="w-alamat_dom" rows="3"></textarea></div>
                        <div class="f">
                            <label class="lb" for="w-rumah">Rumah yang Ditinggali</label>
                            <select class="fld" id="w-rumah">
                                <option value="">--Pilih--</option>
                                @foreach ($rumah as $item)
                                    <option>{{ $item }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="cd">
                    <div class="hd"><h2>Identitas &amp; Jaminan</h2><p>Dokumen identitas, BPJS, dan rekening.</p></div>
                    <div class="gr">
                        <div class="f"><label class="lb" for="w-ktp">No. KTP <span class="rq">*)</span></label><input class="fld" id="w-ktp" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-passport">No. Passport</label><input class="fld" id="w-passport" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-npwp">NPWP</label><input class="fld" id="w-npwp" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-bpjs_tk">BPJS Ketenagakerjaan</label><input class="fld" id="w-bpjs_tk" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-bpjs_kes">BPJS Kesehatan</label><input class="fld" id="w-bpjs_kes" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-rek_mandiri">Rekening Mandiri</label><input class="fld" id="w-rek_mandiri" autocomplete="off"></div>
                    </div>
                </div>

                <div class="cd">
                    <div class="hd"><h2>Faskes Tingkat I</h2><p>Opsional. Pilih bila karyawan sudah memiliki faskes BPJS.</p></div>
                    <div class="gr">
                        <div class="f wide">
                            <div class="fk" hidden>
                                <div class="fkh"><b>Faskes terpilih</b><button type="button" class="btn sm" data-fk-del>Hapus pilihan</button></div>
                                <div class="fkd">
                                    <div><label class="lb" for="w-faskes_provinsi">Nama Provinsi</label><input class="fld" id="w-faskes_provinsi" data-fk-field="nama_provinsi" autocomplete="off"></div>
                                    <div><label class="lb" for="w-faskes_kantor_regional">Kantor Regional</label><input class="fld" id="w-faskes_kantor_regional" data-fk-field="kantor_regional" autocomplete="off"></div>
                                    <div><label class="lb" for="w-faskes_kantor_cabang">Kantor Cabang</label><input class="fld" id="w-faskes_kantor_cabang" data-fk-field="kantor_cabang" autocomplete="off"></div>
                                    <div><label class="lb" for="w-faskes_kabupaten_kota">Kabupaten/Kota</label><input class="fld" id="w-faskes_kabupaten_kota" data-fk-field="kabupaten_kota" autocomplete="off"></div>
                                    <div><label class="lb" for="w-faskes_kode_ppk">Kode PPK</label><input class="fld" id="w-faskes_kode_ppk" data-fk-field="kode_ppk" autocomplete="off"></div>
                                    <div><label class="lb" for="w-faskes_nama_ppk">Nama PPK</label><input class="fld" id="w-faskes_nama_ppk" data-fk-field="nama_ppk" autocomplete="off"></div>
                                    <div><label class="lb" for="w-faskes_alamat_ppk">Alamat PPK</label><input class="fld" id="w-faskes_alamat_ppk" data-fk-field="alamat_ppk" autocomplete="off"></div>
                                    <div><label class="lb" for="w-faskes_telp_ppk">Telp PPK</label><input class="fld" id="w-faskes_telp_ppk" data-fk-field="telp_ppk" autocomplete="off"></div>
                                </div>
                            </div>
                            <button type="button" class="fk-pick">
                                <span class="fk-pick-i"><x-master-komponen::icon name="search" /></span>
                                <span class="fk-pick-t">
                                    <b>Pilih Faskes Tingkat I</b>
                                    <small>Belum ada faskes dipilih. Klik untuk mencari faskes BPJS.</small>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="cd">
                    <div class="hd"><h2>Code Grup</h2><p>Kode grup pajak dan status pernikahan.</p></div>
                    <div class="gr">
                        <div class="f"><label class="lb" for="w-code_pajak">Code Grup Pajak</label><input class="fld up" id="w-code_pajak" autocapitalize="characters"></div>
                        <div class="f"><label class="lb" for="w-code_nikah">Code Grup Status Pernikahan</label><input class="fld up" id="w-code_nikah" autocapitalize="characters"></div>
                        <div class="f"><label class="lb" for="w-code_status">Code Status Pajak</label><input class="fld up" id="w-code_status" autocapitalize="characters"></div>
                    </div>
                </div>

                <div class="cd">
                    <div class="hd"><h2>Kontak Darurat</h2><p>Orang yang dapat dihubungi dalam keadaan darurat.</p></div>
                    <div class="gr">
                        <div class="f"><label class="lb" for="w-dr_nama1">Nama Darurat 1</label><input class="fld" id="w-dr_nama1" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-dr_telp1">No. Telp Darurat 1</label><input class="fld" id="w-dr_telp1" type="tel"></div>
                        <div class="f"><label class="lb" for="w-dr_hub1">Hubungan Darurat 1</label><input class="fld" id="w-dr_hub1" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-dr_nama2">Nama Darurat 2</label><input class="fld" id="w-dr_nama2" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-dr_telp2">No. Telp Darurat 2</label><input class="fld" id="w-dr_telp2" type="tel"></div>
                        <div class="f"><label class="lb" for="w-dr_hub2">Hubungan Darurat 2</label><input class="fld" id="w-dr_hub2" autocomplete="off"></div>
                    </div>
                </div>

                <div class="cd">
                    <div class="hd"><h2>Media Sosial</h2><p>Opsional.</p></div>
                    <div class="gr">
                        <div class="f"><label class="lb" for="w-facebook">Facebook</label><input class="fld" id="w-facebook" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-instagram">Instagram</label><input class="fld" id="w-instagram" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-twitter">Twitter</label><input class="fld" id="w-twitter" autocomplete="off"></div>
                    </div>
                </div>
            </section>

            <section class="wz-step" data-step="2" hidden>
                <div class="cd">
                    <div class="hd"><h2>Riwayat Pendidikan</h2><p>Tambahkan jenjang pendidikan yang pernah ditempuh.</p></div>
                    <div class="wz-table">
                        <table class="wz-tbl">
                            <thead>
                                <tr>
                                    <th class="c2">Jenjang</th>
                                    <th>Nama Instansi Pendidikan</th>
                                    <th>Jurusan</th>
                                    <th class="c5">Tahun Lulus</th>
                                    <th class="c6"><span class="sr">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody id="wz-pendidikan"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="wz-step" data-step="3" hidden>
                <div class="cd">
                    <div class="hd"><h2>Anggota Keluarga</h2><p>Tambahkan anggota keluarga yang perlu tercatat.</p></div>
                    <div class="wz-table">
                        <table class="wz-tbl">
                            <thead>
                                <tr>
                                    <th class="c2">Hubungan</th>
                                    <th>Nama Lengkap</th>
                                    <th class="c3">Usia</th>
                                    <th class="c4">Hidup</th>
                                    <th>Pekerjaan</th>
                                    <th class="c6"><span class="sr">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody id="wz-keluarga"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="wz-step" data-step="4" hidden>
                <div class="cd">
                    <div class="hd"><h2>Ciri Fisik</h2><p>Data fisik karyawan.</p></div>
                    <div class="gr">
                        <div class="f"><label class="lb" for="w-warna_kulit">Warna Kulit <span class="rq">*)</span></label><input class="fld" id="w-warna_kulit" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-golongan_darah">Golongan Darah <span class="rq">*)</span></label><input class="fld" id="w-golongan_darah" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-warna_rambut">Warna Rambut <span class="rq">*)</span></label><input class="fld" id="w-warna_rambut" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-ukuran_baju">Ukuran Baju <span class="rq">*)</span></label><input class="fld" id="w-ukuran_baju" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-warna_mata">Warna Mata <span class="rq">*)</span></label><input class="fld" id="w-warna_mata" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-ukuran_celana">Ukuran Celana <span class="rq">*)</span></label><input class="fld" id="w-ukuran_celana" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-tinggi_badan">Tinggi Badan (cm) <span class="rq">*)</span></label><input class="fld" id="w-tinggi_badan" inputmode="numeric" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-ukuran_sepatu">Ukuran Sepatu <span class="rq">*)</span></label><input class="fld" id="w-ukuran_sepatu" inputmode="numeric" autocomplete="off"></div>
                        <div class="f"><label class="lb" for="w-berat_badan">Berat Badan (kg) <span class="rq">*)</span></label><input class="fld" id="w-berat_badan" inputmode="numeric" autocomplete="off"></div>
                    </div>
                </div>
            </section>

            <section class="wz-step" data-step="5" hidden>
                <h2 class="wz-sh">Dokumen Utama</h2>
                <div id="wz-utama"></div>

                <h2 class="wz-sh">Dokumen Lainnya</h2>
                <div id="wz-lain"></div>
            </section>
        </form>

        <div class="wz-foot">
            <button type="button" class="btn" id="wz-prev" hidden>Kembali</button>
            <span class="wz-count" id="wz-count">Langkah 1 dari 5</span>
            <div class="sp"></div>
            <a class="btn" href="{{ route('module', 'data-pegawai') }}" wire:navigate>Batal</a>
            <button type="button" class="btn go" id="wz-next">Simpan &amp; Lanjut</button>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <div class="wz-ov" id="wz-ov" hidden></div>

    <div class="pk" id="fkm" hidden>
        <div class="pk-d" role="dialog" aria-modal="true" aria-labelledby="fkm-t">
            <div class="pk-h">
                <h2 id="fkm-t"><x-master-komponen::icon name="hospital" />Pilih Faskes Tingkat I</h2>
                <button type="button" class="pk-x" data-fk-close aria-label="Tutup"><x-master-komponen::icon name="x-lg" /></button>
            </div>
            <div class="pk-b">
                <div class="pk-f">
                    <label class="pk-lb" for="fkq">Cari Faskes</label>
                    <div class="pk-s">
                        <x-master-komponen::icon name="search" />
                        <input id="fkq" type="search" placeholder="Cari nama, kode PPK, atau alamat" autocomplete="off">
                    </div>
                    <div class="pk-g">
                        <div>
                            <label class="pk-lb" for="fkp">Provinsi</label>
                            <select class="pk-sel" id="fkp"><option value="">Semua Provinsi</option></select>
                        </div>
                        <div>
                            <label class="pk-lb" for="fkk">Kabupaten/Kota</label>
                            <select class="pk-sel" id="fkk" disabled><option value="">Pilih provinsi dulu</option></select>
                        </div>
                    </div>
                </div>
                <p class="pk-info" id="fkinfo"></p>
                <div class="pk-l" id="fkl" aria-live="polite"></div>
            </div>
            <div class="pk-ft"><button type="button" class="btn" data-fk-close>Tutup</button></div>
        </div>
    </div>
</div>
