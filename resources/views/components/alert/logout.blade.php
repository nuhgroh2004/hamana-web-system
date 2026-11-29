@props(['title' => null, 'message' => null, 'yes' => null, 'no' => null])

@php
    $text = app(\App\Services\Alert\AlertTextService::class)->get('logout', compact('title', 'message', 'yes', 'no'));
@endphp

<template data-alert="logout">
    <div class="alert-dlg" role="alertdialog" aria-modal="true">
        <div class="alert-icw q">
            <svg class="alert-ic" viewBox="0 0 84 84" aria-hidden="true">
                <circle class="bg" cx="42" cy="42" r="38"/>
                <circle class="rg" cx="42" cy="42" r="38"/>
                <path class="qm" d="M37 29h-6a3 3 0 00-3 3v20a3 3 0 003 3h6M40 42h19M52 34.5l7.5 7.5-7.5 7.5"/>
            </svg>
        </div>
        <h2 class="alert-t">{{ $text['title'] }}</h2>
        <p class="alert-m">{{ $text['message'] }}</p>
        <div class="alert-f">
            <button type="button" class="alert-btn" data-r="0">{{ $text['no'] }}</button>
            <button type="button" class="alert-btn go" data-r="1" data-f>{{ $text['yes'] }}</button>
        </div>
    </div>
</template>
