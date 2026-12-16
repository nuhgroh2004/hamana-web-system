@php
    $languages = [
        ['ID', 'Bahasa Indonesia', 'Bahasa Indonesia'],
        ['GB', 'English', 'Bahasa Inggris'],
        ['JP', '日本語', 'Bahasa Jepang'],
    ];
@endphp

<div class="set-panel" data-panel="bahasa">
    <h2>{{ __('Bahasa') }}</h2>
    <p class="ds">{{ __('Pilih bahasa tampilan aplikasi. Pilihan ini tersimpan pada akun Anda dan tetap berlaku setelah logout atau saat login dari perangkat lain.') }}</p>

    <div class="cd">
        <div class="hd">{{ __('Bahasa tampilan') }}</div>
        @foreach ($languages as $option)
            @php($selected = $language === $option[0])
            <button type="button"
                    class="lr{{ $selected ? ' selected' : '' }}"
                    wire:click="setBahasa('{{ $option[0] }}')"
                    wire:loading.attr="disabled"
                    aria-pressed="{{ $selected ? 'true' : 'false' }}">
                <b class="cc">{{ $option[0] }}</b>
                <span>
                    <b>{{ $option[1] }}</b>
                    <small>{{ __($option[2]) }}</small>
                </span>
                <x-master-komponen::icon name="check" class="check" />
            </button>
        @endforeach
    </div>

    <p class="nt">
        <x-master-komponen::icon name="info" />
        {{ __('Perubahan langsung tersimpan.') }}
    </p>
</div>
