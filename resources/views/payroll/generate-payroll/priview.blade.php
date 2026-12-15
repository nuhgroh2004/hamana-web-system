@php($mode = $initialData['mode'] ?? 'draft')
<div id="payroll-generate-payroll-priview">
  <script type="application/json" id="gpv-data">@json($initialData ?? [])</script>
  <div class="lm-bar">
    <a class="gpv-back" href="{{ route('module', 'generate-payroll') }}">
      <x-master-komponen::icon name="back" /><span>Kembali</span>
    </a>
    <span class="gpv-mode">{{ $mode === 'edit' ? 'Edit Payroll' : ($mode === 'view' ? 'Lihat Payroll' : 'Preview Payroll') }}</span>
    <label class="lm-f" for="gpv-cari">Cari</label>
    <input type="search" class="fld" id="gpv-cari" placeholder="NIK atau Nama" autocomplete="off">
    @unless($mode === 'view')
      <button type="button" class="btn go" id="gpv-simpan">
        <x-master-komponen::icon name="save" /><span id="gpv-simpan-label">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan' }}</span>
      </button>
    @endunless
  </div>
  <div class="lm-scroll">
    <table id="gpv-table" class="lm-t" aria-label="Preview generate payroll"></table>
  </div>
</div>
