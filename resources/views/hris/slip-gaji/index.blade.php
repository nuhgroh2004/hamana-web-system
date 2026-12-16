<div id="slip-gaji">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <div class="pg">
        <h1>{{ __('Slip Gaji') }}</h1>
        <p class="ds">{{ __('Daftar slip gaji Anda per bulan.') }}</p>

        <div class="tbar">
            <div class="tl">
                <button type="button" class="btn dd" data-dd="bln" aria-haspopup="listbox" aria-expanded="false">
                    <span><span class="mu">{{ __('Bulan:') }}</span> <span class="l"></span></span>
                    <x-master-komponen::icon name="down" />
                </button>
                <button type="button" class="btn dd" data-dd="thn" aria-haspopup="listbox" aria-expanded="false">
                    <span><span class="mu">{{ __('Tahun:') }}</span> <span class="l"></span></span>
                    <x-master-komponen::icon name="down" />
                </button>
            </div>
        </div>

        <div class="box">
            <div class="tw">
                <table>
                    <thead>
                        <tr><th class="c2">{{ __('No') }}</th><th class="c1">{{ __('Lihat') }}</th><th>{{ __('Bulan') }}</th><th>{{ __('Tahun') }}</th></tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
            <div class="empty" id="empty" hidden>{{ __('Belum ada slip gaji.') }}</div>
            <div class="ft"><span id="cnt"></span><div class="pn" id="pn"></div></div>
        </div>
    </div>

    <div class="mn" id="mn" role="listbox" aria-label="{{ __('Filter slip gaji') }}" hidden></div>
    <template id="slip-eye-icon"><x-master-komponen::icon name="eye" /></template>
    <template id="slip-check-icon"><x-master-komponen::icon name="check" class="ck" /></template>
</div>
