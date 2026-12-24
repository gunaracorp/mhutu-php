<?php
/**
 * MHUTU — Migration System Formal
 * ═══════════════════════════════════════════════════════════════
 * Migrasi tertunda dijalankan otomatis oleh bootstrap & tercatat di
 * tabel `migrations`. Aman dipanggil ulang (idempoten).
 *
 * Pemakaian:
 *   php migrate.php            → jalankan migrasi tertunda
 *   php migrate.php --status   → tampilkan status tanpa menjalankan
 */

declare(strict_types=1);

/** Daftar migrasi versi MHUTU — tambahkan di sini (JANGAN ubah migrasi lama). */
function migrations_list(): array
{
    return [
        [
            'mid'  => '0001_baseline_85_tables',
            'note' => 'Baseline 85 tabel porting blueprint 81 model Prisma',
            'run'  => function (): string {
                install_schema();
                return 'schema dasar tersinkron';
            },
        ],
    ];
}

function migrations_status(): array
{
    $done = [];
    try {
        foreach (db()->query('SELECT mid FROM migrations') as $row) {
            $done[$row['mid']] = true;
        }
    } catch (Throwable) {
        install_schema();
        foreach (db()->query('SELECT mid FROM migrations') as $row) {
            $done[$row['mid']] = true;
        }
    }
    $out = [];
    foreach (migrations_list() as $m) {
        $out[] = ['mid' => $m['mid'], 'note' => $m['note'], 'done' => isset($done[$m['mid']])];
    }
    return $out;
}

function migrations_run(): array
{
    $res = ['ran' => [], 'skipped' => 0, 'errors' => []];
    foreach (migrations_status() as $m) {
        if ($m['done']) {
            $res['skipped']++;
            continue;
        }
        try {
            foreach (migrations_list() as $cand) {
                if ($cand['mid'] !== $m['mid']) {
                    continue;
                }
                $info = ($cand['run'])();
                insert_ignore('migrations', [
                    'mid' => $cand['mid'], 'note' => mb_substr($info, 0, 190), 'doneAt' => date('Y-m-d H:i:s'),
                ]);
                $res['ran'][] = $cand['mid'];
            }
        } catch (Throwable $e) {
            $res['errors'][] = $m['mid'] . ': ' . $e->getMessage();
            error_log('[MHUTU] migrasi gagal ' . $m['mid'] . ': ' . $e->getMessage());
        }
    }
    return $res;
}
