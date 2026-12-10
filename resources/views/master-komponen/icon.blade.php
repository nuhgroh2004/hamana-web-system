@props(['name' => null])

@php
    $paths = [
        'dash' => '<rect x="2" y="2" width="5" height="6"/><rect x="9" y="2" width="5" height="3"/><rect x="2" y="10" width="5" height="4"/><rect x="9" y="7" width="5" height="7"/>',
        'req' => '<path d="M3.5 1.5h6l3 3v10h-9zM9.5 1.5v3h3M5.5 8h5M5.5 11h5"/>',
        'clock' => '<circle cx="8" cy="8" r="6.5"/><path d="M8 4.5V8l2.5 1.5"/>',
        'edit' => '<path d="M2 14l1-3.5 8-8 2.5 2.5-8 8zM9.5 4l2.5 2.5"/>',
        'money' => '<rect x="1.5" y="4" width="13" height="8" rx="1"/><circle cx="8" cy="8" r="1.8"/>',
        'book' => '<path d="M2 2.5h4.5A1.5 1.5 0 018 4v10a1.5 1.5 0 00-1.5-1.5H2zM14 2.5H9.5A1.5 1.5 0 008 4v10a1.5 1.5 0 011.5-1.5H14z"/>',
        'user' => '<circle cx="8" cy="5" r="3"/><path d="M2.5 14c0-3 2.5-4.5 5.5-4.5s5.5 1.5 5.5 4.5z"/>',
        'msg' => '<path d="M2 2h12v9H8l-3 3v-3H2zM8 4.5v3M8 9v.2"/>',
        'inbox' => '<path d="M2 9l2-6h8l2 6v4H2zM2 9h4l1 2h2l1-2h4"/>',
        'users' => '<circle cx="6" cy="5" r="2.5"/><path d="M1.5 14c0-3 2-4.5 4.5-4.5s4.5 1.5 4.5 4.5zM10.5 3a2.5 2.5 0 010 4.5M12 9.8c1.6.4 2.5 1.7 2.5 4.2"/>',
        'folder' => '<path d="M1.5 3.5h4l1.5 1.5h7.5v8h-13z"/>',
        'brief' => '<rect x="1.5" y="5" width="13" height="8.5" rx="1"/><path d="M5.5 5V3h5v2M1.5 9h13"/>',
        'shield' => '<path d="M8 1.5l5.5 2v4.5c0 3-2.5 5-5.5 6.5C5 13 2.5 11 2.5 8V3.5z"/><path d="M8 5v4"/>',
        // Ikon satpam berisi (fill) dengan viewBox aslinya; lihat $boxes di bawah.
        'guard' => '<g fill="currentColor" stroke="none" fill-rule="evenodd" clip-rule="evenodd"><path d="M94.41,76.4c5.23,3.31,9.95,4.88,14.01,4.51c0.71,14.33-4.58,22.79-13.96,26.31 c-9.05-3.3-14.41-11.4-14.01-26.53C85.22,80.95,89.89,79.92,94.41,76.4L94.41,76.4z M83.59,23.13l-0.03,0.09 c-6.27-1.17-15.32-1.78-24.87-1.67c-9.65,0.11-19.86,0.95-28.27,2.68l-0.01-0.03C23.08-10.32,93.28-5.39,83.59,23.13L83.59,23.13z M94.46,63.4c7.85,0,14.95,3.18,20.09,8.32c5.14,5.14,8.32,12.25,8.32,20.09c0,7.85-3.18,14.95-8.32,20.09 c-5.14,5.14-12.25,8.32-20.09,8.32c-7.85,0-14.95-3.18-20.09-8.32c-2.45-2.45-4.46-5.35-5.88-8.56H0L3.51,89.9 c7.16-31.46,24.38-18.95,39.3-29.41c0.23-0.2,0.45-0.4,0.67-0.61l0.18-3.27c-0.75-0.65-1.47-1.36-2.12-2.15 c-2.26-2.66-3.2-5.46-4.45-9.16c-0.14-0.47-0.32-0.93-0.47-1.36c-1.54,0-2.87-1.29-3.81-3.12c-0.72-1.44-1.22-3.16-1.4-4.81 c-0.18-1.69-0.04-3.27,0.57-4.27l-0.8-3.81c8.16-1.68,18.11-2.49,27.53-2.6c9.18-0.11,17.8,0.45,23.74,1.52 c-0.44,1.62-0.76,3.14-0.7,3.85c0.83,0.07,1.44,0.54,1.83,1.26c0.5,0.9,0.65,2.23,0.5,3.66c-0.11,1.36-0.5,2.91-1.01,4.27 c-0.93,2.44-2.48,4.42-4.24,4.6c-0.22,0.65-0.39,1.29-0.57,1.94c-0.9,3.05-1.62,5.46-3.48,7.79c-0.83,1.08-1.8,2.05-2.8,2.87 l0.18,2.91c1.03,1.41,2.16,2.52,3.44,3.33c2.4,1.26,5.36,1.68,8.55,2.01C87.36,64.08,90.83,63.4,94.46,63.4L94.46,63.4z M111.34,74.94c-4.32-4.32-10.29-6.99-16.88-6.99c-6.59,0-12.56,2.67-16.88,6.99c-4.32,4.32-6.99,10.29-6.99,16.88 c0,6.59,2.67,12.56,6.99,16.88c4.32,4.32,10.29,6.99,16.88,6.99c6.59,0,12.56-2.67,16.88-6.99c4.32-4.32,6.99-10.29,6.99-16.88 C118.34,85.23,115.66,79.26,111.34,74.94L111.34,74.94z M49.86,12.47h15.17c0.36,0,0.65,0.29,0.65,0.65v3.5 c0,0.36-0.29,0.65-0.65,0.65H49.86c-0.36,0-0.65-0.29-0.65-0.65v-3.5C49.21,12.76,49.5,12.47,49.86,12.47L49.86,12.47z M69.72,58.23c-4.05,2.7-6.53,4.19-11.77,4.06c-5.1-0.08-7.77-1.8-11.84-4.38C45.81,74.93,70.15,75.95,69.72,58.23L69.72,58.23z M75.8,45.87c0.22-0.75,0.47-1.54,0.75-2.48c0.11-0.4,0.5-0.68,0.9-0.61c1.18,0.22,2.37-1.51,3.2-3.59 c0.47-1.26,0.83-2.62,0.93-3.84c0.11-1.15,0-2.15-0.32-2.77c-0.32-0.59-1.21-0.25-1.87-0.83c-3.4,9.02-33.06,13.1-45.2,0.68 c-0.43,0.68-0.5,1.9-0.36,3.27c0.18,1.44,0.61,3.02,1.26,4.27c0.75,1.47,1.72,2.48,2.69,2.23c0.4-0.11,0.83,0.11,0.97,0.5 c0.29,0.79,0.47,1.4,0.68,2.01C45.73,63.19,69.63,64.64,75.8,45.87L75.8,45.87z M21.8,83.08h15.17c0.36,0,0.65,0.29,0.65,0.65v3.5 c0,0.36-0.29,0.65-0.65,0.65H21.8c-0.36,0-0.65-0.29-0.65-0.65v-3.5C21.15,83.37,21.44,83.08,21.8,83.08L21.8,83.08z M94.44,83.31 c2.89,1.83,5.5,2.7,7.74,2.49c0.39,7.91-2.53,12.58-7.71,14.53c-5-1.82-7.96-6.3-7.74-14.65C89.36,85.81,91.94,85.25,94.44,83.31 L94.44,83.31z"/></g>',
        'pen' => '<path d="M2 14.5h12M3 11l7.5-7.5 2 2L5 13H3z"/>',
        'lock' => '<rect x="3" y="7" width="10" height="7" rx="1.5"/><path d="M5 7V5a3 3 0 016 0v2"/>',
        'db' => '<ellipse cx="8" cy="4" rx="5.5" ry="2"/><path d="M2.5 4v8c0 1.1 2.5 2 5.5 2s5.5-.9 5.5-2V4M2.5 8c0 1.1 2.5 2 5.5 2s5.5-.9 5.5-2"/>',
        'swap' => '<path d="M2 5h11l-3-3M14 11H3l3 3"/>',
        'calc' => '<rect x="3" y="1.5" width="10" height="13" rx="1.5"/><path d="M5.5 4.5h5M5.5 8h1M9.5 8h1M5.5 11h1M9.5 11h1"/>',
        'chart' => '<path d="M2 14V2M2 14h12M5 11V8M8.5 11V5M12 11V7"/>',
        'gear' => '<g transform="scale(.6667)" stroke-width="2.4"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/></g>',
        'down' => '<path d="M4 6l4 4 4-4"/>',
        'globe' => '<circle cx="8" cy="8" r="6.2"/><path d="M1.8 8h12.4M8 1.8c-2.4 2.6-2.4 9.8 0 12.4M8 1.8c2.4 2.6 2.4 9.8 0 12.4"/>',
        'camera' => '<path d="M2 5h2.5l1-1.5h5L11.5 5H14v8H2z"/><circle cx="8" cy="9" r="2.2"/>',
        'ban' => '<circle cx="8" cy="8" r="6"/><path d="M3.8 12.2l8.4-8.4"/>',
        'search' => '<circle cx="7" cy="7" r="4.5"/><path d="M10.5 10.5L14 14"/>',
        'check' => '<path d="M3 8.5l3.5 3.5L13 4.5"/>',
        'info' => '<circle cx="8" cy="8" r="6.2"/><path d="M8 7.2v4M8 5v.1"/>',
        'warning' => '<path d="M8 1.8l6.2 11.4H1.8z"/><path d="M8 6v3.5M8 11.4v.1"/>',
        'logout' => '<path d="M6 2H2.5v12H6M9 11l3-3-3-3M12 8H5.5"/>',
        'back' => '<path d="M13 8H3M7 4L3 8l4 4"/>',
        'plus' => '<path d="M8 3v10M3 8h10"/>',
        'trash' => '<path d="M2.5 4h11M6 4V2.5h4V4M4 4l.7 10h6.6L12 4M6.5 7v4M9.5 7v4"/>',
        'close' => '<path d="M4 4l8 8M12 4l-8 8"/>',
    ];

    // Sebagian ikon memakai viewBox aslinya (bukan 16x16), mis. ikon satpam.
    $boxes = [
        'guard' => '0 0 122.88 120.23',
    ];

    // Ikon semat diambil langsung dari library Bootstrap Icons agar bentuknya
    // konsisten dengan paket aslinya. Berkas SVG disalin ke resources/icons.
    $libraryIcons = [
        'pin' => 'pin-angle.svg',
        'pin-fill' => 'pin-angle-fill.svg',
        'eye' => 'eye.svg',
        'eye-slash' => 'eye-slash.svg',
        'arrow' => 'arrow-right.svg',
        'arrow-left' => 'arrow-left.svg',
        'plus-lg' => 'plus-lg.svg',
        'dash-lg' => 'dash-lg.svg',
        'pencil' => 'pencil.svg',
        'trash-can' => 'trash-can.svg',
        'save' => 'save.svg',
        'x-lg' => 'x-lg.svg',
        'download' => 'download.svg',
        'undo' => 'undo.svg',
        'redo' => 'redo.svg',
        'chevron-down' => 'chevron-down.svg',
        'check2' => 'check2.svg',
        'factory' => 'building.svg',
        'production' => 'gear-wide-connected.svg',
        'shield-check' => 'shield-check.svg',
        'award' => 'award.svg',
        'truck' => 'truck.svg',
        'scissors' => 'scissors.svg',
        'floor' => 'floor.svg',
        'side-frame' => 'side-frame.svg',
        'axle' => 'axle.svg',
        'main-assy' => 'main-assy.svg',
        'painting' => 'painting.svg',
        'electric-fitting' => 'electric-fitting.svg',
        'inspection' => 'inspection.svg',
        'exclamation-triangle' => 'exclamation-triangle.svg',
        'calendar' => 'calendar3.svg',
        'person' => 'person.svg',
        'arrow-left-right' => 'arrow-left-right.svg',
        'chevron-left' => 'chevron-left.svg',
        'chevron-right' => 'chevron-right.svg',
        'box-seam' => 'box-seam.svg',
    ];

    $fillIcons = [];

    if ($name && isset($libraryIcons[$name])) {
        $markup = @file_get_contents(resource_path('icons/'.$libraryIcons[$name]));

        // Buang metadata C2PA agar tidak ikut ter-render sebagai teks base64.
        if ($markup !== false) {
            $markup = preg_replace('/<metadata>.*?<\/metadata>/s', '', $markup);
        }

        if ($markup !== false && preg_match('/<svg[^>]*>(.*?)<\/svg>/s', $markup, $matches)) {
            $paths[$name] = $matches[1];

            if (preg_match('/viewBox="([^"]+)"/', $markup, $box)) {
                $boxes[$name] = $box[1];
            }

            // Ikon Bootstrap Icons memakai fill; ikon buatan sendiri (mis. tahap
            // produksi) menulis fill="none" di root dan digambar dengan stroke.
            if (! preg_match('/<svg[^>]*\bfill="none"/', $markup)) {
                $fillIcons[] = $name;
            }
        }
    }
@endphp

@if ($name && isset($paths[$name]))
    <svg {{ $attributes->merge(['class' => 'i'.(in_array($name, $fillIcons, true) ? ' i-fill' : '')]) }} viewBox="{{ $boxes[$name] ?? '0 0 16 16' }}" aria-hidden="true">{!! $paths[$name] !!}</svg>
@endif
