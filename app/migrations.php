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
        [
            'mid'  => '0002_batch1_operasional_identity',
            'note' => 'Batch 1 (checklist, readiness, manifest, CSV) + identitas legal PT MHUTU GLOBAL SISTEM',
            'run'  => function (): string {
                install_schema(); // sinkronkan schema (semua tabel Batch 1 sudah ada sejak baseline)
                // Upgrade teks identitas bawaan HANYA bila masih persis nilai lama v1.0.0
                // (instalasi yang sudah dikustomisasi tidak disentuh).
                $upgrade = [
                    'site_long'   => ['Manajemen Haji & Umrah Terpadu Terpercaya', 'Manajemen Haji dan Umrah Terpadu'],
                    'seo_suffix'  => ['MHUTU — Manajemen Haji & Umrah Terpadu Terpercaya', 'MHUTU — Manajemen Haji dan Umrah Terpadu'],
                    'office_name' => ['MHUTU Pusat', 'PT MHUTU GLOBAL SISTEM'],
                ];
                $n = 0;
                foreach ($upgrade as $k => [$old, $new]) {
                    if (setting($k) === $old) {
                        save_setting($k, $new);
                        $n++;
                    }
                }
                // Key legalitas baru ditebalkan ke DB agar tampil konsisten di admin
                foreach (['legal_entity', 'legal_desc', 'mou_partner', 'partner_arofah'] as $k) {
                    save_setting($k, (string)default_settings()[$k]);
                    $n++;
                }
                return 'identitas legal + ' . $n . ' setting disinkronkan';
            },
        ],
        [
            'mid'  => '0003_batch2_keuangan',
            'note' => 'Batch 2 keuangan menyeluruh: fee_schedules bentuk blueprint, seed kurs SAR/USD & fee channel',
            'run'  => function (): string {
                $pdo = db();
                // fee_schedules v1.0 berbentuk lama (name/appliesTo/amount) dan BELUM PERNAH dipakai UI —
                // jika masih bentuk lama, buang lalu biarkan install_schema membuat bentuk blueprint
                // (channel + feeBps + fixedFeeAmount + settlementDays).
                $isMysql = (cfg()['db']['driver'] ?? 'mysql') === 'mysql';
                try {
                    $names = [];
                    if ($isMysql) {
                        $names = array_map(static fn($r) => $r['Field'], $pdo->query('SHOW COLUMNS FROM fee_schedules')->fetchAll());
                    } else {
                        $names = array_map(static fn($c) => $c['name'], $pdo->query('PRAGMA table_info(fee_schedules)')->fetchAll());
                    }
                    if (in_array('name', $names, true)) {
                        $pdo->exec('DROP TABLE fee_schedules');
                        install_schema();
                    }
                } catch (Throwable) {
                    install_schema(); // tabel belum ada sama sekali → buat
                }
                // Seed kurs manual awal (hanya bila tabel fx_rates masih kosong)
                $n = $pdo->query('SELECT COUNT(*) c FROM fx_rates')->fetch()['c'];
                if ((int)$n === 0) {
                    $st = $pdo->prepare('INSERT INTO fx_rates (tenantId, currency, rateToIdr, asOf, source, createdAt) VALUES (?,?,?,?,?,?)');
                    $today = date('Y-m-d');
                    $now = date('Y-m-d H:i:s');
                    $st->execute([1, 'SAR', 4300, $today, 'manual_terdokumentasi (seed awal — WAJIB diganti kurs resmi berdokumen)', $now]);
                    $st->execute([1, 'USD', 15800, $today, 'manual_terdokumentasi (seed awal — WAJIB diganti kurs resmi berdokumen)', $now]);
                }
                // Seed fee channel pembayaran standar (hanya bila kosong)
                $nf = $pdo->query('SELECT COUNT(*) c FROM fee_schedules')->fetch()['c'];
                if ((int)$nf === 0) {
                    $st = $pdo->prepare('INSERT INTO fee_schedules (tenantId, channel, feeBps, fixedFeeAmount, settlementDays, active) VALUES (?,?,?,?,?,?)');
                    foreach ([
                        ['transfer_bca', 0, 0, 1],
                        ['va_mandiri', 0, 4000, 1],
                        ['va_bni', 0, 4000, 1],
                        ['tunai', 0, 0, 0],
                        ['gateway', 290, 2500, 2],
                    ] as [$ch, $bps, $fix, $days]) {
                        $st->execute([1, $ch, $bps, $fix, $days, 1]);
                    }
                }
                // Seed 2 PO valas terbuka (demo revaluasi) — hanya bila tabel masih kosong.
                // seed_data() dipanggil dulu (idempoten) karena migrasi berjalan SEBELUM
                // self-heal seeding bootstrap — supplier demo harus sudah ada.
                $no = $pdo->query('SELECT COUNT(*) c FROM supplier_orders')->fetch()['c'];
                if ((int)$no === 0) {
                    try {
                        seed_data();
                    } catch (Throwable $e) {
                        error_log('[MHUTU] seed_data dalam migrasi 0003 gagal: ' . $e->getMessage());
                    }
                    $sid1 = (int)($pdo->query("SELECT id FROM suppliers WHERE code='SUP-001'")->fetch()['id'] ?? 0);
                    $sid3 = (int)($pdo->query("SELECT id FROM suppliers WHERE code='SUP-003'")->fetch()['id'] ?? 0);
                    if ($sid1 > 0 && $sid3 > 0) {
                        $st = $pdo->prepare('INSERT INTO supplier_orders (publicId, tenantId, supplierId, departureId, number, serviceDesc, currency, amount, rateToIdr, status, promisedAt, fulfilledAt, evidenceNote, createdAt, updatedAt) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                        $now = date('Y-m-d H:i:s');
                        $st->execute(['po_seed_1', 1, $sid1, null, 'PO-2026-0001', 'Paket hotel Makkah kloter demo (PO valas untuk uji revaluasi)', 'SAR', 250000, 4250, 'confirmed', null, null, 'PO demo Batch 2 — kurs tertimbang Rp4.250', $now, $now]);
                        $st->execute(['po_seed_2', 1, $sid3, null, 'PO-2026-0002', 'Kargo perlengkapan jamaah (PO valas untuk uji revaluasi)', 'USD', 30000, 15500, 'sent', null, null, 'PO demo Batch 2 — kurs tertimbang Rp15.500', $now, $now]);
                    }
                }
                return 'fee_schedules bentuk blueprint + seed kurs SAR/USD + 5 channel fee + 2 PO valas demo';
            },
        ],
        [
            'mid'  => '0004_batch3_logistik',
            'note' => 'Batch 3 rooming/bus/bagasi: sinkron schema + seed armada demo kloter 1 (bus_assignments bookingPilgrimId=0)',
            'run'  => function (): string {
                $pdo = db();
                install_schema(); // semua tabel Batch 3 sudah ada sejak baseline — cukup sinkron
                // Armada demo untuk kloter 1 hanya bila belum ada baris armada sama sekali
                $nf = (int)$pdo->query('SELECT COUNT(*) c FROM bus_assignments')->fetch()['c'];
                $added = 0;
                if ($nf === 0) {
                    $dep1 = (int)($pdo->query('SELECT MIN(id) i FROM departures')->fetch()['i'] ?? 0);
                    if ($dep1 > 0) {
                        $now = date('Y-m-d H:i:s');
                        $st = $pdo->prepare('INSERT INTO bus_assignments (publicId, tenantId, departureId, bookingPilgrimId, busNo, seatNo, plateNo, driverName, capacity, assignedByName, assignedRole, createdAt, updatedAt) VALUES (?,?,?,?,?,0,?,?,?,?,?,?,?)');
                        $st->execute(['bus_seed_1', 1, $dep1, 0, 'Bus A', 'B 1234 UMH', 'Ust. Hasyim (demo)', 28, 'migrasi 0004', 'SYSTEM', $now, $now]);
                        $added++;
                    }
                }
                return 'schema sinkron + ' . $added . ' armada demo';
            },
        ],
        [
            'mid'  => '0005_batch4_agen',
            'note' => 'Batch 4 agen power up: kolom approval L1 (change requests) + struktur downline demo level 2',
            'run'  => function (): string {
                $pdo = db();
                install_schema();
                // Kolom approval level 1 untuk tabel commission_change_requests (instalasi lama)
                $isMysql = (cfg()['db']['driver'] ?? 'mysql') === 'mysql';
                $cols = [];
                if ($isMysql) {
                    $cols = array_map(static fn($r) => $r['Field'], $pdo->query('SHOW COLUMNS FROM commission_change_requests')->fetchAll());
                } else {
                    $cols = array_map(static fn($c) => $c['name'], $pdo->query('PRAGMA table_info(commission_change_requests)')->fetchAll());
                }
                $n = 0;
                if (!in_array('approvedByL1', $cols, true)) {
                    $pdo->exec('ALTER TABLE commission_change_requests ADD COLUMN approvedByL1 TEXT');
                    $n++;
                }
                if (!in_array('approvedAtL1', $cols, true)) {
                    $pdo->exec('ALTER TABLE commission_change_requests ADD COLUMN approvedAtL1 TEXT');
                    $n++;
                }
                // Struktur downline demo level 2 (agen 3 di bawah agen 2) bila hanya ada struktur baseline
                $ns = (int)$pdo->query('SELECT COUNT(*) c FROM commission_structures')->fetch()['c'];
                if ($ns <= 1) {
                    $now = date('Y-m-d H:i:s');
                    $a3 = (int)($pdo->query("SELECT id FROM agents WHERE code='AG-003'")->fetch()['id'] ?? 0);
                    $a2 = (int)($pdo->query("SELECT id FROM agents WHERE code='AG-002'")->fetch()['id'] ?? 0);
                    if ($a3 > 0 && $a2 > 0) {
                        $pdo->prepare("INSERT INTO commission_structures (publicId, tenantId, agentId, uplineAgentId, level, bps, active, note, createdAt) VALUES (?,?,?,?,?,?,1,?,?)")
                            ->execute(['cstr_2', 1, $a3, $a2, 2, 25, 'demo level 2 (migrasi 0005)', $now]);
                        $n++;
                    }
                }
                return 'kolom approval L1 (' . $n . ' perubahan) + struktur downline demo level 2';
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
