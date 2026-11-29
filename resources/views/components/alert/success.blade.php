@props(['title' => null, 'message' => null])

@php
    $text = app(\App\Services\Alert\AlertTextService::class)->get('success', compact('title', 'message'));
@endphp

<template data-alert="success" data-kind="ok" data-ms="3000">
    <div class="alert-dlg" role="alertdialog" aria-modal="true">
        <div class="alert-icw ok">
            <svg class="alert-ic" viewBox="0 0 84 84" aria-hidden="true">
                <circle class="bg" cx="42" cy="42" r="38"/>
                <circle class="rg" cx="42" cy="42" r="38"/>
                <path class="ck" d="M26 43l11 11 21-23"/>
            </svg>
        </div>
        <h2 class="alert-t">{{ $text['title'] }}</h2>
        <p class="alert-m">{{ $text['message'] }}</p>
        <div class="alert-f">
            <button type="button" class="alert-btn go" data-r="1">{{ $text['ok'] }}</button>
        </div>
        <div class="alert-bar"></div>
    </div>
</template>
