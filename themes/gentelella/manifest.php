<?php
/**
 * Manifest tema Gentelella — dibaca app/theme.php (theme_list()).
 * Tetapkan versi upstream & SHA-256 file dist di README.md tema ini.
 */
if (!function_exists('theme_layout')) {
    http_response_code(404); // hanya dibaca app/theme.php
    exit;
}
return [
    'name' => 'Gentelella',
    'version' => '4.2.2',
    'desc' => 'Gentelella 2026 v4 — vanilla JS tanpa Bootstrap/jQuery. Sidebar gelap & aksen teal, mode gelap, palet perintah Ctrl+K berisi modul MHUTU, sidebar rail, laci seluler.',
    'source' => 'https://github.com/ColorlibHQ/gentelella',
    'license' => 'MIT',
    'vendor' => ['gentelella' => '4.2.2'],
    'supports' => ['dark' => 'Mode gelap', 'command_palette' => 'Palet perintah Ctrl+K', 'rail' => 'Sidebar rail', 'drawer' => 'Laci seluler'],
    'preview' => ['sidebar' => '#1a2332', 'accent' => '#1abb9c', 'bg' => '#f5f7fb'],
];
