<?php
/* Ikon garis dengan satu gaya. Cara pakai: <?= icon('cart') ?> */
function icon(string $name): string
{
    static $paths = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'cart' => '<path d="M3 4h2l2.4 11h11l2.1-8H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'food' => '<path d="M3 12h18l-2 7H5z"/><path d="M7 12a5 4 0 0 1 10 0"/>',
        'care' => '<path d="M9 9h6l1 3v9H8v-9z"/><path d="M10 9V5h5M12 5V3h-3"/>',
        'toy' => '<circle cx="12" cy="12" r="8"/><path d="M5 8q7 5 14 0M5 16q7-5 14 0"/>',
        'home' => '<path d="m3 11 9-7 9 7"/><path d="M6 10v10h12V10M10 20v-5h4v5"/>',
        'kucing' => '<path d="M5 11V4l5 3h4l5-3v7a7 7 0 0 1-14 0z"/><path d="M9.5 11v.5M14.5 11v.5M11 15h2"/>',
        'anjing' => '<path d="M7 6q5-3 10 0v8a5 5 0 0 1-10 0z"/><path d="M7 6 3 8l1 6 3-1M17 6l4 2-1 6-3-1M10 11v.5M14 11v.5M11 15h2"/>',
        'ikan' => '<path d="M3 12q6-8 13 0-7 8-13 0z"/><path d="m16 12 5-4v8zM7 11v.5"/>',
        'burung' => '<path d="M4 14a6 6 0 0 0 12 0V9a4 4 0 0 1 8 0h-4M4 14l-2-6 7 4M10 20v2M13 20v2"/>',
        'kelinci' => '<path d="M9 11C6 2 10 1 11 10M15 11c3-9-1-10-2-1"/><circle cx="12" cy="15.5" r="5.5"/><path d="M10 15v.5M14 15v.5"/>',
        'truck' => '<path d="M2 6h12v10H2zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'bell' => '<path d="M6 17V11a6 6 0 0 1 12 0v6l2 1H4zM10 21h4"/>',
        'box' => '<path d="m12 3 9 5v9l-9 5-9-5V8z"/><path d="m3 8 9 5 9-5M12 13v9"/>',
        'grid' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.5M4 12h.5M4 18h.5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3.500 3.500 0 0 1 0 7M18 14a6 6 0 0 1 3.500 6"/>',
        'money' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.5M17.5 12h.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'tag' => '<path d="M3 11V3h8l10 10-8 8z"/><circle cx="8" cy="8" r="1.5"/>',
        'alert' => '<path d="m12 3 10 17H2z"/><path d="M12 10v4M12 17v.5"/>',
        'heart' => '<path d="M12 20S3 14.5 3 8.5A4.5 4.5 0 0 1 12 6a4.500 4.500 0 0 1 9 2.500C21 14.5 12 20 12 20z"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? $paths['heart']) . '</svg>';
}

/** Ikon untuk kategori bawaan (berdasarkan ID di tabel categories). */
function category_icon(int $id): string
{
    return icon([1 => 'food', 2 => 'care', 3 => 'toy', 4 => 'home'][$id] ?? 'box');
}

/** Nama jenis hewan tanpa emoji. */
function species_name(string $key): string
{
    return ucfirst($key);
}
