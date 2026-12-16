@php
  $teks = $initialData['teks'] ?? [];
  $bahasa = $initialData['language'] ?? 'ID';
  $lang = ['ID' => 'id', 'GB' => 'en', 'JP' => 'ja'][$bahasa] ?? 'id';
@endphp

<div id="payroll-laporan-bod" lang="{{ $lang }}">
  <script type="application/json" id="lb-data">@json($initialData ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)</script>
  <div class="lm-bar">
    <label class="lm-f" for="lb-cari">{{ $teks['cari'] ?? 'Cari' }}</label>
    <input type="search" class="fld" id="lb-cari" placeholder="{{ $teks['cari_placeholder'] ?? 'NIK atau Nama' }}" autocomplete="off">
    <label class="lm-f" for="lb-bulan">{{ $teks['bulan'] ?? 'Bulan' }}</label>
    <select class="fld" id="lb-bulan"></select>
    <label class="lm-f" for="lb-tahun">{{ $teks['tahun'] ?? 'Tahun' }}</label>
    <select class="fld" id="lb-tahun"></select>
    <button type="button" class="btn go" id="lb-download">
      <x-master-komponen::icon name="download" /><span>{{ $teks['download'] ?? 'Download Excel' }}</span>
    </button>
  </div>
  <div class="lm-scroll">
    <table id="lb-table" class="lm-t" aria-label="{{ $teks['tabel'] ?? 'Laporan BOD payroll' }}"></table>
  </div>
</div>
