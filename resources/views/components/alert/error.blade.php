@props(['title' => null, 'message' => null])

@php
    $text = app(\App\Services\Alert\AlertTextService::class)->get('error', compact('title', 'message'));
@endphp

<template data-alert="error" data-kind="er">
    <div class="alert-dlg shake" role="alertdialog" aria-modal="true">
        <div class="alert-icw er">
            <svg class="alert-ic" viewBox="0 0 84 84" aria-hidden="true">
                <circle class="bg" cx="42" cy="42" r="38"/>
                <circle class="rg" cx="42" cy="42" r="38"/>
                <path class="x1" d="M31 31l22 22"/>
                <path class="x2" d="M53 31L31 53"/>
            </svg>
        </div>
        <h2 class="alert-t">{{ $text['title'] }}</h2>
        <p class="alert-m">{{ $text['message'] }}</p>
        <div class="alert-f">
            <button type="button" class="alert-btn dgb" data-r="1">{{ $text['ok'] }}</button>
        </div>
    </div>
</template>
