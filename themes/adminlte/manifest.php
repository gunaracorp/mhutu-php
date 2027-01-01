<?php
/**
 * Manifest tema AdminLTE 4 — dibaca app/theme.php (theme_list()).
 * Tetapkan versi upstream & SHA-256 file dist di README.md tema ini.
 */
if (!function_exists('theme_layout')) {
    http_response_code(404); // hanya dibaca app/theme.php
    exit;
}
return [
    'name' => 'AdminLTE 4',
    'version' => '4.10.6',
    'desc' => 'AdminLTE v4 di atas Bootstrap 5 (memakai bundle JS Bootstrap). Mode terang/gelap/otomatis, sidebar treeview dengan filter menu, tombol layar penuh, menu pengguna. Aset dist resmi dari npm, tanpa CDN.',
    'source' => 'https://github.com/ColorlibHQ/AdminLTE',
    'license' => 'MIT',
    'vendor' => ['admin-lte' => '4.10.6', 'bootstrap' => '5.3.9'],
    'supports' => ['dark' => 'Mode gelap', 'treeview' => 'Menu ber-treeview', 'menu_search' => 'Filter menu', 'fullscreen' => 'Layar penuh'],
    'preview' => ['sidebar' => '#343a40', 'accent' => '#0d6efd', 'bg' => '#f8f9fa'],
];
