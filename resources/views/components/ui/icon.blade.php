@props(['name'])

@php
    $paths = [
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16" />',
        'x' => '<path d="M6 6l12 12M18 6L6 18" />',
        'panel-left' => '<rect x="3" y="4" width="18" height="16" rx="2" /><path d="M9 4v16" />',
        'layout-dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" />',
        'shopping-bag' => '<path d="M6 8h12l1 12H5L6 8Z" /><path d="M9 8V6a3 3 0 0 1 6 0v2" />',
        'megaphone' => '<path d="m3 11 18-5v12L3 13v-2Z" /><path d="M11 15.5 12.5 21H9l-1.5-7" />',
        'settings' => '<path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z" /><path d="m19.4 15 .1.1a2 2 0 1 1-2.8 2.8l-.1-.1a2 2 0 0 0-3.4 1.4V19a2 2 0 1 1-4 0v-.2a2 2 0 0 0-3.4-1.4l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A2 2 0 0 0 1.6 11H1.5a2 2 0 1 1 0-4h.2a2 2 0 0 0 1.4-3.4L3 3.5a2 2 0 1 1 2.8-2.8l.1.1A2 2 0 0 0 9.3 0V0a2 2 0 1 1 4 0v.2a2 2 0 0 0 3.4 1.4l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A2 2 0 0 0 20.9 8h.1a2 2 0 1 1 0 4h-.2a2 2 0 0 0-1.4 3Z" />',
        'log-out' => '<path d="M10 17l5-5-5-5M15 12H3" /><path d="M21 19V5a2 2 0 0 0-2-2h-6" />',
        'plus' => '<path d="M12 5v14M5 12h14" />',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6" />',
        'check' => '<path d="m5 12 4 4L19 6" />',
        'alert-circle' => '<circle cx="12" cy="12" r="9" /><path d="M12 8v4M12 16h.01" />',
        'info' => '<circle cx="12" cy="12" r="9" /><path d="M12 11v5M12 8h.01" />',
        'help-circle' => '<circle cx="12" cy="12" r="9" /><path d="M9.5 9a2.5 2.5 0 1 1 4.2 1.8c-1 .8-1.7 1.2-1.7 2.7M12 16h.01" />',
        'chevron-left' => '<path d="m15 18-6-6 6-6" />',
        'chevron-right' => '<path d="m9 18 6-6-6-6" />',
        'chevron-down' => '<path d="m6 9 6 6 6-6" />',
        'rotate-ccw' => '<path d="M3 12a9 9 0 1 0 3-6.7" /><path d="M3 4v6h6" />',
        'pencil' => '<path d="m4 16-.8 4.8L8 20l11.5-11.5a2.8 2.8 0 0 0-4-4L4 16Z" /><path d="m14 6 4 4" />',
        'trash-2' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" />',
        'key-round' => '<circle cx="7.5" cy="16.5" r="3.5" /><path d="m10 14 8-8M15 9l2 2M17 7l2 2" />',
        'eye' => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z" /><circle cx="12" cy="12" r="2.5" />',
        'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6M8 13h8M8 17h6" />',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'h-5 w-5']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    {!! $paths[$name] ?? $paths['info'] !!}
</svg>
