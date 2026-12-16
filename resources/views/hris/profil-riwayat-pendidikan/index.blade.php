<div id="profil-riwayat-pendidikan">
    <script type="application/json" data-profile-initial>@json($initialData)</script>
    <div class="pg">
        <x-master-komponen::back />
        <h1>{{ __('Riwayat Pendidikan') }}</h1>
        <p class="ds">{{ __('Mengelola Riwayat Pendidikan Saya') }}</p>
        <div class="note">
            <svg class="i" viewBox="0 0 16 16"><circle cx="8" cy="8" r="6.2"/><path d="M8 7.2v4M8 5v.1"/></svg>
            <span>{!! __('Kolom dengan tanda <b>*)</b> wajib diisi.') !!}</span>
        </div>

        <div class="box">
            <div class="tw">
                <table id="tbl">
                    <thead>
                        <tr>
                            <th class="c2">{{ __('Jenjang') }}</th>
                            <th>{{ __('Nama Instansi Pendidikan') }}</th>
                            <th>{{ __('Jurusan') }}</th>
                            <th>{{ __('Tahun Lulus') }}</th>
                            <th class="c6"><span style="position:absolute;left:-9999px">{{ __('Aksi') }}</span></th>
                        </tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
        </div>

        <div class="act">
            <button type="button" class="btn" id="edit">
                <svg class="i" viewBox="0 0 16 16"><path d="M2 14l1-3.5 8-8 2.5 2.5-8 8zM9.5 4l2.5 2.5"/></svg>
                {{ __('Edit') }}
            </button>
            <button type="button" class="btn go" id="save" hidden>{{ __('Simpan Pendidikan') }}</button>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</div>
