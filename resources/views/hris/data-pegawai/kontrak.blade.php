@php
    $data = $initialData ?? ['tetap' => [], 'kontrak' => [], 'outsourcing' => [], 'magang' => []];
    $tabs = [
        'tetap' => [
            'label' => __('Karyawan Tetap'),
            'empty' => __('Belum ada data karyawan tetap.'),
        ],
        'kontrak' => [
            'label' => __('Karyawan Kontrak'),
            'empty' => __('Belum ada karyawan kontrak. Isi Durasi PKWT atau tanggal keluar pada data pegawai untuk menandai karyawan kontrak.'),
        ],
        'outsourcing' => [
            'label' => __('Outsourcing'),
            'empty' => __('Belum ada data karyawan outsourcing.'),
        ],
        'magang' => [
            'label' => __('Magang'),
            'empty' => __('Belum ada data peserta magang. Klik Tambah untuk menambahkan data magang.'),
        ],
    ];
@endphp

<div id="data-kontrak-pegawai">
    <script type="application/json" id="kt-magang-data">@json($data['magang'] ?? [])</script>
    <div class="pg">
        @include('hris.data-pegawai._tabs', ['tab' => 'kontrak'])
        <p class="ds">{{ __('Daftar karyawan tetap, kontrak, dan peserta magang. Sisa kontrak dihitung dari tanggal bergabung sampai tanggal keluar.') }}</p>

        <div class="kt-tabs" role="tablist" aria-label="{{ __('Jenis karyawan') }}">
            @foreach ($tabs as $key => $tab)
                <button
                    type="button"
                    role="tab"
                    id="kt-tab-{{ $key }}"
                    data-ktab="{{ $key }}"
                    aria-controls="kt-panel-{{ $key }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    tabindex="{{ $loop->first ? '0' : '-1' }}"
                >
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

        @foreach ($tabs as $key => $tab)
            @php $rows = $data[$key] ?? []; @endphp
            <section
                id="kt-panel-{{ $key }}"
                class="kt-panel"
                role="tabpanel"
                aria-labelledby="kt-tab-{{ $key }}"
                data-kpanel="{{ $key }}"
                @if (! $loop->first) hidden @endif
            >
                @if ($key === 'magang')
                    <div class="kt-bar kt-bar-magang">
                        <span><b id="kt-magang-count">{{ count($rows) }}</b> pegawai</span>
                        <button type="button" class="btn go" id="kt-magang-add">
                            <x-master-komponen::icon name="plus" />
                            Tambah
                        </button>
                    </div>
                    <div class="empty" id="kt-magang-empty" @if (! empty($rows)) hidden @endif>{{ $tab['empty'] }}</div>
                    <div class="kt-list" id="kt-magang-list" @if (empty($rows)) hidden @endif>
                        @foreach ($rows as $row)
                            <article class="kt-card">
                                <div class="kt-card-h">
                                    <span class="kt-name">{{ $row['nama'] }}</span>
                                    <button type="button" class="btn sm" data-act="{{ $row['id'] }}" aria-haspopup="menu" aria-expanded="false" aria-label="{{ __('Aksi untuk :nama', ['nama' => $row['nama']]) }}">
                                        Aksi
                                        <x-master-komponen::icon name="down" />
                                    </button>
                                </div>
                                <dl class="kt-meta">
                                    <div><dt>NIM</dt><dd class="num">{{ $row['nim'] }}</dd></div>
                                    <div><dt>Email</dt><dd class="kt-email">{{ $row['email'] }}</dd></div>
                                    <div><dt>No Telpon</dt><dd class="num">{{ $row['no_telp'] }}</dd></div>
                                    <div><dt>Sekolah/Universitas</dt><dd>{{ $row['sekolah_universitas'] }}</dd></div>
                                    <div><dt>Tanggal Bergabung</dt><dd class="num">{{ $row['tanggal_bergabung'] ?: '-' }}</dd></div>
                                    <div><dt>Tanggal Keluar</dt><dd class="num">{{ $row['tanggal_keluar'] ?: '-' }}</dd></div>
                                    <div><dt>Durasi Magang</dt><dd class="num">{{ $row['durasi_magang'] }}</dd></div>
                                    <div><dt>Sisa Waktu Magang</dt><dd class="num">{{ $row['sisa_waktu_magang'] }}</dd></div>
                                    <div><dt>Uang Saku</dt><dd class="num">{{ $row['uang_saku_format'] }}</dd></div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="kt-bar"><b>{{ count($rows) }}</b> pegawai</div>
                    @if (empty($rows))
                        <div class="empty">{{ $tab['empty'] }}</div>
                    @else
                        <div class="kt-list">
                            @foreach ($rows as $row)
                                <article class="kt-card">
                                    <div class="kt-card-h">
                                        <span class="kt-name">{{ $row['nama'] }}</span>
                                        <span class="bdg{{ $row['aktif'] ? ' ok' : '' }}">{{ $row['status'] ?: '-' }}</span>
                                    </div>
                                    <dl class="kt-meta">
                                        <div><dt>NIK</dt><dd class="num">{{ $row['nik'] }}</dd></div>
                                        <div><dt>Jabatan</dt><dd>{{ $row['jabatan'] ?: '-' }}</dd></div>
                                        <div><dt>Departemen</dt><dd>{{ $row['departemen'] ?: '-' }}</dd></div>
                                        <div><dt>Divisi</dt><dd>{{ $row['divisi'] ?: '-' }}</dd></div>
                                        <div><dt>Tanggal Bergabung</dt><dd class="num">{{ $row['tanggal_bergabung'] ?: '-' }}</dd></div>
                                        @if ($key === 'kontrak')
                                            <div><dt>Tanggal Keluar</dt><dd class="num">{{ $row['tanggal_keluar'] ?: '-' }}</dd></div>
                                            <div><dt>Durasi PKWT</dt><dd>{{ $row['durasi_pkwt'] ? $row['durasi_pkwt'].' bulan' : '-' }}</dd></div>
                                            <div><dt>Sisa Kontrak</dt><dd class="num">{{ $row['sisa_kontrak'] ?? '-' }}</dd></div>
                                        @endif
                                    </dl>
                                </article>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>
        @endforeach
    </div>

    <div class="mn" id="kt-mn" role="menu" hidden></div>

    <div class="ov2" id="kt-ov" hidden>
        <form class="dlg" id="kt-form" role="dialog" aria-modal="true" aria-labelledby="kt-dlg-title" aria-describedby="kt-dlg-sub" novalidate>
            <div class="dh">
                <div>
                    <h2 id="kt-dlg-title">Tambah Data Magang</h2>
                    <p id="kt-dlg-sub">Lengkapi data peserta magang baru.</p>
                </div>
                <button type="button" class="x" data-close aria-label="Tutup">
                    <x-master-komponen::icon name="x-lg" />
                </button>
            </div>
            <div class="db">
                <div class="note">
                    <x-master-komponen::icon name="info" />
                    <span>{!! __('Kolom dengan tanda <b>*)</b> wajib diisi.') !!}</span>
                </div>

                <p class="kt-sec">Data Pribadi</p>
                <div class="kt-grid">
                    <div class="f">
                        <label for="kt-nim">NIM <span class="rq">*)</span></label>
                        <input class="fld" id="kt-nim" name="nim" type="text" maxlength="50" autocomplete="off" aria-describedby="kt-er-nim" required>
                        <p class="hint" id="kt-nim-hint">Nomor induk mahasiswa/siswa.</p>
                        <p class="er" id="kt-er-nim" data-er="nim"></p>
                    </div>
                    <div class="f">
                        <label for="kt-nama">Nama <span class="rq">*)</span></label>
                        <input class="fld" id="kt-nama" name="nama" type="text" maxlength="255" autocomplete="off" aria-describedby="kt-er-nama" required>
                        <p class="er" id="kt-er-nama" data-er="nama"></p>
                    </div>
                    <div class="f">
                        <label for="kt-email">Email <span class="rq">*)</span></label>
                        <input class="fld" id="kt-email" name="email" type="email" maxlength="255" autocomplete="off" aria-describedby="kt-er-email" required>
                        <p class="er" id="kt-er-email" data-er="email"></p>
                    </div>
                    <div class="f">
                        <label for="kt-telp">No Telpon <span class="rq">*)</span></label>
                        <input class="fld" id="kt-telp" name="no_telp" type="tel" maxlength="30" autocomplete="off" aria-describedby="kt-er-no_telp" required>
                        <p class="er" id="kt-er-no_telp" data-er="no_telp"></p>
                    </div>
                </div>

                <p class="kt-sec">Institusi Pendidikan</p>
                <div class="kt-grid">
                    <div class="f wide">
                        <label for="kt-sekolah">Sekolah/Universitas <span class="rq">*)</span></label>
                        <input class="fld" id="kt-sekolah" name="sekolah_universitas" type="text" maxlength="255" autocomplete="off" aria-describedby="kt-er-sekolah_universitas" required>
                        <p class="er" id="kt-er-sekolah_universitas" data-er="sekolah_universitas"></p>
                    </div>
                </div>

                <p class="kt-sec">Periode dan Uang Saku</p>
                <div class="kt-grid">
                    <div class="f">
                        <label for="kt-mulai">Tanggal Bergabung <span class="rq">*)</span></label>
                        <input class="fld" id="kt-mulai" name="tanggal_gabung" type="date" aria-describedby="kt-er-tanggal_gabung" required>
                        <p class="er" id="kt-er-tanggal_gabung" data-er="tanggal_gabung"></p>
                    </div>
                    <div class="f">
                        <label for="kt-keluar">Tanggal Keluar <span class="rq">*)</span></label>
                        <input class="fld" id="kt-keluar" name="tanggal_keluar" type="date" aria-describedby="kt-er-tanggal_keluar" required>
                        <p class="er" id="kt-er-tanggal_keluar" data-er="tanggal_keluar"></p>
                    </div>
                    <div class="f wide">
                        <label for="kt-saku">Uang Saku <span class="rq">*)</span></label>
                        <input class="fld" id="kt-saku" name="uang_saku" type="number" min="0" step="1" inputmode="numeric" placeholder="1500000" aria-describedby="kt-saku-hint kt-er-uang_saku" required>
                        <p class="hint" id="kt-saku-hint">Masukkan angka tanpa titik, contoh 1500000.</p>
                        <p class="er" id="kt-er-uang_saku" data-er="uang_saku"></p>
                    </div>
                </div>

                <div class="kt-summary" aria-live="polite">
                    <div><span>Durasi Magang</span><b id="kt-durasi">-</b></div>
                    <div><span>Sisa Waktu Magang</span><b id="kt-sisa">-</b></div>
                    <div><span>Uang Saku</span><b id="kt-saku-preview">Rp 0</b></div>
                </div>
                <p class="kt-sum-hint">Durasi dihitung dari tanggal bergabung sampai tanggal keluar. Sisa waktu dihitung dari hari ini sampai tanggal keluar.</p>
            </div>
            <div class="df">
                <button type="button" class="btn" data-close>Batal</button>
                <button type="submit" class="btn go" id="kt-save">
                    <x-master-komponen::icon name="save" />
                    <span id="kt-save-label">Simpan</span>
                </button>
            </div>
        </form>
    </div>

    <template data-ico="aksi"><x-master-komponen::icon name="down" /></template>
    <template data-ico="edit"><x-master-komponen::icon name="pencil" /></template>
    <template data-ico="hapus"><x-master-komponen::icon name="trash-can" /></template>
</div>
