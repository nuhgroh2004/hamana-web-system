@php
    // Ikon yang dirender ulang oleh JS (daftar proyek, chip, tahap, kalender).
    // <template> membuat markup Blade bisa dipakai ulang tanpa path SVG manual.
    $jsIcons = ['box-seam', 'building', 'production', 'calendar', 'clock', 'plus', 'scissors', 'floor', 'side-frame', 'axle', 'main-assy', 'painting', 'electric-fitting', 'inspection', 'chevron-left', 'chevron-right', 'exclamation-triangle'];
@endphp

@foreach ($jsIcons as $icon)
    <template data-icon="{{ $icon }}"><x-master-komponen::icon :name="$icon" /></template>
@endforeach
