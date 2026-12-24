<?php
/**
 * MHUTU — CLI Migration Runner
 * ═══════════════════════════════════════════════════════════════
 * Pemakaian (cPanel Terminal / SSH):
 *   php migrate.php            → jalankan migrasi tertunda
 *   php migrate.php --status   → tampilkan status tanpa menjalankan
 *
 * Aman dijalankan ulang (idempoten).
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

echo "MHUTU " . MHUTU_VERSION . " (" . MHUTU_CODENAME . ") — migrations\n";
echo "Driver DB: " . db_driver() . "\n";

if (in_array('--status', $argv, true)) {
    foreach (migrations_status() as $m) {
        printf("  [%s] %-30s %s\n", $m['done'] ? 'x' : ' ', $m['mid'], $m['note']);
    }
    exit(0);
}

$res = migrations_run();
foreach ($res['ran'] as $mid) {
    echo "  + dijalankan : {$mid}\n";
}
echo "  . dilewati   : {$res['skipped']} (sudah selesai sebelumnya)\n";
foreach ($res['errors'] as $e) {
    echo "  X GAGAL      : {$e}\n";
}
echo $res['errors'] ? "Selesai DENGAN ERROR\n" : "Selesai — skema mutakhir.\n";
exit($res['errors'] ? 1 : 0);
