@php
    $routes = [
        'Permohonan Masuk' => route('module', 'permohonan-masuk'),
        'Permohonan Saya' => route('module', 'permohonan-saya'),
        'Izin Cuti atau Sakit' => route('module', 'izin-cuti-atau-sakit'),
        'Izin Keluar Kantor' => route('module', 'izin-keluar-kantor'),
        'Izin Dinas Dalam Kota' => route('module', 'izin-dinas-dalam-kota'),
        'Izin Dinas Luar Kota' => route('module', 'izin-dinas-luar-kota'),
        'Form Absensi' => route('module', 'form-absensi'),
        'Anggota Keluarga' => route('module', 'profil-anggota-keluarga'),
        'Tanda Tangan' => route('module', 'tanda-tangan'),
        'Dashboard' => route('dashboard'),
        'Pengaturan' => route('pengaturan'),
    ];
@endphp

<div id="dash" data-routes="{{ json_encode($routes) }}" data-plain="{{ implode(',', \App\Support\Modules::plainPages()) }}">
    <div class="dw">
        <section class="cd pf">
            @if ($photoUrl)
                <img class="avatar" src="{{ $photoUrl }}" alt="Foto {{ $user->name }}" width="72" height="72">
            @else
                <svg class="avatar" id="av3" width="72" height="72" viewBox="0 0 5 5"></svg>
            @endif
            <div><small>{{ __('Selamat datang di HWI') }}</small><h2>{{ $user->name }}</h2><p class="pfp">{{ $position ?: __('Karyawan') }}</p></div>
        </section>
        <div class="g2">
            <section class="cd pad">
                <div class="rw"><b>{{ __('Kelengkapan data') }}</b><b class="pc">72%</b></div>
                <div class="pbar"><i id="pfill"></i></div>
                <p class="mt">{!! __('Lengkapi :keluarga dan :ttd agar data Anda valid.', [
                    'keluarga' => '<a class="lk" data-go="Anggota Keluarga">'.__('Anggota Keluarga').'</a>',
                    'ttd' => '<a class="lk" data-go="Tanda Tangan">'.__('Tanda Tangan').'</a>',
                ]) !!}</p>
            </section>
            <section class="cd pad rw">
                <div><small>{{ __('Sisa cuti') }}</small><div class="big">8 <span>{{ __('hari') }}</span></div></div>
                <svg class="cal" viewBox="0 0 16 16"><rect x="2" y="3" width="12" height="11" rx="1.5"/><path d="M2 7h12M5 1.5v3M11 1.5v3"/></svg>
            </section>
        </div>
        @if ($kontrak)
            <section class="cd sk">
                <div class="hd">{{ __('Sisa Kontrak') }}</div>
                <div class="pad">
                    <dl class="sk-grid">
                        <div>
                            <dt>{{ __('Tanggal Bergabung') }}</dt>
                            <dd>{{ $kontrak['tanggal_bergabung'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Tanggal Keluar') }}</dt>
                            <dd>{{ $kontrak['tanggal_keluar'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Durasi PKWT') }}</dt>
                            <dd>{{ $kontrak['durasi_pkwt'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Sisa Waktu Kontrak') }}</dt>
                            <dd>{{ $kontrak['sisa_kontrak'] }}</dd>
                        </div>
                    </dl>
                    <p class="sk-note"><Moh></Moh>on hubungin HRD sebelum -30 hari sebelum kontrak berakhir agar "One month notice" untuk mendapatak hak saudara, "One month notice" adalah kewajiban saudara terhadap perusahaan</p>
                </div>
            </section>
        @endif
        <h3 class="dh">{{ __('Akses Cepat') }}</h3>
        <section class="cd"><div class="qa" id="qa"></div></section>
        <h3 class="dh">{{ __('Permohonan Terakhir') }}</h3>
        <section class="cd">
            <div class="hd rw"><span>{{ __('Permohonan') }}</span><a class="lk" data-go="Permohonan Saya">{{ __('Lihat semua') }}</a></div>
            <div class="tabs" id="tabs"></div>
            <div id="rl"></div>
        </section>
    </div>
</div>
