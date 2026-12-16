<div class="set-panel" data-panel="ubah-password">
    <h2>{{ __('Ubah Password') }}</h2>
    <p class="ds">
        @if ($passwordTargetMissing)
            {{ __('Pegawai :nama(:nik) belum memiliki akun pengguna.', [
                'nama' => $passwordTargetName !== '' ? $passwordTargetName.' ' : '',
                'nik' => $passwordTargetNik,
            ]) }}
        @elseif ($passwordTargetUserId !== null && $passwordTargetUserId !== auth()->id())
            {!! __('Perbarui kata sandi untuk :nama (:nik).', [
                'nama' => '<strong>'.e($passwordTargetName).'</strong>',
                'nik' => e($passwordTargetNik),
            ]) !!}
        @else
            {{ __('Perbarui kata sandi akun Anda.') }}
        @endif
    </p>

    <div class="cd">
        @if ($passwordStatus)
            <p class="ustat">{{ $passwordStatus }}</p>
        @endif

        <p class="pwarn">
            <x-master-komponen::icon name="warning" />
            <span>{{ __('Keamanan akun anda, ada di tangan anda sendiri, jangan membuat password yang mudah di tebak orang lain.') }}</span>
        </p>

        <form class="ufm" wire:submit="updatePassword">
            <div class="ufm-g">
                <label for="new-password">
                    {{ __('Password Baru') }}
                    <div class="pw-wrap">
                        <input id="new-password" type="password" wire:model="newPassword" autocomplete="new-password" placeholder="{{ __('Masukkan password baru') }}">
                        <button class="pw-eye" type="button" data-pw-toggle="#new-password" aria-label="{{ __('Tampilkan password') }}" aria-pressed="false">
                            <x-master-komponen::icon name="eye-slash" class="eye-show" />
                            <x-master-komponen::icon name="eye" class="eye-hide" />
                        </button>
                    </div>
                    @error('newPassword') <span class="err-line">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="ufm-f">
                <button type="submit" class="ubtn primary" wire:loading.attr="disabled" wire:target="updatePassword">
                    {{ __('Simpan Password') }}
                </button>
            </div>
        </form>
    </div>

    <p class="nt">
        <x-master-komponen::icon name="info" />
        {{ __('Perubahan langsung tersimpan.') }}
    </p>
</div>
