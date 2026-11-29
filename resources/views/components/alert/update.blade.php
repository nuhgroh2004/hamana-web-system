@props(['title' => null, 'message' => null, 'yes' => null, 'no' => null])

@php
    $text = app(\App\Services\Alert\AlertTextService::class)->get('update', compact('title', 'message', 'yes', 'no'));
@endphp

<template data-alert="update">
    <div class="alert-dlg" role="alertdialog" aria-modal="true">
        <div class="alert-icw q">
            <svg class="alert-ic" viewBox="0 0 84 84" aria-hidden="true">
                <circle class="bg" cx="42" cy="42" r="38"/>
                <circle class="rg" cx="42" cy="42" r="38"/>
                <path class="qm" d="M33.5 34a8.5 8.5 0 1112 7.7c-2.4 1.1-3.5 2.6-3.5 5.3M42 56v.01"/>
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
