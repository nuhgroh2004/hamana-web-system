<div id="buku-hamana">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <div class="pg">
        <h1>{{ __('Buku Hamana') }}</h1>
        <p class="ds">{{ __('Daftar dokumen buku hamana.') }}</p>
        <div class="tb"><span class="cn2" id="cnt">{{ __('0 dokumen') }}</span></div>
        <div class="gr" id="gr"></div>
        <div class="emp2" id="em" hidden>{{ __('Belum ada dokumen.') }}</div>
    </div>
</div>
