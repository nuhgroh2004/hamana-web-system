<div class="dp-tabs" role="navigation" aria-label="{{ __('Data Pegawai') }}">
    <a href="{{ route('module', 'data-pegawai') }}" @if (($tab ?? '') === 'data') aria-current="page" @endif>
        <h1>{{ __('Data Pegawai') }}</h1>
    </a>
    <a href="{{ route('data-pegawai.kontrak') }}" @if (($tab ?? '') === 'kontrak') aria-current="page" @endif>
        <h1>{{ __('Data Kontrak Pegawai') }}</h1>
    </a>
</div>
