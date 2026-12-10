@php
    $tabs = [
        ['produksi', 'Produksi', 'production', 'dashboard-produksi.index'],
        ['safety', 'Safety', 'shield-check', 'dashboard-produksi.safety'],
        ['quality', 'Quality', 'award', 'dashboard-produksi.quality'],
        ['delivery', 'Delivery', 'truck', 'dashboard-produksi.delivery'],
    ];
@endphp

<div class="pills" id="tabs" role="tablist">
    @foreach ($tabs as [$slug, $label, $icon, $route])
        <a class="pill-b {{ $tab === $slug ? 'on' : '' }}" href="{{ route($route) }}" data-tab="{{ $slug }}">
            <x-master-komponen::icon :name="$icon" />{{ $label }}@if (in_array($slug, ['safety', 'quality'], true))<span class="cnt" data-badge="{{ $slug }}" hidden></span>@endif
        </a>
    @endforeach
</div>
