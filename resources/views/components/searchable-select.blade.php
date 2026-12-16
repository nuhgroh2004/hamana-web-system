@props([
    'id',
    'label',
    'options' => [],
    'name' => null,
    'required' => false,
    'placeholder' => '--Pilih--',
    'searchPlaceholder' => 'Cari pilihan...',
    'emptyText' => 'Tidak ada pilihan yang cocok.',
])

@php
    $labelId = $id.'-lbl';
    $buttonId = $id.'-btn';
@endphp

<div class="f">
    <label class="lb" id="{{ $labelId }}" for="{{ $id }}">{{ $label }} @if ($required)<span class="rq">*)</span>@endif</label>
    <div class="cb" data-ss data-empty-text="{{ $emptyText }}">
        <select class="fld" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif @if ($required) required @endif hidden>
            <option value="">{{ $placeholder }}</option>
            @foreach ($options as $option)
                <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
        </select>
        <button type="button" class="fld cb-btn" id="{{ $buttonId }}" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="{{ $labelId }}">
            <span class="cb-val">{{ $placeholder }}</span>
            <x-master-komponen::icon name="down" />
        </button>
        <div class="cb-menu" hidden>
            <div class="cb-sw">
                <input type="search" class="cb-s" placeholder="{{ $searchPlaceholder }}" autocomplete="off" aria-label="{{ $searchPlaceholder }}">
            </div>
            <div class="cb-list" role="listbox" aria-labelledby="{{ $labelId }}"></div>
        </div>
    </div>
</div>
