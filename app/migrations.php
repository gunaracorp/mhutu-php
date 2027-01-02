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
        [
            'mid'  => '0006_batch5_vault_procmatch',
            'note' => 'Batch 5 vault + 3-way match + gudang: sinkron schema + Gudang Jeddah + PO bergaris demo lengkap (GR + faktur cocok)',
            'run'  => function (): string {
                $pdo = db();
                install_schema(); // semua tabel Batch 5 sudah ada sejak baseline — cukup sinkron
                $n = 0;
                $now = date('Y-m-d H:i:s');
                // Gudang kedua (Jeddah) bila hanya ada satu gudang
                $nw = (int)$pdo->query('SELECT COUNT(*) c FROM warehouses')->fetch()['c'];
                if ($nw <= 1) {
                    insert_ignore('warehouses', ['tenantId' => 1, 'code' => 'GDG-JED', 'name' => 'Gudang Jeddah', 'active' => 1, 'createdAt' => $now]);
                    $n++;
                }
                // PO bergaris demo lengkap (PO → GR → faktur cocok) bila belum ada garis PO sama sekali
                $nl = (int)$pdo->query('SELECT COUNT(*) c FROM supplier_order_lines')->fetch()['c'];
                if ($nl === 0) {
                    $sid = (int)($pdo->query("SELECT id FROM suppliers WHERE code='SUP-005'")->fetch()['id'] ?? 0);
                    $kit = (int)($pdo->query("SELECT id FROM inventory_items WHERE sku='KIT-UMRAH-STD'")->fetch()['id'] ?? 0);
                    $kop = (int)($pdo->query("SELECT id FROM inventory_items WHERE sku='KOPER-32IN'")->fetch()['id'] ?? 0);
                    $gjkt = (int)($pdo->query("SELECT id FROM warehouses WHERE code='GDG-JKT'")->fetch()['id'] ?? 0);
                    if ($sid > 0 && $kit > 0 && $kop > 0) {
                        // PO IDR 14.000.000: kit 50 × 150rb + koper 10 × 650rb
                        insert_ignore('supplier_orders', [
                            'publicId' => 'po_seed_b5', 'tenantId' => 1, 'supplierId' => $sid, 'departureId' => null,
                            'number' => 'PO-2026-0003', 'serviceDesc' => 'Kit & koper jamaah kloter demo (PO bergaris 3-way match)',
                            'currency' => 'IDR', 'amount' => 14000000, 'rateToIdr' => 1, 'status' => 'fulfilled',
                            'promisedAt' => null, 'fulfilledAt' => $now, 'evidenceNote' => 'Demo Batch 5 — PO bergaris dengan GR penuh dan faktur yang cocok',
                            'createdAt' => $now, 'updatedAt' => $now,
                        ]);
                        $oid = (int)($pdo->query("SELECT id FROM supplier_orders WHERE tenantId=1 AND number='PO-2026-0003'")->fetch()['id'] ?? 0);
                        if ($oid > 0) {
                            insert_ignore('supplier_order_lines', ['orderId' => $oid, 'description' => 'Kit Umrah Standar', 'qty' => 50, 'unitPriceAmount' => 150000, 'inventoryItemId' => $kit]);
                            insert_ignore('supplier_order_lines', ['orderId' => $oid, 'description' => 'Koper 32 inci', 'qty' => 10, 'unitPriceAmount' => 650000, 'inventoryItemId' => $kop]);
                            $l1 = (int)($pdo->query('SELECT id FROM supplier_order_lines WHERE orderId=' . $oid . ' AND description=\'Kit Umrah Standar\'')->fetch()['id'] ?? 0);
                            $l2 = (int)($pdo->query('SELECT id FROM supplier_order_lines WHERE orderId=' . $oid . ' AND description=\'Koper 32 inci\'')->fetch()['id'] ?? 0);
                            // GR penuh
                            insert_ignore('goods_receipts', [
                                'publicId' => 'gr_seed_b5', 'tenantId' => 1, 'supplierOrderId' => $oid,
                                'number' => 'GR-2026-0001', 'receivedAt' => date('Y-m-d'), 'status' => 'selesai',
                                'note' => 'Demo Batch 5 — seluruh garis diterima lengkap',
                                'createdByName' => 'migrasi 0006', 'createdAt' => $now,
                            ]);
                            $gid = (int)($pdo->query("SELECT id FROM goods_receipts WHERE tenantId=1 AND number='GR-2026-0001'")->fetch()['id'] ?? 0);
                            if ($gid > 0) {
                                insert_ignore('goods_receipt_lines', ['goodsReceiptId' => $gid, 'orderLineId' => $l1, 'description' => 'Kit Umrah Standar', 'qty' => 50, 'inventoryItemId' => $kit]);
                                insert_ignore('goods_receipt_lines', ['goodsReceiptId' => $gid, 'orderLineId' => $l2, 'description' => 'Koper 32 inci', 'qty' => 10, 'inventoryItemId' => $kop]);
                                // stok MASUK + update saldo (dipanggil hanya bila belum ada movement GR-2026-0001)
                                $mv = (int)$pdo->query("SELECT COUNT(*) c FROM stock_movements WHERE refType='GR' AND refId='GR-2026-0001'")->fetch()['c'];
                                if ($mv === 0) {
                                    $stm = $pdo->prepare('INSERT INTO stock_movements (tenantId, itemId, kind, qty, balanceAfter, warehouseId, refType, refId, note, actorName, occurredAt) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                                    foreach ([[$kit, 50, 'Kit Umrah Standar'], [$kop, 10, 'Koper 32 inci']] as [$iid, $qty, $nm]) {
                                        $cur = (int)$pdo->query('SELECT qtyOnHand FROM inventory_items WHERE id=' . $iid)->fetch()['qtyOnHand'];
                                        $after = $cur + $qty;
                                        $stm->execute([1, $iid, 'MASUK', $qty, $after, $gjkt ?: null, 'GR', 'GR-2026-0001', 'GR ' . $nm . ' — migrasi 0006', 'migrasi 0006', $now]);
                                        $pdo->prepare('UPDATE inventory_items SET qtyOnHand=?, updatedAt=? WHERE id=?')->execute([$after, $now, $iid]);
                                    }
                                }
                            }
                            // Faktur supplier cocok (harga satuan sama dengan PO)
                            $detail = [
                                'checkedAt' => $now,
                                'poNumber'  => 'PO-2026-0003',
                                'grCount'   => 1,
                                'verdict'   => 'cocok',
                                'lines'     => [
                                    ['uraian' => 'Kit Umrah Standar', 'fakturQty' => 50, 'fakturJumlah' => 7500000, 'poQty' => 50, 'hargaPo' => 7500000, 'diterima' => 50, 'status' => 'cocok', 'alasan' => 'Qty faktur ≤ qty PO, harga satuan ≤ PO, barang diterima lengkap.'],
                                    ['uraian' => 'Koper 32 inci', 'fakturQty' => 10, 'fakturJumlah' => 6500000, 'poQty' => 10, 'hargaPo' => 6500000, 'diterima' => 10, 'status' => 'cocok', 'alasan' => 'Qty faktur ≤ qty PO, harga satuan ≤ PO, barang diterima lengkap.'],
                                ],
                                'totals' => ['faktur' => 14000000, 'po' => 14000000, 'diterima' => 60],
                            ];
                            insert_ignore('supplier_invoices', [
                                'publicId' => 'sinv_seed_b5', 'tenantId' => 1, 'supplierId' => $sid, 'supplierOrderId' => $oid,
                                'number' => 'SINV-2026-0001', 'invoiceDate' => date('Y-m-d'), 'dueDate' => null,
                                'currency' => 'IDR', 'amount' => 14000000, 'paidAmount' => 0, 'status' => 'tercatat',
                                'matchStatus' => 'cocok',
                                'matchDetail' => json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                                'note' => 'Demo Batch 5 — faktur cocok tiga bukti; siap dibayar dari halaman PO',
                                'createdAt' => $now, 'updatedAt' => $now,
                            ]);
                            $iid2 = (int)($pdo->query("SELECT id FROM supplier_invoices WHERE tenantId=1 AND number='SINV-2026-0001'")->fetch()['id'] ?? 0);
                            if ($iid2 > 0) {
                                insert_ignore('supplier_invoice_lines', ['supplierInvoiceId' => $iid2, 'description' => 'Kit Umrah Standar', 'qty' => 50, 'amount' => 7500000]);
                                insert_ignore('supplier_invoice_lines', ['supplierInvoiceId' => $iid2, 'description' => 'Koper 32 inci', 'qty' => 10, 'amount' => 6500000]);
                            }
                            $n++;
                        }
                    }
                }
                return 'sinkron schema + Gudang Jeddah +' . ($n > 1 ? ' PO bergaris demo lengkap (PO-2026-0003 + GR + SINV cocok)' : 'tanpa PO baru (sudah ada)');
            },
        ],
        [
            'mid'  => '0007_batch6_portal_otp',
            'note' => 'Batch 6 portal jamaah OTP: kolom bookingCode/channel/requestIp di portal_otps + rooming/bus/bagasi demo booking pertama',
            'run'  => function (): string {
                $pdo = db();
                install_schema(); // instalasi baru langsung dapat kolom baru dari baseline
                $n = 0;
                $nAlter = 0;
                $now = date('Y-m-d H:i:s');
                // Instalasi lama: tabel portal_otps sudah ada tanpa kolom baru → ALTER terjaga
                $isMysql = (cfg()['db']['driver'] ?? 'mysql') === 'mysql';
                $cols = [];
                if ($isMysql) {
                    $cols = array_map(static fn($r) => $r['Field'], $pdo->query('SHOW COLUMNS FROM portal_otps')->fetchAll());
                } else {
                    $cols = array_map(static fn($c) => $c['name'], $pdo->query('PRAGMA table_info(portal_otps)')->fetchAll());
                }
                foreach (['bookingCode' => 'TEXT', 'channel' => "TEXT DEFAULT 'demo'", 'requestIp' => 'TEXT'] as $col => $ddl) {
                    if (!in_array($col, $cols, true)) {
                        $pdo->exec('ALTER TABLE portal_otps ADD COLUMN ' . $col . ' ' . $ddl);
                        $nAlter++;
                    }
                }
                // Data demo portal: rooming + bus + tag bagasi untuk booking pertama (MHU-{tahun}-0001)
                // hanya bila belum ada penugasan sama sekali agar instalasi berisi tidak disentuh.
                $b1 = $pdo->query("SELECT id, departureId FROM bookings WHERE code LIKE 'MHU-%-0001' LIMIT 1")->fetch();
                if ($b1) {
                    $bid = (int)$b1['id'];
                    $bpid = (int)($pdo->query('SELECT MIN(id) i FROM booking_pilgrims WHERE bookingId=' . $bid)->fetch()['i'] ?? 0);
                    $nroom = (int)$pdo->query('SELECT COUNT(*) c FROM room_assignments WHERE bookingPilgrimId=' . $bpid)->fetch()['c'];
                    $nbus  = (int)$pdo->query('SELECT COUNT(*) c FROM bus_assignments WHERE bookingPilgrimId=' . $bpid)->fetch()['c'];
                    $nbag  = (int)$pdo->query('SELECT COUNT(*) c FROM bag_tags WHERE departureId=' . (int)$b1['departureId'])->fetch()['c'];
                    if ($bpid > 0 && $nroom === 0) {
                        insert_ignore('room_assignments', [
                            'publicId' => 'room_seed_p1', 'tenantId' => 1, 'departureId' => (int)$b1['departureId'],
                            'bookingPilgrimId' => $bpid, 'roomNo' => '304', 'roomType' => 'QUAD',
                            'hotelName' => 'Swiss Al Maqam / setara', 'assignedByName' => 'migrasi 0007', 'assignedRole' => 'SYSTEM',
                            'createdAt' => $now, 'updatedAt' => $now,
                        ]);
                        $n++;
                    }
                    if ($bpid > 0 && $nbus === 0) {
                        insert_ignore('bus_assignments', [
                            'publicId' => 'bus_seed_p1', 'tenantId' => 1, 'departureId' => (int)$b1['departureId'],
                            'bookingPilgrimId' => $bpid, 'busNo' => 'Bus A', 'seatNo' => 12, 'plateNo' => 'B 1234 UMH',
                            'driverName' => 'Ust. Hasyim (demo)', 'capacity' => 28,
                            'assignedByName' => 'migrasi 0007', 'assignedRole' => 'SYSTEM',
                            'createdAt' => $now, 'updatedAt' => $now,
                        ]);
                        $n++;
                    }
                    if ($bpid > 0 && $nbag === 0) {
                        $pl1 = (int)($pdo->query('SELECT pilgrimId FROM booking_pilgrims WHERE id=' . $bpid)->fetch()['pilgrimId'] ?? 0);
                        if ($pl1 > 0) {
                            insert_ignore('bag_tags', [
                                'tenantId' => 1, 'departureId' => (int)$b1['departureId'], 'pilgrimId' => $pl1,
                                'code' => 'BT-' . date('Y') . '-0001',
                                'qrPayload' => 'mhutu-bag-v1|BT-' . date('Y') . '-0001|' . (int)$b1['departureId'] . '|' . $pl1,
                                'status' => 'dibuat', 'createdAt' => $now,
                            ]);
                            $n++;
                        }
                    }
                }
                return 'kolom portal_otps (' . $nAlter . ' ALTER) + ' . $n . ' data demo rooming/bus/bagasi booking pertama';
            },
        ],
        [
            'mid'  => '0008_mail_log',
            'note' => 'v3.5.0: tabel mail_log (catatan kirim email) + pengaturan mail_*/smtp_*',
            'run'  => function (): string {
                install_schema();
                // nilai bawaan mail_*/smtp_* tak perlu disemai: setting() sudah memakai default_settings()
                // untuk kunci yang belum ada di DB (seed_default_settings() menimpa SEMUA pengaturan — jangan dipanggil di sini).
                return 'tabel mail_log tersedia; pengaturan email memakai nilai bawaan';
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
