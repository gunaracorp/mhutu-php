<?php
/**
 * MHUTU — Model Layer
 * Fungsi-fungsi akses data: paket, keberangkatan, jamaah, booking,
 * invoice, pembayaran, jurnal double-entry, agen, komisi, dashboard.
 * Semua query berparameter (prepared statements) — anti SQL injection.
 */

declare(strict_types=1);

/* ================= PAKET (publik) ================= */

function packages_public(int $limit = 12): array
{
    try {
        $st = db()->prepare("SELECT * FROM packages WHERE status='published' ORDER BY id ASC LIMIT :lim");
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function package_by_slug(string $slug): ?array
{
    $st = db()->prepare("SELECT * FROM packages WHERE slug=? AND status='published' LIMIT 1");
    $st->execute([$slug]);
    $r = $st->fetch();
    return $r ?: null;
}

function departures_open(int $packageId): array
{
    $st = db()->prepare(
        "SELECT *, (capacity - reserved) AS sisa_kursi FROM departures
         WHERE packageId=? AND status='open' AND departureDate >= ?
         ORDER BY departureDate ASC"
    );
    $st->execute([$packageId, date('Y-m-d H:i:s')]);
    return $st->fetchAll();
}

function departures_for_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = [];
    $args = [];
    if (!empty($f['status'])) {
        $where[] = "d.status=?";
        $args[] = $f['status'];
    }
    $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT d.*, p.code AS pkgCode, p.name AS pkgName, p.publishedPriceAmount AS pkgPrice,
                (d.capacity - d.reserved) AS sisa_kursi
         FROM departures d LEFT JOIN packages p ON p.id=d.packageId $w
         ORDER BY d.departureDate DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    return $st->fetchAll();
}

/* ================= JAMAAH ================= */

function pilgrims_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["tenantId=1"];
    $args = [];
    if (!empty($f['q'])) {
        $where[] = "(fullName LIKE ? OR phone LIKE ? OR passportMasked LIKE ?)";
        $q = '%' . $f['q'] . '%';
        $args = [$q, $q, $q];
    }
    if (!empty($f['status'])) {
        $where[] = "recordStatus=?";
        $args[] = $f['status'];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare("SELECT * FROM pilgrims $w ORDER BY id DESC LIMIT $per OFFSET $off");
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM pilgrims $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function pilgrim_by_id(int $id): ?array
{
    $st = db()->prepare("SELECT * FROM pilgrims WHERE id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function pilgrim_documents(int $pilgrimId): array
{
    $st = db()->prepare("SELECT * FROM document_items WHERE pilgrimId=? ORDER BY id ASC");
    $st->execute([$pilgrimId]);
    return $st->fetchAll();
}

function pilgrim_bookings(int $pilgrimId): array
{
    $st = db()->prepare(
        "SELECT b.code, b.status, b.netAmount, d.code AS depCode, p.name AS pkgName
         FROM booking_pilgrims bp
         JOIN bookings b ON b.id=bp.bookingId
         JOIN departures d ON d.id=b.departureId
         JOIN packages p ON p.id=d.packageId
         WHERE bp.pilgrimId=? ORDER BY b.id DESC"
    );
    $st->execute([$pilgrimId]);
    return $st->fetchAll();
}

/* ================= BOOKING ================= */

function bookings_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["b.tenantId=1"];
    $args = [];
    if (!empty($f['q'])) {
        $where[] = "b.code LIKE ?";
        $args[] = '%' . $f['q'] . '%';
    }
    if (!empty($f['status'])) {
        $where[] = "b.status=?";
        $args[] = $f['status'];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT b.*, d.code AS depCode, p.name AS pkgName, a.displayName AS agentName
         FROM bookings b
         LEFT JOIN departures d ON d.id=b.departureId
         LEFT JOIN packages p ON p.id=d.packageId
         LEFT JOIN agents a ON a.id=b.agentId
         $w ORDER BY b.id DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM bookings b $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function booking_by_id(int $id): ?array
{
    $st = db()->prepare(
        "SELECT b.*, d.code AS depCode, d.departureDate, p.name AS pkgName, p.code AS pkgCode,
                a.displayName AS agentName
         FROM bookings b
         LEFT JOIN departures d ON d.id=b.departureId
         LEFT JOIN packages p ON p.id=d.packageId
         LEFT JOIN agents a ON a.id=b.agentId
         WHERE b.id=? LIMIT 1"
    );
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function booking_pilgrims(int $bookingId): array
{
    $st = db()->prepare(
        "SELECT bp.*, pl.fullName, pl.phone, pl.passportMasked
         FROM booking_pilgrims bp JOIN pilgrims pl ON pl.id=bp.pilgrimId
         WHERE bp.bookingId=?"
    );
    $st->execute([$bookingId]);
    return $st->fetchAll();
}

function booking_next_code(): string
{
    try {
        $row = db()->query("SELECT code FROM bookings WHERE code LIKE 'MHU-%' ORDER BY id DESC LIMIT 1")->fetch();
        $last = (int)(explode('-', (string)($row['code'] ?? 'MHU-X-0000'))[2] ?? 0);
        return 'MHU-' . date('Y') . '-' . str_pad((string)($last + 1), 4, '0', STR_PAD_LEFT);
    } catch (Throwable) {
        return 'MHU-' . date('Y') . '-0001';
    }
}

/* ================= INVOICE & PEMBAYARAN ================= */

function invoices_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["i.tenantId=1"];
    $args = [];
    if (!empty($f['status'])) {
        $where[] = "i.status=?";
        $args[] = $f['status'];
    }
    if (!empty($f['q'])) {
        $where[] = "i.number LIKE ?";
        $args[] = '%' . $f['q'] . '%';
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT i.*, b.code AS bookingCode
         FROM invoices i LEFT JOIN bookings b ON b.id=i.bookingId
         $w ORDER BY i.id DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM invoices i $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function invoice_by_id(int $id): ?array
{
    $st = db()->prepare(
        "SELECT i.*, b.code AS bookingCode, d.code AS depCode, p.name AS pkgName
         FROM invoices i
         LEFT JOIN bookings b ON b.id=i.bookingId
         LEFT JOIN departures d ON d.id=b.departureId
         LEFT JOIN packages p ON p.id=d.packageId
         WHERE i.id=? LIMIT 1"
    );
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function invoice_lines(int $invoiceId): array
{
    $st = db()->prepare("SELECT * FROM invoice_lines WHERE invoiceId=? ORDER BY lineNo ASC");
    $st->execute([$invoiceId]);
    return $st->fetchAll();
}

function receipts_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["r.tenantId=1"];
    $args = [];
    if (!empty($f['status'])) {
        $where[] = "r.verificationStatus=?";
        $args[] = $f['status'];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT r.*, b.code AS bookingCode
         FROM receipts r LEFT JOIN bookings b ON b.id=r.bookingId
         $w ORDER BY r.id DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM receipts r $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

/** Rekonsiliasi pembayaran → alokasi ke invoice + update status invoice. */
function receipt_allocate(int $receiptId): void
{
    $st = db()->prepare("SELECT * FROM receipts WHERE id=? LIMIT 1");
    $st->execute([$receiptId]);
    $r = $st->fetch();
    if (!$r || $r['invoiceId'] === null) {
        return;
    }
    $invId = (int)$r['invoiceId'];
    $paid = (int)$r['amount'];
    insert_ignore('allocations', ['receiptId' => $receiptId, 'invoiceId' => $invId, 'amount' => $paid, 'allocatedAt' => date('Y-m-d H:i:s')]);
    $inv = invoice_by_id($invId);
    if (!$inv) {
        return;
    }
    $sum = (int)db()->query("SELECT COALESCE(SUM(amount),0) s FROM allocations WHERE invoiceId=" . $invId)->fetch()['s'];
    $total = (int)$inv['totalAmount'];
    $status = $sum >= $total ? 'paid' : ($sum > 0 ? 'partially_paid' : $inv['status']);
    db()->prepare("UPDATE invoices SET status=?, updatedAt=? WHERE id=?")->execute([$status, date('Y-m-d H:i:s'), $invId]);
    // Sinkron status booking: lunas → confirmed
    db()->prepare(
        "UPDATE bookings SET status='confirmed', confirmedAt=? WHERE id=? AND status IN ('draft','pending_payment')"
    )->execute([date('Y-m-d H:i:s'), (int)$inv['bookingId']]);
    audit('RECEIPT_ALLOCATE', 'Receipt', $receiptId, 'Alokasi ' . money($paid) . ' → invoice ' . $inv['number'] . ' (status: ' . $status . ')');
}

/* ================= KEUANGAN DOUBLE-ENTRY ================= */

function accounts_all(): array
{
    return db()->query("SELECT * FROM accounts WHERE active=1 ORDER BY code ASC")->fetchAll();
}

function journal_entries_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["j.tenantId=1"];
    $args = [];
    if (!empty($f['q'])) {
        $where[] = "(j.number LIKE ? OR j.memo LIKE ?)";
        $q = '%' . $f['q'] . '%';
        $args = [$q, $q];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare("SELECT * FROM journal_entries j $w ORDER BY j.id DESC LIMIT $per OFFSET $off");
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM journal_entries j $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function journal_lines_of(int $entryId): array
{
    $st = db()->prepare("SELECT * FROM journal_lines WHERE entryId=? ORDER BY id ASC");
    $st->execute([$entryId]);
    return $st->fetchAll();
}

/** Posting jurnal double-entry — menolak bila debit ≠ credit. */
function journal_post(string $memo, array $lines, string $source = 'MANUAL', ?string $refType = null, ?string $refId = null): array|string
{
    $debit = 0;
    $credit = 0;
    $clean = [];
    foreach ($lines as $l) {
        $d = (int)round((float)str_replace(['.', ','], '', (string)($l['debit'] ?? 0)));
        $c = (int)round((float)str_replace(['.', ','], '', (string)($l['credit'] ?? 0)));
        if ($d === 0 && $c === 0) {
            continue;
        }
        if ($d > 0 && $c > 0) {
            return 'Satu baris hanya boleh debit ATAU credit.';
        }
        $debit += $d;
        $credit += $c;
        $clean[] = ['accountCode' => trim((string)$l['accountCode']), 'debit' => $d, 'credit' => $c];
    }
    if ($clean === []) {
        return 'Minimal satu baris jurnal.';
    }
    if ($debit !== $credit) {
        return 'Jurnal TIDAK SEIMBANG: debit ' . money($debit) . ' ≠ credit ' . money($credit) . '.';
    }
    $accounts = [];
    foreach (accounts_all() as $a) {
        $accounts[$a['code']] = $a;
    }
    foreach ($clean as $l) {
        if (!isset($accounts[$l['accountCode']])) {
            return 'Kode akun tidak dikenal: ' . $l['accountCode'];
        }
    }
    $now = date('Y-m-d H:i:s');
    $number = next_number('JRN');
    db()->prepare(
        "INSERT INTO journal_entries (publicId, tenantId, number, entryDate, memo, source, refType, refId, status, createdAt)
         VALUES (?,?,?,?,?,?,?,?, 'posted', ?)"
    )->execute([public_id(), 1, $number, $now, $memo, $source, $refType, $refId, $now]);
    $eid = (int)db()->query("SELECT id FROM journal_entries WHERE number='" . $number . "'")->fetch()['id'];
    $st = db()->prepare("INSERT INTO journal_lines (entryId, accountCode, accountName, debit, credit) VALUES (?,?,?,?,?)");
    foreach ($clean as $l) {
        $st->execute([$eid, $l['accountCode'], $accounts[$l['accountCode']]['name'], $l['debit'], $l['credit']]);
    }
    audit('JOURNAL_POST', 'JournalEntry', $eid, $number . ' — ' . $memo . ' — ' . money($debit) . ' seimbang');
    return ['id' => $eid, 'number' => $number];
}

/** Neraca & laba rugi ringkas dari jurnal. */
function finance_summary(): array
{
    try {
        $rows = db()->query(
            "SELECT l.accountCode, l.accountName, a.category,
                    COALESCE(SUM(l.debit),0) AS debit, COALESCE(SUM(l.credit),0) AS credit
             FROM journal_lines l
             LEFT JOIN journal_entries j ON j.id=l.entryId AND j.status='posted'
             LEFT JOIN accounts a ON a.code=l.accountCode AND a.tenantId=1
             GROUP BY l.accountCode ORDER BY l.accountCode"
        )->fetchAll();
        $tot = ['aset' => 0, 'kewajiban' => 0, 'modal' => 0, 'pendapatan' => 0, 'hpp' => 0, 'beban' => 0];
        foreach ($rows as $r) {
            $cat = $r['category'] ?? '';
            if (!isset($tot[$cat])) {
                continue;
            }
            $nb = $cat === 'aset' || $cat === 'hpp' || $cat === 'beban' ? 'D' : 'K';
            $saldo = $nb === 'D' ? (int)$r['debit'] - (int)$r['credit'] : (int)$r['credit'] - (int)$r['debit'];
            $tot[$cat] += max(0, $saldo);
        }
        $laba = $tot['pendapatan'] - $tot['hpp'] - $tot['beban'];
        return ['accounts' => $rows, 'totals' => $tot, 'laba' => $laba];
    } catch (Throwable) {
        return ['accounts' => [], 'totals' => [], 'laba' => 0];
    }
}

/* ================= AGEN & KOMISI ================= */

function agents_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["tenantId=1"];
    $args = [];
    if (!empty($f['q'])) {
        $where[] = "(displayName LIKE ? OR code LIKE ?)";
        $q = '%' . $f['q'] . '%';
        $args = [$q, $q];
    }
    if (!empty($f['status'])) {
        $where[] = "status=?";
        $args[] = $f['status'];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare("SELECT * FROM agents $w ORDER BY id ASC LIMIT $per OFFSET $off");
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM agents $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function agent_by_id(int $id): ?array
{
    $st = db()->prepare("SELECT * FROM agents WHERE id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function commissions_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["c.tenantId=1"];
    $args = [];
    if (!empty($f['status'])) {
        $where[] = "c.status=?";
        $args[] = $f['status'];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT c.*, a.displayName AS agentName, b.code AS bookingCode
         FROM commissions c
         LEFT JOIN agents a ON a.id=c.agentId
         LEFT JOIN bookings b ON b.id=c.bookingId
         $w ORDER BY c.id DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM commissions c $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

/* ================= AUDIT & LOGS ================= */

function audit_events_admin(int $page = 1, int $per = 25): array
{
    $off = max(0, ($page - 1) * $per);
    $rows = db()->query("SELECT * FROM audit_events ORDER BY id DESC LIMIT $per OFFSET $off")->fetchAll();
    $total = (int)db()->query("SELECT COUNT(*) c FROM audit_events")->fetch()['c'];
    return ['rows' => $rows, 'total' => $total];
}

function app_logs_tail(int $lines = 200): array
{
    $f = MHUTU_ROOT . '/data/logs/app.log';
    if (!is_file($f)) {
        return [];
    }
    $out = [];
    $fp = fopen($f, 'r');
    if (!$fp) {
        return [];
    }
    $buf = [];
    while (!feof($fp)) {
        $buf[] = fgets($fp);
        if (count($buf) > $lines) {
            array_shift($buf);
        }
    }
    fclose($fp);
    foreach ($buf as $line) {
        $line = trim((string)$line);
        if ($line === '') {
            continue;
        }
        $j = json_decode($line, true);
        $out[] = is_array($j) ? $j : ['ts' => '', 'type' => 'raw', 'msg' => $line, 'file' => '', 'line' => 0, 'uri' => ''];
    }
    return array_reverse($out);
}

/* ================= DASHBOARD & STATISTIK ================= */

function admin_stats(): array
{
    try {
        $p = (int)db()->query("SELECT COUNT(*) c FROM pilgrims WHERE recordStatus='aktif'")->fetch()['c'];
        $b = (int)db()->query("SELECT COUNT(*) c FROM bookings WHERE status IN ('confirmed','completed')")->fetch()['c'];
        $penjualan = (int)db()->query("SELECT COALESCE(SUM(netAmount),0) s FROM bookings WHERE status IN ('confirmed','completed')")->fetch()['s'];
        $terkumpul = (int)db()->query("SELECT COALESCE(SUM(amount),0) s FROM receipts WHERE verificationStatus='reconciled'")->fetch()['s'];
        $invLunas = (int)db()->query("SELECT COUNT(*) c FROM invoices WHERE status='paid'")->fetch()['c'];
        $invTotal = (int)db()->query("SELECT COUNT(*) c FROM invoices WHERE status != 'void'")->fetch()['c'];
        $komisi = (int)db()->query("SELECT COALESCE(SUM(amount),0) s FROM commissions WHERE status='accrued'")->fetch()['s'];
        $agen = (int)db()->query("SELECT COUNT(*) c FROM agents WHERE status='aktif'")->fetch()['c'];
        $kloter = (int)db()->query("SELECT COUNT(*) c FROM departures WHERE status='open'")->fetch()['c'];
        $audit = (int)db()->query("SELECT COUNT(*) c FROM audit_events")->fetch()['c'];
        return [
            'pilgrims' => $p, 'bookings' => $b, 'penjualan' => $penjualan,
            'terkumpul' => $terkumpul, 'invoice_lunas' => $invLunas, 'invoice_total' => $invTotal,
            'komisi_accrued' => $komisi, 'agents' => $agen, 'kloter_open' => $kloter, 'audit_events' => $audit,
        ];
    } catch (Throwable) {
        return [];
    }
}

function admin_trend_14(): array
{
    // Tren nilai booking 14 hari terakhir (per hari) — untuk grafik SVG dashboard
    // (tanggal dihitung di PHP agar identik di MySQL & SQLite)
    try {
        $st = db()->prepare(
            "SELECT substr(createdAt,1,10) AS d, COALESCE(SUM(netAmount),0) AS total, COUNT(*) AS n
             FROM bookings WHERE createdAt >= ? GROUP BY d ORDER BY d"
        );
        $st->execute([date('Y-m-d H:i:s', strtotime('-14 days'))]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function recent_audit(int $limit = 8): array
{
    try {
        $st = db()->prepare("SELECT * FROM audit_events ORDER BY id DESC LIMIT :l");
        $st->bindValue(':l', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/* ================= OPERASIONAL HARIAN (Batch 1) ================= */

/** Jenis dokumen wajib yang dilacak sistem (urutan tampil di checklist). */
function doc_types_required(): array
{
    return ['paspor', 'visa', 'foto_4x6', 'ktp', 'kartu_vaksin', 'buku_manasik'];
}

/** Label cantik jenis dokumen. */
function doc_type_label(string $t): string
{
    return [
        'paspor'        => 'Paspor',
        'visa'          => 'Visa & Nusuk',
        'foto_4x6'      => 'Foto 4x6',
        'ktp'           => 'KTP',
        'kartu_vaksin'  => 'Kartu Vaksin',
        'buku_manasik'  => 'Buku Manasik',
    ][$t] ?? ucfirst($t);
}

/** Detail kloter + info paket untuk halaman operasional. */
function departure_by_id(int $id): ?array
{
    $st = db()->prepare(
        "SELECT d.*, p.code AS pkgCode, p.name AS pkgName, p.hotelMakkah, p.hotelMadinah, p.airline, p.durationDays
         FROM departures d LEFT JOIN packages p ON p.id=d.packageId
         WHERE d.id=? LIMIT 1"
    );
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/** Seluruh jamaah dalam satu kloter (via booking — semua status, diberi flag). */
function departure_pilgrims(int $depId): array
{
    $st = db()->prepare(
        "SELECT bp.id AS bpId, bp.passengerType, bp.priceAmount,
                b.id AS bookingId, b.code AS bookingCode, b.status AS bookingStatus, b.netAmount,
                a.displayName AS agentName, a.code AS agentCode,
                pl.id, pl.fullName, pl.gender, pl.birthDate, pl.phone, pl.email,
                pl.passportMasked, pl.passportExpiry, pl.recordStatus
         FROM bookings b
         JOIN booking_pilgrims bp ON bp.bookingId=b.id
         JOIN pilgrims pl ON pl.id=bp.pilgrimId
         LEFT JOIN agents a ON a.id=b.agentId
         WHERE b.departureId=?
         ORDER BY b.id ASC, pl.id ASC"
    );
    $st->execute([$depId]);
    return $st->fetchAll();
}

/** Baris dokumen milik seluruh jamaah kloter (keyed pilgrimId). */
function departure_docs(int $depId): array
{
    $st = db()->prepare(
        "SELECT di.* FROM document_items di
         JOIN booking_pilgrims bp ON bp.pilgrimId=di.pilgrimId
         JOIN bookings b ON b.id=bp.bookingId
         WHERE b.departureId=?"
    );
    $st->execute([$depId]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[(int)$r['pilgrimId']][] = $r;
    }
    return $out;
}

/** Ringkasan operasional satu kloter untuk halaman hub. */
function operasional_summary(int $depId): array
{
    $pl = departure_pilgrims($depId);
    $docs = departure_docs($depId);
    $req = doc_types_required();
    $need = max(1, count($pl) * count($req));
    $verified = 0;
    $have = 0;
    foreach ($pl as $p) {
        $rows = $docs[(int)$p['id']] ?? [];
        $byType = [];
        foreach ($rows as $r) {
            $byType[$r['docType']] = $r;
        }
        foreach ($req as $t) {
            if (isset($byType[$t])) {
                $have++;
                if ($byType[$t]['status'] === 'terverifikasi') {
                    $verified++;
                }
            }
        }
    }
    $checks = db()->prepare("SELECT * FROM readiness_checks WHERE departureId=? ORDER BY id ASC");
    $checks->execute([$depId]);
    $cl = $checks->fetchAll();
    $ready = 0;
    $hardFail = 0;
    foreach ($cl as $c) {
        if ($c['status'] === 'ready') {
            $ready++;
        } elseif ((int)$c['isHardBlocker'] === 1) {
            $hardFail++;
        }
    }
    $mf = db()->prepare("SELECT id, version, checksum, pilgrimCount, conflictsJson, generatedAt FROM manifest_versions WHERE departureId=? ORDER BY version DESC LIMIT 1");
    $mf->execute([$depId]);
    $latest = $mf->fetch() ?: null;
    return [
        'jamaah'        => count($pl),
        'jamaah_siap'   => count(array_filter($pl, static fn($x) => in_array($x['bookingStatus'], ['confirmed', 'completed'], true))),
        'doc_verified'  => $verified,
        'doc_have'      => $have,
        'doc_need'      => $need,
        'doc_pct'       => (int)round($verified / $need * 100),
        'checks'        => count($cl),
        'checks_ready'  => $ready,
        'ready_pct'     => $cl ? (int)round($ready / count($cl) * 100) : 0,
        'hard_fail'     => $hardFail,
        'manifest'      => $latest,
        'manifest_conflicts' => $latest ? substr_count((string)$latest['conflictsJson'], '"kind"') : 0,
    ];
}

/** Perbarui (atau buat) status dokumen jamaah untuk satu jenis + audit trail. */
function doc_status_set(int $pilgrimId, string $docType, string $status): bool|string
{
    if (!in_array($status, ['belum_ada', 'diajukan', 'terverifikasi'], true)) {
        return 'Status dokumen tidak dikenal.';
    }
    $st = db()->prepare("SELECT id, fullName FROM pilgrims WHERE id=? LIMIT 1");
    $st->execute([$pilgrimId]);
    $pl = $st->fetch();
    if (!$pl) {
        return 'Jamaah tidak ditemukan.';
    }
    $st2 = db()->prepare("SELECT id, status FROM document_items WHERE pilgrimId=? AND docType=? LIMIT 1");
    $st2->execute([$pilgrimId, $docType]);
    $doc = $st2->fetch();
    $now = date('Y-m-d H:i:s');
    if ($doc) {
        db()->prepare("UPDATE document_items SET status=?, verifiedAt=?, updatedAt=? WHERE id=?")
            ->execute([$status, $status === 'terverifikasi' ? $now : null, $now, (int)$doc['id']]);
        $docId = (int)$doc['id'];
    } else {
        db()->prepare("INSERT INTO document_items (pilgrimId, docType, status, verifiedAt, expiryDate, notes, updatedAt) VALUES (?,?,?,?,?,?,?)")
            ->execute([$pilgrimId, $docType, $status, $status === 'terverifikasi' ? $now : null, null, null, $now]);
        $docId = (int)db()->query('SELECT MAX(id) i FROM document_items')->fetch()['i'];
    }
    audit('DOC_STATUS_SET', 'DocumentItem', $docId, $pl['fullName'] . ' — ' . doc_type_label($docType) . ' → ' . $status);
    return true;
}

/** Pastikan kloter punya checklist kesiapan bawaan (idempoten). */
function readiness_ensure(int $depId): void
{
    $st = db()->prepare("SELECT COUNT(*) c FROM readiness_checks WHERE departureId=?");
    $st->execute([$depId]);
    if ((int)$st->fetch()['c'] > 0) {
        return;
    }
    $now = date('Y-m-d H:i:s');
    $defaults = [
        ['VISA', 'Visa & Nusuk terbit', 1],
        ['TICKET', 'Tiket pesawat diterbitkan', 1],
        ['HOTEL', 'Voucher hotel terkonfirmasi', 1],
        ['KIT', 'Kit perlengkapan lengkap', 0],
        ['MANASIK', 'Manasik bersama telah dilaksanakan', 1],
        ['BUS', 'Bus & koordinator lapangan', 0],
    ];
    foreach ($defaults as [$code, $label, $hard]) {
        insert_ignore('readiness_checks', [
            'departureId' => $depId, 'checkCode' => $code, 'label' => $label,
            'status' => 'blocked', 'isHardBlocker' => $hard, 'ownerRole' => 'OPERASIONAL',
            'notes' => null, 'updatedAt' => $now,
        ]);
    }
    audit('READINESS_INIT', 'Departure', $depId, 'Checklist kesiapan bawaan dibuat (6 item)');
}

/** Ubah status satu item kesiapan + audit. */
function readiness_update(int $checkId, string $status, ?string $notes = null): bool|string
{
    if (!in_array($status, ['ready', 'at_risk', 'blocked'], true)) {
        return 'Status kesiapan tidak dikenal.';
    }
    $st = db()->prepare("SELECT * FROM readiness_checks WHERE id=? LIMIT 1");
    $st->execute([$checkId]);
    $r = $st->fetch();
    if (!$r) {
        return 'Item kesiapan tidak ditemukan.';
    }
    db()->prepare("UPDATE readiness_checks SET status=?, notes=COALESCE(?, notes), updatedAt=? WHERE id=?")
        ->execute([$status, $notes, date('Y-m-d H:i:s'), $checkId]);
    audit('READINESS_UPDATE', 'ReadinessCheck', $checkId, '[' . $r['checkCode'] . '] ' . $r['label'] . ' → ' . $status);
    return true;
}

/** Tambah item kesiapan baru untuk kloter. */
function readiness_add(int $depId, string $checkCode, string $label, bool $hard, string $ownerRole): bool|string
{
    $checkCode = strtoupper(trim($checkCode));
    if ($checkCode === '' || $label === '') {
        return 'Kode dan label wajib diisi.';
    }
    $st = db()->prepare("SELECT COUNT(*) c FROM readiness_checks WHERE departureId=? AND checkCode=?");
    $st->execute([$depId, $checkCode]);
    if ((int)$st->fetch()['c'] > 0) {
        return 'Kode checklist sudah dipakai di kloter ini.';
    }
    insert_ignore('readiness_checks', [
        'departureId' => $depId, 'checkCode' => $checkCode, 'label' => $label,
        'status' => 'blocked', 'isHardBlocker' => $hard ? 1 : 0, 'ownerRole' => $ownerRole ?: 'OPERASIONAL',
        'notes' => null, 'updatedAt' => date('Y-m-d H:i:s'),
    ]);
    audit('READINESS_ADD', 'Departure', $depId, '[' . $checkCode . '] ' . $label . ($hard ? ' (hard blocker)' : ''));
    return true;
}

/** Hapus item kesiapan. */
function readiness_delete(int $checkId): void
{
    $st = db()->prepare("SELECT checkCode, label FROM readiness_checks WHERE id=? LIMIT 1");
    $st->execute([$checkId]);
    $r = $st->fetch();
    if (!$r) {
        return;
    }
    db()->prepare("DELETE FROM readiness_checks WHERE id=?")->execute([$checkId]);
    audit('READINESS_DELETE', 'ReadinessCheck', $checkId, '[' . $r['checkCode'] . '] ' . $r['label'] . ' dihapus');
}

/**
 * Generator manifest kloter v1 — snapshot json jamaah + deteksi konflik +
 * checksum SHA-256. Mengembalikan array ringkasan ATAU string pesan error.
 */
function manifest_generate(int $depId): array|string
{
    $dep = departure_by_id($depId);
    if (!$dep) {
        return 'Kloter tidak ditemukan.';
    }
    $pl = departure_pilgrims($depId);
    if ($pl === []) {
        return 'Belum ada jamaah terdaftar di kloter ini — manifest tidak dibuat.';
    }
    $docs = departure_docs($depId);
    $req = doc_types_required();
    $depTs = strtotime((string)$dep['departureDate']);

    $conflicts = [];
    $payloadPilgrims = [];
    foreach ($pl as $p) {
        $byType = [];
        foreach ($docs[(int)$p['id']] ?? [] as $r) {
            $byType[$r['docType']] = $r;
        }
        $docStatus = [];
        $missing = [];
        foreach ($req as $t) {
            $s = isset($byType[$t]) ? (string)$byType[$t]['status'] : 'belum_ada';
            $docStatus[$t] = $s;
            if ($s !== 'terverifikasi') {
                $missing[] = $t;
            }
        }
        $pid = (int)$p['id'];
        if ($missing !== []) {
            $conflicts[] = ['kind' => 'dokumen', 'ref' => 'pilgrim:' . $pid, 'detail' => $p['fullName'] . ' — belum terverifikasi: ' . implode(', ', array_map('doc_type_label', $missing))];
        }
        if (!in_array($p['bookingStatus'], ['confirmed', 'completed'], true)) {
            $conflicts[] = ['kind' => 'booking', 'ref' => 'booking:' . (int)$p['bookingId'], 'detail' => $p['fullName'] . ' — booking ' . $p['bookingCode'] . ' status ' . $p['bookingStatus'] . ' (belum confirmed)'];
        }
        if (!empty($p['passportExpiry']) && $depTs && strtotime((string)$p['passportExpiry']) < $depTs) {
            $conflicts[] = ['kind' => 'paspor', 'ref' => 'pilgrim:' . $pid, 'detail' => $p['fullName'] . ' — paspor kedaluwarsa sebelum tanggal keberangkatan'];
        }
        $payloadPilgrims[] = [
            'pilgrimId'     => $pid,
            'nama'          => $p['fullName'],
            'gender'        => $p['gender'],
            'telepon'       => $p['phone'],
            'paspor'        => $p['passportMasked'],
            'booking'       => $p['bookingCode'],
            'statusBooking' => $p['bookingStatus'],
            'agen'          => $p['agentName'],
            'dokumen'       => $docStatus,
        ];
    }
    $checks = db()->prepare("SELECT checkCode, label, status, isHardBlocker FROM readiness_checks WHERE departureId=? ORDER BY id ASC");
    $checks->execute([$depId]);
    $checksRows = $checks->fetchAll();
    foreach ($checksRows as $c) {
        if ((int)$c['isHardBlocker'] === 1 && $c['status'] !== 'ready') {
            $conflicts[] = ['kind' => 'hard_blocker', 'ref' => 'check:' . $c['checkCode'], 'detail' => 'Blokir kritis belum siap: ' . $c['label'] . ' (' . $c['status'] . ')'];
        }
    }
    $byKind = [];
    foreach ($conflicts as $c) {
        $byKind[$c['kind']] = ($byKind[$c['kind']] ?? 0) + 1;
    }

    $payload = [
        'manifestVersion' => 1,
        'generatedAt'     => date('c'),
        'kloter'          => [
            'code'          => $dep['code'],
            'departureDate' => $dep['departureDate'],
            'returnDate'    => $dep['returnDate'],
            'paket'         => $dep['pkgName'],
            'hotelMakkah'   => $dep['hotelMakkah'],
            'hotelMadinah'  => $dep['hotelMadinah'],
            'airline'       => $dep['airline'],
        ],
        'readiness' => $checksRows,
        'jamaah'    => $payloadPilgrims,
    ];
    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $conflictsJson = json_encode($conflicts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $checksum = hash('sha256', (string)$payloadJson);

    $st = db()->prepare("SELECT COALESCE(MAX(version),0) v FROM manifest_versions WHERE departureId=?");
    $st->execute([$depId]);
    $version = (int)$st->fetch()['v'] + 1;
    $now = date('Y-m-d H:i:s');
    db()->prepare(
        "INSERT INTO manifest_versions (departureId, version, status, pilgrimCount, payloadJson, conflictsJson, checksum, generatedBy, generatedRole, generatedAt)
         VALUES (?,?,?,?,?,?,?,?,?,?)"
    )->execute([
        $depId, $version, 'final', count($pl), $payloadJson, $conflictsJson, $checksum,
        (string)($_SESSION['admin_name'] ?? 'sistem'), (string)($_SESSION['admin_role'] ?? 'SYSTEM'), $now,
    ]);
    $mid = (int)db()->query('SELECT MAX(id) i FROM manifest_versions')->fetch()['i'];
    $ringkas = [];
    foreach ($byKind as $k => $n) {
        $ringkas[] = $k . ':' . $n;
    }
    audit('MANIFEST_GENERATE', 'ManifestVersion', $mid, 'Kloter ' . $dep['code'] . ' v' . $version . ' — ' . count($pl) . ' jamaah — ' . count($conflicts) . ' konflik (' . implode(', ', $ringkas ?: ['bersih']) . ') — checksum ' . substr($checksum, 0, 12));
    return ['id' => $mid, 'version' => $version, 'pilgrims' => count($pl), 'conflicts' => count($conflicts), 'checksum' => $checksum];
}

/** Daftar versi manifest satu kloter (terbaru dulu). */
function manifests_of(int $depId): array
{
    $st = db()->prepare("SELECT id, version, status, pilgrimCount, conflictsJson, checksum, generatedBy, generatedRole, generatedAt FROM manifest_versions WHERE departureId=? ORDER BY version DESC");
    $st->execute([$depId]);
    return $st->fetchAll();
}

/** Ambil satu manifest (dengan validasi milik kloter). */
function manifest_by_id(int $id, ?int $depId = null): ?array
{
    $st = db()->prepare("SELECT * FROM manifest_versions WHERE id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r || ($depId !== null && (int)$r['departureId'] !== $depId)) {
        return null;
    }
    return $r;
}

/** Escape satu sel CSV (RFC 4180). */
function csv_cell(string|int|null $v): string
{
    $v = (string)$v;
    if (strpbrk($v, "\";\r\n") !== false) {
        $v = '"' . str_replace('"', '""', $v) . '"';
    }
    return $v;
}

/** Baris CSV jamaah satu kloter (untuk bandara/hotel) + audit unduhan. */
function csv_jamaah(int $depId): ?string
{
    $dep = departure_by_id($depId);
    if (!$dep) {
        return null;
    }
    $pl = departure_pilgrims($depId);
    $docs = departure_docs($depId);
    $req = doc_types_required();
    $head = ['No', 'Kode Booking', 'Status Booking', 'Kode Kloter', 'Nama Lengkap', 'Gender', 'Tgl Lahir', 'Telepon', 'Email', 'Paspor (masked)', 'Paspor Berlaku s.d.', 'Dokumen Terverifikasi', 'Agen'];
    $rows = [implode(';', array_map('csv_cell', $head))];
    $i = 0;
    foreach ($pl as $p) {
        $i++;
        $n = 0;
        foreach ($req as $t) {
            foreach ($docs[(int)$p['id']] ?? [] as $r) {
                if ($r['docType'] === $t && $r['status'] === 'terverifikasi') {
                    $n++;
                    break;
                }
            }
        }
        $rows[] = implode(';', array_map('csv_cell', [
            $i, $p['bookingCode'], $p['bookingStatus'], $dep['code'], $p['fullName'],
            $p['gender'], $p['birthDate'], $p['phone'], $p['email'],
            $p['passportMasked'], $p['passportExpiry'], $n . '/' . count($req), $p['agentName'],
        ]));
    }
    audit('CSV_EXPORT', 'Departure', $depId, 'Ekspor CSV ' . $i . ' jamaah kloter ' . $dep['code']);
    return "\xEF\xBB\xBF" . implode("\r\n", $rows) . "\r\n";
}

/* ================= PORTAL JAMAAH (publik) ================= */

function portal_check(string $code, string $phone): ?array
{
    $st = db()->prepare(
        "SELECT b.id, b.code, b.status, b.netAmount, d.code AS depCode, d.departureDate,
                p.name AS pkgName, p.durationDays, p.hotelMakkah, p.hotelMadinah, p.airline
         FROM bookings b
         LEFT JOIN departures d ON d.id=b.departureId
         LEFT JOIN packages p ON p.id=d.packageId
         WHERE b.code=? LIMIT 1"
    );
    $st->execute([trim($code)]);
    $b = $st->fetch();
    if (!$b) {
        return null;
    }
    // Verifikasi nomor telepon salah satu jamaah dalam booking
    $st2 = db()->prepare(
        "SELECT pl.fullName, pl.phone, bp.passengerType
         FROM booking_pilgrims bp JOIN pilgrims pl ON pl.id=bp.pilgrimId
         WHERE bp.bookingId=?"
    );
    $st2->execute([(int)$b['id']]);
    $pilgrims = $st2->fetchAll();
    $digits = static fn(string $s) => preg_replace('/\D+/', '', $s) ?? '';
    $match = false;
    $names = [];
    foreach ($pilgrims as $pl) {
        $names[] = $pl['fullName'];
        if ($digits($pl['phone']) !== '' && str_ends_with($digits($pl['phone']), substr($digits($phone), -4)) && strlen($digits($phone)) >= 4) {
            $match = true;
        }
    }
    if (!$match) {
        return null;
    }
    $b['jamaah'] = $names;
    $paid = (int)db()->query("SELECT COALESCE(SUM(amount),0) s FROM receipts WHERE bookingId=" . (int)$b['id'] . " AND verificationStatus IN ('reconciled','pending_reconciliation')")->fetch()['s'];
    $b['paidAmount'] = $paid;
    $b['outstanding'] = max(0, (int)$b['netAmount'] - $paid);
    return $b;
}

/* ================= FAQ & TESTIMONI (seed JSON) ================= */

function all_faqs(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $file = MHUTU_ROOT . '/data/seed/faqs.json';
    $cache = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
    return $cache;
}

function all_testimonials(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $file = MHUTU_ROOT . '/data/seed/testimonials.json';
    $cache = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
    return $cache;
}

/* ================= API DTO ================= */

function api_package_dto(array $p): array
{
    return [
        'code' => $p['code'],
        'slug' => $p['slug'],
        'type' => $p['type'],
        'name' => tf($p, 'name'),
        'description' => excerpt_of(tf($p, 'description'), 220),
        'durationDays' => (int)$p['durationDays'],
        'price' => ['amount' => (int)$p['publishedPriceAmount'], 'currency' => $p['baseCurrency'], 'display' => money((int)$p['publishedPriceAmount'])],
        'hotelMakkah' => $p['hotelMakkah'] ?? null,
        'hotelMadinah' => $p['hotelMadinah'] ?? null,
        'airline' => $p['airline'] ?? null,
    ];
}

function api_departure_dto(array $d): array
{
    return [
        'code' => $d['code'],
        'departureDate' => $d['departureDate'],
        'returnDate' => $d['returnDate'],
        'capacity' => (int)$d['capacity'],
        'reserved' => (int)$d['reserved'],
        'seatsLeft' => max(0, (int)$d['capacity'] - (int)$d['reserved']),
        'status' => $d['status'],
    ];
}
