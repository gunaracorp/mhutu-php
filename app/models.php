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

function admin_trend_series(int $days = 14): array
{
    // Deret KONTINU $days hari terakhir (hari ini ikut, hari kosong = 0) — untuk grafik dashboard:
    // nilai booking (Rp) + jumlah booking + pembayaran ter-rekonsiliasi (Rp) per hari.
    // Tanggal dihitung di PHP agar identik di MySQL & SQLite. Grafik kosong ≠ error halaman.
    $days = max(1, min(90, $days));
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime('-' . $i . ' days'));
        $out[$d] = ['d' => $d, 'total' => 0, 'n' => 0, 'paid' => 0];
    }
    try {
        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $st = db()->prepare("SELECT substr(createdAt,1,10) AS d, COALESCE(SUM(netAmount),0) AS total, COUNT(*) AS n FROM bookings WHERE createdAt >= ? GROUP BY d");
        $st->execute([$since]);
        foreach ($st->fetchAll() as $r) {
            if (isset($out[$r['d']])) {
                $out[$r['d']]['total'] = (int)$r['total'];
                $out[$r['d']]['n'] = (int)$r['n'];
            }
        }
        $st2 = db()->prepare("SELECT substr(receivedAt,1,10) AS d, COALESCE(SUM(amount),0) AS paid FROM receipts WHERE verificationStatus = 'reconciled' AND receivedAt >= ? GROUP BY d");
        $st2->execute([$since]);
        foreach ($st2->fetchAll() as $r) {
            if (isset($out[$r['d']])) {
                $out[$r['d']]['paid'] = (int)$r['paid'];
            }
        }
    } catch (Throwable) {
    }
    return array_values($out);
}

/** Jumlah booking per status (utk grafik donat dashboard). */
function admin_booking_status_counts(): array
{
    $out = [];
    try {
        foreach (db()->query('SELECT status, COUNT(*) AS n FROM bookings GROUP BY status') as $r) {
            $out[(string)$r['status']] = (int)$r['n'];
        }
    } catch (Throwable) {
        return [];
    }
    return $out;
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

/* ================= PORTAL JAMAAH OTP (Batch 6 — v3.2.0 JAMAAH TERHUBUNG) =================
   Jamaah masuk dengan KODE BOOKING + OTP 6 digit (WhatsApp gateway atau mode demo).
   Prinsip keamanan: kode OTP disimpan sebagai hash SHA-256 + pepper (tidak pernah
   polos), sekali pakai, kedaluwarsa 10 menit, terkunci setelah 5 kali salah,
   maksimal 5 permintaan per nomor per jam, dan hanya jamaah dengan nomor telepon
   yang COCOK PENUH di dalam booking yang bisa meminta OTP. */

function portal_channel(): string
{
    return setting('portal_otp_channel', 'demo') === 'wa' ? 'wa' : 'demo';
}

function portal_otp_pepper(): string
{
    $p = (string)(cfg()['otp_pepper'] ?? '');
    return $p !== '' ? $p : 'mhutu-otp-pepper-v1';
}

/** Normalisasi nomor: hanya digit; awalan 62 → 0 (mis. +62 812… → 0812…). */
function portal_norm_phone(string $s): string
{
    $d = preg_replace('/\D+/', '', $s) ?? '';
    if (str_starts_with($d, '62') && strlen($d) > 10) {
        $d = '0' . substr($d, 2);
    }
    return $d;
}

/** Telepon tersamar untuk tampilan/audit: 0812•••••001. */
function portal_mask_phone(string $s): string
{
    $d = portal_norm_phone($s);
    if (strlen($d) < 8) {
        return '•••';
    }
    return substr($d, 0, 4) . '•••••' . substr($d, -3);
}

/** Kirim OTP via gateway WhatsApp (setting wa_gateway_url). false bila gagal/tak dikonfigurasi. */
function portal_otp_send(string $digits, string $otp): bool
{
    $url = setting('wa_gateway_url');
    if ($url === '') {
        return false;
    }
    $text = 'Kode masuk portal MHUTU Anda: ' . $otp . ' (berlaku 10 menit). Jangan bagikan kode ini kepada siapa pun.';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode(['phone' => $digits, 'message' => $text], JSON_UNESCAPED_UNICODE),
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return is_string($res) && $code >= 200 && $code < 400;
}

/** Langkah 1 — minta OTP untuk kombinasi kode booking + nomor telepon jamaah. */
function portal_otp_request(string $code, string $phone): array
{
    $code   = strtoupper(trim($code));
    $digits = portal_norm_phone($phone);
    if ($code === '' || strlen($digits) < 8) {
        return ['ok' => false, 'error' => 'input'];
    }
    $st = db()->prepare("SELECT id, status FROM bookings WHERE code=? LIMIT 1");
    $st->execute([$code]);
    $b = $st->fetch();
    if (!$b || $b['status'] === 'cancelled') {
        return ['ok' => false, 'error' => 'booking'];
    }
    // Telepon harus cocok PENUH dengan salah satu jamaah di booking (lebih kuat dari 4 digit lama)
    $st2 = db()->prepare(
        "SELECT pl.phone FROM booking_pilgrims bp JOIN pilgrims pl ON pl.id=bp.pilgrimId WHERE bp.bookingId=?"
    );
    $st2->execute([(int)$b['id']]);
    $match = false;
    foreach ($st2->fetchAll() as $pl) {
        if (portal_norm_phone((string)$pl['phone']) === $digits) {
            $match = true;
        }
    }
    if (!$match) {
        return ['ok' => false, 'error' => 'phone'];
    }
    // Batas laju: maksimal 5 permintaan OTP per nomor per jam
    $st3 = db()->prepare("SELECT COUNT(*) c FROM portal_otps WHERE phone=? AND createdAt > ?");
    $st3->execute([$digits, date('Y-m-d H:i:s', time() - 3600)]);
    if ((int)$st3->fetch()['c'] >= 5) {
        audit('PORTAL_OTP_LIMIT', 'PortalOtp', null, 'Batas 5 permintaan/jam terlewati untuk ' . portal_mask_phone($digits));
        return ['ok' => false, 'error' => 'limit'];
    }
    // OTP lama yang masih hidup untuk kombinasi sama → matikan (ganti kode baru)
    db()->prepare(
        "UPDATE portal_otps SET consumedAt=? WHERE phone=? AND bookingCode=? AND consumedAt IS NULL AND expiresAt > ?"
    )->execute([date('Y-m-d H:i:s'), $digits, $code, date('Y-m-d H:i:s')]);

    $otp     = (string)random_int(100000, 999999);
    $channel = portal_channel();
    if ($channel === 'wa' && !portal_otp_send($digits, $otp)) {
        return ['ok' => false, 'error' => 'wa_gagal'];
    }
    db()->prepare(
        "INSERT INTO portal_otps (tenantId, phone, bookingCode, codeHash, channel, expiresAt, attempts, consumedAt, requestIp, createdAt)
         VALUES (1,?,?,?,?,?,0,NULL,?,?)"
    )->execute([
        $digits, $code, hash('sha256', $otp . portal_otp_pepper()), $channel,
        date('Y-m-d H:i:s', time() + 600), (string)($_SERVER['REMOTE_ADDR'] ?? ''), date('Y-m-d H:i:s'),
    ]);
    if ($channel === 'demo') {
        // Mode demo (tanpa gateway WhatsApp): kode tampil SEKALI di halaman verifikasi
        $_SESSION['portal_demo_code'] = $otp;
        $_SESSION['portal_demo_exp']  = time() + 600;
    }
    // Konteks OTP di sesi — nomor telepon TIDAK PERNAH lewat URL/log akses
    $_SESSION['portal_otp_ctx'] = ['code' => $code, 'phone' => $digits, 'masked' => portal_mask_phone($digits), 'exp' => time() + 600];
    audit('PORTAL_OTP_REQUEST', 'PortalOtp', null, $code . ' → ' . portal_mask_phone($digits) . ' (' . $channel . ')');
    return ['ok' => true, 'masked' => portal_mask_phone($digits), 'bookingCode' => $code, 'channel' => $channel];
}

/** Langkah 2 — verifikasi OTP; sukses → sesi portal jamaah dibuat (terpisah dari sesi admin). */
function portal_otp_verify(string $code, string $phone, string $otp): array
{
    $code   = strtoupper(trim($code));
    $digits = portal_norm_phone($phone);
    $otp    = trim($otp);
    $st = db()->prepare(
        "SELECT * FROM portal_otps WHERE phone=? AND bookingCode=? AND consumedAt IS NULL AND expiresAt > ? ORDER BY id DESC LIMIT 1"
    );
    $st->execute([$digits, $code, date('Y-m-d H:i:s')]);
    $row = $st->fetch();
    if (!$row) {
        return ['ok' => false, 'error' => 'kedaluwarsa'];
    }
    if (!hash_equals((string)$row['codeHash'], hash('sha256', $otp . portal_otp_pepper()))) {
        $attempts = (int)$row['attempts'] + 1;
        if ($attempts >= 5) {
            db()->prepare("UPDATE portal_otps SET attempts=?, consumedAt=? WHERE id=?")
                ->execute([$attempts, date('Y-m-d H:i:s'), (int)$row['id']]);
            audit('PORTAL_OTP_LOCKED', 'PortalOtp', (int)$row['id'], $code . ' → ' . portal_mask_phone($digits) . ' — 5 kali salah, kode dikunci');
            return ['ok' => false, 'error' => 'terkunci'];
        }
        db()->prepare("UPDATE portal_otps SET attempts=? WHERE id=?")->execute([$attempts, (int)$row['id']]);
        audit('PORTAL_OTP_VERIFY_FAIL', 'PortalOtp', (int)$row['id'], $code . ' → ' . portal_mask_phone($digits) . ' — OTP salah (' . $attempts . '/5)');
        return ['ok' => false, 'error' => 'salah', 'sisa' => 5 - $attempts];
    }
    db()->prepare("UPDATE portal_otps SET consumedAt=? WHERE id=?")->execute([date('Y-m-d H:i:s'), (int)$row['id']]);
    $st2 = db()->prepare("SELECT id, code, tenantId FROM bookings WHERE code=? LIMIT 1");
    $st2->execute([$code]);
    $b = $st2->fetch();
    if (!$b) {
        return ['ok' => false, 'error' => 'booking'];
    }
    session_regenerate_id(true);
    unset($_SESSION['portal_demo_code'], $_SESSION['portal_demo_exp']);
    $_SESSION['portal'] = [
        'bookingId' => (int)$b['id'],
        'code'      => (string)$b['code'],
        'tenantId'  => (int)$b['tenantId'],
        'phoneMask' => portal_mask_phone($digits),
        'at'        => date('Y-m-d H:i:s'),
    ];
    audit('PORTAL_OTP_VERIFY_OK', 'PortalOtp', (int)$row['id'], $code . ' → ' . portal_mask_phone($digits) . ' — masuk portal');
    return ['ok' => true, 'bookingId' => (int)$b['id']];
}

function portal_logged_in(): bool
{
    if (empty($_SESSION['portal']['bookingId'])) {
        return false;
    }
    $st = db()->prepare("SELECT COUNT(*) c FROM bookings WHERE id=? AND status != 'cancelled'");
    $st->execute([(int)$_SESSION['portal']['bookingId']]);
    return (int)$st->fetch()['c'] === 1;
}

function portal_require(): void
{
    if (!portal_logged_in()) {
        header('Location: ' . u('/portal?err=sesi'));
        exit;
    }
}

function portal_logout(): void
{
    unset($_SESSION['portal'], $_SESSION['portal_demo_code'], $_SESSION['portal_demo_exp']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/** Payload QR boarding pass jamaah + checksum 8 hex agar tidak bisa dipalsukan seadanya. */
function portal_board_payload(string $bookingCode, string $depCode, int $bpId, string $name): string
{
    $core = 'mhutu-board-v1|' . $bookingCode . '|' . $depCode . '|' . $bpId . '|' . $name;
    return $core . '|' . substr(hash('sha256', $core . portal_otp_pepper()), 0, 8);
}

/** Data lengkap satu booking untuk halaman status portal (jamaah, dokumen, tagihan, rooming, bus, bagasi). */
function portal_pack(int $bookingId): array
{
    $st = db()->prepare(
        "SELECT b.*, d.code AS depCode, d.departureDate, d.returnDate, d.status AS depStatus,
                p.name AS pkgName, p.durationDays, p.hotelMakkah, p.hotelMadinah, p.airline, p.code AS pkgCode
         FROM bookings b
         LEFT JOIN departures d ON d.id=b.departureId
         LEFT JOIN packages p ON p.id=d.packageId
         WHERE b.id=? LIMIT 1"
    );
    $st->execute([$bookingId]);
    $b = $st->fetch();
    if (!$b) {
        return [];
    }
    $st2 = db()->prepare(
        "SELECT bp.id AS bpId, bp.passengerType, bp.priceAmount, bp.status AS bpStatus,
                pl.id AS pilgrimId, pl.fullName, pl.gender, pl.passportMasked, pl.passportExpiry, pl.phone
         FROM booking_pilgrims bp JOIN pilgrims pl ON pl.id=bp.pilgrimId
         WHERE bp.bookingId=? ORDER BY bp.id"
    );
    $st2->execute([$bookingId]);
    $pilgrims = [];
    foreach ($st2->fetchAll() as $pl) {
        $pid  = (int)$pl['pilgrimId'];
        $bpId = (int)$pl['bpId'];
        $sd = db()->prepare("SELECT docType, status, expiryDate FROM document_items WHERE pilgrimId=? ORDER BY docType");
        $sd->execute([$pid]);
        $sv = db()->prepare("SELECT COUNT(*) c FROM vault_files WHERE pilgrimId=?");
        $sv->execute([$pid]);
        $sr = db()->prepare("SELECT roomNo, roomType, hotelName FROM room_assignments WHERE bookingPilgrimId=? LIMIT 1");
        $sr->execute([$bpId]);
        $sb = db()->prepare("SELECT busNo, seatNo, plateNo, driverName FROM bus_assignments WHERE bookingPilgrimId=? LIMIT 1");
        $sb->execute([$bpId]);
        $sg = db()->prepare("SELECT code, status FROM bag_tags WHERE pilgrimId=? ORDER BY id");
        $sg->execute([$pid]);
        $pilgrims[] = [
            'bpId'          => $bpId,
            'passengerType' => $pl['passengerType'],
            'priceAmount'   => (int)$pl['priceAmount'],
            'bpStatus'      => $pl['bpStatus'],
            'pilgrimId'     => $pid,
            'fullName'      => $pl['fullName'],
            'gender'        => $pl['gender'],
            'passportMasked' => $pl['passportMasked'],
            'passportExpiry' => $pl['passportExpiry'],
            'docs'          => $sd->fetchAll(),
            'vaultCount'    => (int)$sv->fetch()['c'],
            'room'          => $sr->fetch() ?: null,
            'bus'           => $sb->fetch() ?: null,
            'bags'          => $sg->fetchAll(),
            'boardPayload'  => portal_board_payload((string)$b['code'], (string)($b['depCode'] ?? ''), $bpId, (string)$pl['fullName']),
        ];
    }
    $si = db()->prepare("SELECT * FROM invoices WHERE bookingId=? ORDER BY id");
    $si->execute([$bookingId]);
    $invoices = [];
    foreach ($si->fetchAll() as $inv) {
        $sl = db()->prepare("SELECT lineNo, description, quantity, unitPriceAmount, lineTotalAmount FROM invoice_lines WHERE invoiceId=? ORDER BY lineNo");
        $sl->execute([(int)$inv['id']]);
        $inv['lines'] = $sl->fetchAll();
        $invoices[] = $inv;
    }
    $sr2 = db()->prepare("SELECT number, channel, amount, currency, receivedAt, verificationStatus FROM receipts WHERE bookingId=? ORDER BY receivedAt");
    $sr2->execute([$bookingId]);
    $receipts = $sr2->fetchAll();
    $paid = 0;
    foreach ($receipts as $r) {
        if (in_array($r['verificationStatus'], ['reconciled', 'pending_reconciliation'], true)) {
            $paid += (int)$r['amount'];
        }
    }
    return [
        'booking'     => $b,
        'pilgrims'    => $pilgrims,
        'invoices'    => $invoices,
        'receipts'    => $receipts,
        'paid'        => $paid,
        'outstanding' => max(0, (int)$b['netAmount'] - $paid),
    ];
}

/** Statistik portal untuk dashboard admin & halaman monitor. */
function portal_dashboard_stats(): array
{
    try {
        $since = date('Y-m-d H:i:s', time() - 86400);
        $g = static function (string $sql, array $args = []): int {
            $st = db()->prepare($sql);
            $st->execute($args);
            return (int)$st->fetch()['c'];
        };
        return [
            'req24'  => $g("SELECT COUNT(*) c FROM portal_otps WHERE createdAt > ?", [$since]),
            'aktif'  => $g("SELECT COUNT(*) c FROM portal_otps WHERE consumedAt IS NULL AND expiresAt > ?", [date('Y-m-d H:i:s')]),
            'ok24'   => $g("SELECT COUNT(*) c FROM audit_events WHERE actionCode='PORTAL_OTP_VERIFY_OK' AND occurredAt > ?", [$since]),
            'fail24' => $g("SELECT COUNT(*) c FROM audit_events WHERE actionCode IN ('PORTAL_OTP_VERIFY_FAIL','PORTAL_OTP_LOCKED') AND occurredAt > ?", [$since]),
            'total'  => $g("SELECT COUNT(*) c FROM portal_otps"),
        ];
    } catch (Throwable) {
        return ['req24' => 0, 'aktif' => 0, 'ok24' => 0, 'fail24' => 0, 'total' => 0];
    }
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

/* ═══════════════════════════════════════════════════════════════
   KEUANGAN MENYELURUH (Batch 2) — buku besar, invoice multi-baris,
   fee channel pembayaran, kurs & revaluasi valas, deteksi anomali.
   ═══════════════════════════════════════════════════════════════ */

/* ================= BUKU BESAR ================= */

/** Filter GET buku besar → [akun, from, to, q] yang sudah bersih. */
function ledger_filters(): array
{
    return [
        'akun' => trim((string)($_GET['akun'] ?? '')),
        'from' => trim((string)($_GET['from'] ?? '')),
        'to'   => trim((string)($_GET['to'] ?? '')),
        'q'    => trim((string)($_GET['q'] ?? '')),
    ];
}

/** Baris buku besar (gabungan jurnal + garis) sesuai filter, kronologis. */
function ledger_rows(array $f, int $limit = 500): array
{
    $w = ["j.status='posted'"];
    $args = [];
    if ($f['akun'] !== '') {
        $w[] = 'l.accountCode=?';
        $args[] = $f['akun'];
    }
    if ($f['from'] !== '') {
        $w[] = 'j.entryDate>=?';
        $args[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        $w[] = 'j.entryDate<=?';
        $args[] = $f['to'] . ' 23:59:59';
    }
    if ($f['q'] !== '') {
        $w[] = '(j.number LIKE ? OR j.memo LIKE ? OR l.accountName LIKE ?)';
        $q = '%' . $f['q'] . '%';
        $args[] = $q;
        $args[] = $q;
        $args[] = $q;
    }
    $st = db()->prepare(
        'SELECT l.*, j.number AS entryNo, j.entryDate, j.memo, j.source
         FROM journal_lines l JOIN journal_entries j ON j.id=l.entryId
         WHERE ' . implode(' AND ', $w) . '
         ORDER BY j.entryDate ASC, j.id ASC, l.id ASC LIMIT ' . $limit
    );
    $st->execute($args);
    return $st->fetchAll();
}

/** Saldo kumulatif akun SEBELUM tanggal `from` (untuk saldo awal buku per akun). */
function ledger_opening(string $accountCode, string $from): int
{
    if ($from === '') {
        return 0;
    }
    $st = db()->prepare(
        "SELECT COALESCE(SUM(l.debit),0) d, COALESCE(SUM(l.credit),0) c
         FROM journal_lines l JOIN journal_entries j ON j.id=l.entryId
         WHERE l.accountCode=? AND j.status='posted' AND j.entryDate < ?"
    );
    $st->execute([$accountCode, $from . ' 00:00:00']);
    $r = $st->fetch();
    return (int)$r['d'] - (int)$r['c'];
}

/** Peta kode akun → baris accounts (kategori + saldo normal). */
function accounts_map(): array
{
    $m = [];
    foreach (db()->query('SELECT * FROM accounts ORDER BY code ASC')->fetchAll() as $a) {
        $m[$a['code']] = $a;
    }
    return $m;
}

/* ================= INVOICE MULTI-BARIS ================= */

/** Bolehkah invoice diedit? Hanya issued & belum ada alokasi pembayaran. */
function invoice_editable(int $id): array
{
    $inv = invoice_by_id($id);
    if (!$inv) {
        return ['ok' => false, 'reason' => 'Invoice tidak ditemukan.'];
    }
    $paid = (int)db()->query('SELECT COALESCE(SUM(amount),0) s FROM allocations WHERE invoiceId=' . $id)->fetch()['s'];
    if ((int)$paid > 0) {
        return ['ok' => false, 'reason' => 'Invoice sudah menerima pembayaran ' . money($paid) . ' — tidak dapat diubah. Buat invoice koreksi baru.'];
    }
    if ($inv['status'] !== 'issued') {
        return ['ok' => false, 'reason' => 'Invoice berstatus "' . $inv['status'] . '" — hanya invoice issued yang dapat diedit.'];
    }
    return ['ok' => true, 'reason' => '', 'inv' => $inv, 'paid' => $paid];
}

/** Ganti seluruh garis invoice + hitung ulang total. Return error string atau true. */
function invoice_lines_replace(int $invId, array $desc, array $qty, array $unit): string|bool
{
    $clean = [];
    $subtotal = 0;
    $n = max(count($desc), count($qty), count($unit));
    for ($i = 0; $i < $n; $i++) {
        $d = trim((string)($desc[$i] ?? ''));
        $q = max(0, (int)($qty[$i] ?? 0));
        $u = (int)round((float)str_replace(['.', ','], '', (string)($unit[$i] ?? '0')));
        if ($d === '' || $q === 0 || $u === 0) {
            continue;
        }
        $t = $q * $u;
        $subtotal += $t;
        $clean[] = ['lineNo' => count($clean) + 1, 'description' => mb_substr($d, 0, 190), 'quantity' => $q, 'unitPriceAmount' => $u, 'lineTotalAmount' => $t];
    }
    if ($clean === []) {
        return 'Minimal satu baris item valid (uraian, qty, harga terisi).';
    }
    $tax = (int)round((float)str_replace(['.', ','], '', (string)($_POST['taxAmount'] ?? '0')));
    $disc = (int)round((float)str_replace(['.', ','], '', (string)($_POST['discountAmount'] ?? '0')));
    $total = $subtotal + $tax - $disc;
    if ($total < 0) {
        return 'Total negatif — periksa kembali diskon/pajak.';
    }
    $now = date('Y-m-d H:i:s');
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM invoice_lines WHERE invoiceId=?')->execute([$invId]);
        $st = $pdo->prepare('INSERT INTO invoice_lines (invoiceId, lineNo, description, quantity, unitPriceAmount, lineTotalAmount) VALUES (?,?,?,?,?,?)');
        foreach ($clean as $l) {
            $st->execute([$invId, $l['lineNo'], $l['description'], $l['quantity'], $l['unitPriceAmount'], $l['lineTotalAmount']]);
        }
        $pdo->prepare('UPDATE invoices SET subtotalAmount=?, taxAmount=?, discountAmount=?, totalAmount=?, updatedAt=? WHERE id=?')
            ->execute([$subtotal, $tax, $disc, $total, $now, $invId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[MHUTU] invoice_lines_replace gagal: ' . $e->getMessage());
        return 'Gagal menyimpan garis invoice.';
    }
    audit('INVOICE_LINES_UPDATE', 'Invoice', $invId, count($clean) . ' garis — subtotal ' . money($subtotal) . ' — total ' . money($total));
    return true;
}

/* ================= FEE SCHEDULE (channel pembayaran) ================= */

function fee_schedules_all(): array
{
    return db()->query('SELECT * FROM fee_schedules ORDER BY channel ASC')->fetchAll();
}

function fee_schedule_by_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM fee_schedules WHERE id=? LIMIT 1');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/** Simpan (insert/update) fee schedule channel pembayaran. Return error string / true. */
function fee_schedule_save(int $id, string $channel, int $feeBps, int $fixedFeeAmount, int $settlementDays, bool $active): string|bool
{
    $channel = trim($channel);
    if ($channel === '') {
        return 'Channel wajib dipilih.';
    }
    if ($feeBps < 0 || $feeBps > 5000) {
        return 'Fee bps di luar rentang wajar (0–5000 bps = 0–50%).';
    }
    if ($fixedFeeAmount < 0 || $fixedFeeAmount > 10000000) {
        return 'Fee tetap di luar rentang wajar.';
    }
    if ($settlementDays < 0 || $settlementDays > 60) {
        return 'Hari settlement di luar rentang wajar (0–60).';
    }
    $dup = db()->prepare('SELECT id FROM fee_schedules WHERE channel=? AND id != ? LIMIT 1');
    $dup->execute([$channel, $id]);
    if ($dup->fetch()) {
        return 'Channel "' . $channel . '" sudah punya aturan fee — ubah yang lama saja.';
    }
    if ($id) {
        db()->prepare('UPDATE fee_schedules SET channel=?, feeBps=?, fixedFeeAmount=?, settlementDays=?, active=? WHERE id=?')
            ->execute([$channel, $feeBps, $fixedFeeAmount, $settlementDays, $active ? 1 : 0, $id]);
        audit('FEE_UPDATE', 'FeeSchedule', $id, $channel . ' — ' . $feeBps . ' bps + ' . money($fixedFeeAmount));
    } else {
        db()->prepare('INSERT INTO fee_schedules (tenantId, channel, feeBps, fixedFeeAmount, settlementDays, active) VALUES (?,?,?,?,?,?)')
            ->execute([1, $channel, $feeBps, $fixedFeeAmount, $settlementDays, $active ? 1 : 0]);
        $id = (int)db()->query('SELECT MAX(id) i FROM fee_schedules')->fetch()['i'];
        audit('FEE_CREATE', 'FeeSchedule', $id, $channel . ' — ' . $feeBps . ' bps + ' . money($fixedFeeAmount));
    }
    return true;
}

/** Kalkulator fee: nominal kotor → [fee, net]. fee = amount×bps/10000 + fixed. */
function fee_calc(int $feeBps, int $fixedFeeAmount, int $amount): array
{
    $fee = (int)round($amount * $feeBps / 10000) + $fixedFeeAmount;
    return ['gross' => $amount, 'fee' => min($fee, $amount), 'net' => max(0, $amount - $fee)];
}

/* ================= KURS VALAS MANUAL ================= */

function fx_rates_all(int $limit = 100): array
{
    return db()->query('SELECT * FROM fx_rates ORDER BY asOf DESC, id DESC LIMIT ' . $limit)->fetchAll();
}

/** Kurs terakhir suatu mata uang per tanggal (asOf ≤ tanggal). Null bila belum ada. */
function fx_rate_latest(string $currency, ?string $asOf = null): ?array
{
    $sql = 'SELECT * FROM fx_rates WHERE currency=?';
    $args = [$currency];
    if ($asOf) {
        $sql .= ' AND asOf<=?';
        $args[] = $asOf;
    }
    $sql .= ' ORDER BY asOf DESC, id DESC LIMIT 1';
    $st = db()->prepare($sql);
    $st->execute($args);
    $r = $st->fetch();
    return $r ?: null;
}

/** Simpan kurs manual (manual_terdokumentasi). Return error string / true. */
function fx_rate_save(string $currency, int $rateToIdr, string $asOf, string $note = ''): string|bool
{
    $currency = strtoupper(trim($currency));
    if (!preg_match('/^[A-Z]{3}$/', $currency)) {
        return 'Kode mata uang 3 huruf (mis. SAR, USD, MYR).';
    }
    if ($currency === 'IDR') {
        return 'Rupiah tidak perlu kurs (dasar).';
    }
    if ($rateToIdr < 100 || $rateToIdr > 100000) {
        return 'Kurs di luar rentang wajar (Rp100–Rp100.000).';
    }
    if ($asOf === '' || strtotime($asOf) === false) {
        $asOf = date('Y-m-d');
    }
    db()->prepare('INSERT INTO fx_rates (tenantId, currency, rateToIdr, asOf, source, createdAt) VALUES (?,?,?,?,?,?)')
        ->execute([1, $currency, $rateToIdr, $asOf, $note !== '' ? 'manual: ' . mb_substr($note, 0, 150) : 'manual_terdokumentasi', date('Y-m-d H:i:s')]);
    audit('FX_RATE_SET', 'FxRate', null, $currency . ' Rp' . money_plain($rateToIdr) . ' per ' . $asOf);
    return true;
}

/* ================= REVALUASI VALAS ================= */

/**
 * Eksposur valas = PO supplier terbuka ber mata uang asing (belum fulfilled/cancelled).
 * Per mata uang: jumlah eksposur, kurs rata-rata tertimbang saat PO, kurs terbaru.
 */
function reval_exposure(): array
{
    $rows = db()->query(
        "SELECT currency, COALESCE(SUM(amount),0) fx,
                COALESCE(SUM(amount*rateToIdr),0) idr_booked
         FROM supplier_orders
         WHERE currency != 'IDR' AND status NOT IN ('fulfilled','cancelled','rejected')
         GROUP BY currency"
    )->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $cur = $r['currency'];
        $fx = (int)$r['fx'];
        $ratePrev = $fx > 0 ? (int)round(((int)$r['idr_booked']) / $fx) : 0;
        $latest = fx_rate_latest($cur);
        $out[] = [
            'currency' => $cur,
            'fx' => $fx,
            'ratePrev' => $ratePrev,
            'rateNew' => $latest ? (int)$latest['rateToIdr'] : 0,
            'asOfLatest' => $latest['asOf'] ?? null,
            'idrBooked' => (int)$r['idr_booked'],
        ];
    }
    return $out;
}

/**
 * Jalankan revaluasi satu mata uang per tanggal:
 * selisih = eksposur × (kursBaru − kursTertimbangPO). Positif = rugi kurs.
 * Posting jurnal seimbang + catat revaluation_runs. Return array / error string.
 */
function reval_run(string $currency, string $asOf, string $label = ''): array|string
{
    $currency = strtoupper(trim($currency));
    if (!preg_match('/^[A-Z]{3}$/', $currency) || $currency === 'IDR') {
        return 'Mata uang tidak valid.';
    }
    $latest = fx_rate_latest($currency, $asOf);
    if (!$latest) {
        return 'Belum ada kurs ' . $currency . ' per ' . $asOf . ' — catat kurs dulu di tabel atas.';
    }
    $exp = null;
    foreach (reval_exposure() as $e) {
        if ($e['currency'] === $currency) {
            $exp = $e;
            break;
        }
    }
    if (!$exp || $exp['fx'] <= 0) {
        return 'Tidak ada eksposur ' . $currency . ' yang terbuka (PO supplier valas) per ' . $asOf . '.';
    }
    if ((int)$latest['rateToIdr'] === $exp['ratePrev']) {
        return 'Kurs ' . $currency . ' terbaru (' . money_plain((int)$latest['rateToIdr']) . ') sama dengan kurs tertimbang PO — tidak ada selisih untuk direvaluasi.';
    }
    $gainLoss = (int)round($exp['fx'] * ((int)$latest['rateToIdr'] - $exp['ratePrev'])); // positif = rugi
    $memo = 'Revaluasi valas ' . $currency . ' per ' . $asOf . ' — eksposur ' . money_plain($exp['fx']) . ' ' . $currency
        . ', kurs PO ' . money_plain($exp['ratePrev']) . ' → kurs baru ' . money_plain((int)$latest['rateToIdr'])
        . ' — ' . ($gainLoss > 0 ? 'RUGI' : 'LABA') . ' kurs ' . money(abs($gainLoss));
    // Rugi: Dr Beban Lain-lain (6-6800) / Cr Utang Supplier Makkah (2-2100) — sebaliknya bila laba.
    $lines = $gainLoss > 0
        ? [['accountCode' => '6-6800', 'debit' => $gainLoss, 'credit' => 0], ['accountCode' => '2-2100', 'debit' => 0, 'credit' => $gainLoss]]
        : [['accountCode' => '2-2100', 'debit' => abs($gainLoss), 'credit' => 0], ['accountCode' => '4-4300', 'debit' => 0, 'credit' => abs($gainLoss)]];
    $res = journal_post($memo, $lines, 'FX_REVALUASI', 'RevaluationRun', null);
    if (is_string($res)) {
        return 'Jurnal revaluasi gagal: ' . $res;
    }
    $now = date('Y-m-d H:i:s');
    // Kunci kurs baru ke PO terbuka agar revaluasi berikutnya idempoten
    // (tidak menghitung selisih yang sama dua kali).
    db()->prepare(
        "UPDATE supplier_orders SET rateToIdr=?, updatedAt=? WHERE currency=? AND status NOT IN ('fulfilled','cancelled','rejected')"
    )->execute([(int)$latest['rateToIdr'], $now, $currency]);
    $lbl = ($label !== '' ? $label : 'Revaluasi ' . $currency . ' ' . $asOf);
    db()->prepare(
        'INSERT INTO revaluation_runs (publicId, tenantId, label, asOf, status, gainLossAmount, journalRef, createdByName, createdAt) VALUES (?,?,?,?,?,?,?,?,?)'
    )->execute([public_id(), 1, mb_substr($lbl . ' — ' . $memo, 0, 190), $asOf, 'completed', $gainLoss, $res['number'], $_SESSION['admin_name'] ?? 'sistem', $now]);
    audit('REVALUATION_RUN', 'RevaluationRun', null, $currency . ' — ' . ($gainLoss > 0 ? 'rugi ' : 'laba ') . money(abs($gainLoss)) . ' — jurnal ' . $res['number']);
    return ['gainLoss' => $gainLoss, 'journal' => $res['number'], 'fx' => $exp['fx'], 'ratePrev' => $exp['ratePrev'], 'rateNew' => (int)$latest['rateToIdr']];
}

function revaluation_runs_all(int $limit = 50): array
{
    return db()->query('SELECT * FROM revaluation_runs ORDER BY id DESC LIMIT ' . $limit)->fetchAll();
}

/* ================= DETEKSI ANOMALI (deterministik) ================= */

/** 1 bendera per (kind, refId) yang masih terbuka — tanpa duplikasi. */
function anomaly_flag_insert(string $kind, string $severity, string $refType, string $refId, string $detail): bool
{
    $st = db()->prepare("SELECT id FROM anomaly_flags WHERE kind=? AND refType=? AND refId=? AND status='terbuka' LIMIT 1");
    $st->execute([$kind, $refType, $refId]);
    if ($st->fetch()) {
        return false;
    }
    db()->prepare(
        "INSERT INTO anomaly_flags (tenantId, kind, severity, refType, refId, detail, status, createdAt) VALUES (?,?,?,?,?,?, 'terbuka', ?)"
    )->execute([1, $kind, $severity, $refType, mb_substr($refId, 0, 190), $detail, date('Y-m-d H:i:s')]);
    return true;
}

/**
 * Pemindaian anomali deterministik — keputusan akhir tetap manusia:
 * 1) DUP_PEMBAYARAN  : providerRef sama dipakai >1 receipt (tinggi)
 * 2) PEMBAYARAN_LEBIH: total diterima booking > nilai net booking (tinggi)
 * 3) KURS_LOMPAT     : kurs terbaru melompat >5% dari kurs sebelumnya (sedang)
 * 4) KURS_PO_MELESEN : kurs PO valas meleset >5% dari kurs terbaru (sedang)
 * 5) INVOICE_OVERDUE : invoice issued lewat jatuh tempo & belum lunas (sedang)
 * 6) JURNAL_TIDAK_SEIMBANG : pertahanan terakhir, seharusnya tak mungkin (tinggi)
 */
function anomaly_scan(): array
{
    $new = 0;
    // 1. Duplikat referensi pembayaran
    foreach (db()->query(
        "SELECT providerRef, COUNT(*) c, GROUP_CONCAT(number) nums, MIN(id) firstId
         FROM receipts WHERE providerRef IS NOT NULL AND providerRef != '' AND verificationStatus != 'reversed'
         GROUP BY providerRef HAVING c > 1"
    )->fetchAll() as $r) {
        $ins = anomaly_flag_insert('DUP_PEMBAYARAN', 'tinggi', 'Receipt', (string)$r['providerRef'],
            'Referensi "' . $r['providerRef'] . '" dipakai ' . $r['c'] . ' receipt: ' . $r['nums'] . '. Periksa kemungkinan input ganda.');
        $ins && $new++;
    }
    // 2. Pembayaran melebihi nilai booking
    foreach (db()->query(
        "SELECT b.id, b.code, b.netAmount, COALESCE(SUM(r.amount),0) paid
         FROM bookings b JOIN receipts r ON r.bookingId=b.id AND r.verificationStatus != 'reversed'
         GROUP BY b.id HAVING paid > b.netAmount"
    )->fetchAll() as $r) {
        $ins = anomaly_flag_insert('PEMBAYARAN_LEBIH', 'tinggi', 'Booking', (string)$r['id'],
            'Booking ' . $r['code'] . ': diterima ' . money((int)$r['paid']) . ' > net ' . money((int)$r['netAmount']) . ' (lebih ' . money((int)$r['paid'] - (int)$r['netAmount']) . ').');
        $ins && $new++;
    }
    // 3. Lompatan kurs > 5% antar dua kurs terakhir per mata uang
    foreach (db()->query('SELECT DISTINCT currency FROM fx_rates')->fetchAll() as $c) {
        $two = db()->prepare('SELECT rateToIdr, asOf FROM fx_rates WHERE currency=? ORDER BY asOf DESC, id DESC LIMIT 2');
        $two->execute([$c['currency']]);
        $pair = $two->fetchAll();
        if (count($pair) === 2 && (int)$pair[1]['rateToIdr'] > 0) {
            $pct = abs((int)$pair[0]['rateToIdr'] - (int)$pair[1]['rateToIdr']) / (int)$pair[1]['rateToIdr'];
            if ($pct > 0.05) {
                $ins = anomaly_flag_insert('KURS_LOMPAT', 'sedang', 'FxRate', $c['currency'],
                    'Kurs ' . $c['currency'] . ' bergerak ' . round($pct * 100, 1) . '%: ' . money_plain((int)$pair[1]['rateToIdr']) . ' (' . $pair[1]['asOf'] . ') → ' . money_plain((int)$pair[0]['rateToIdr']) . ' (' . $pair[0]['asOf'] . '). Pastikan sumber kurs terdokumentasi.');
                $ins && $new++;
            }
        }
    }
    // 4. Kurs PO meleset > 5% dari kurs terbaru (calon selisih kurs saat revaluasi)
    foreach (db()->query(
        "SELECT so.id, so.number, so.currency, so.rateToIdr, so.amount
         FROM supplier_orders so
         WHERE so.currency != 'IDR' AND so.status NOT IN ('fulfilled','cancelled','rejected')"
    )->fetchAll() as $o) {
        $latest = fx_rate_latest($o['currency']);
        if ($latest && (int)$o['rateToIdr'] > 0) {
            $pct = abs((int)$o['rateToIdr'] - (int)$latest['rateToIdr']) / (int)$o['rateToIdr'];
            if ($pct > 0.05) {
                $ins = anomaly_flag_insert('KURS_PO_MELESEN', 'sedang', 'SupplierOrder', (string)$o['id'],
                    'PO ' . $o['number'] . ' (' . money_plain((int)$o['amount']) . ' ' . $o['currency'] . ') memakai kurs ' . money_plain((int)$o['rateToIdr']) . ', kurs terbaru ' . money_plain((int)$latest['rateToIdr']) . ' (' . $latest['asOf'] . ') — beda ' . round($pct * 100, 1) . '%. Potensi selisih kurs saat revaluasi.');
                $ins && $new++;
            }
        }
    }
    // 5. Invoice jatuh tempo belum lunas
    $stOverdue = db()->prepare(
        "SELECT * FROM (
             SELECT i.id, i.number, i.totalAmount,
                    COALESCE((SELECT SUM(a.amount) FROM allocations a WHERE a.invoiceId=i.id),0) AS paid
             FROM invoices i
             WHERE i.status='issued' AND i.dueAt IS NOT NULL AND i.dueAt < ?
         ) t WHERE t.paid < t.totalAmount"
    );
    $stOverdue->execute([date('Y-m-d H:i:s')]);
    foreach ($stOverdue->fetchAll() as $r) {
        $ins = anomaly_flag_insert('INVOICE_OVERDUE', 'sedang', 'Invoice', (string)$r['id'],
            'Invoice ' . $r['number'] . ' lewat jatuh tempo — terbayar ' . money((int)$r['paid']) . ' dari ' . money((int)$r['totalAmount']) . '.');
        $ins && $new++;
    }
    // 6. Jurnal tidak seimbang (pertahanan terakhir)
    foreach (db()->query(
        'SELECT j.id, j.number, SUM(l.debit) d, SUM(l.credit) c FROM journal_entries j
         JOIN journal_lines l ON l.entryId=j.id WHERE j.status=\'posted\' GROUP BY j.id HAVING d != c'
    )->fetchAll() as $r) {
        $ins = anomaly_flag_insert('JURNAL_TIDAK_SEIMBANG', 'tinggi', 'JournalEntry', (string)$r['id'],
            'Jurnal ' . $r['number'] . ' debit ' . money((int)$r['d']) . ' ≠ credit ' . money((int)$r['c']) . ' — SENDERAH: hentikan posting & periksa database.');
        $ins && $new++;
    }
    audit('ANOMALY_SCAN', 'AnomalyFlag', null, $new . ' bendera baru ditemukan');
    return ['new' => $new];
}

function anomaly_flags_admin(array $f = [], int $page = 1, int $per = 25): array
{
    $where = ['tenantId=1'];
    $args = [];
    if (!empty($f['status'])) {
        $where[] = 'status=?';
        $args[] = $f['status'];
    }
    if (!empty($f['sev'])) {
        $where[] = 'severity=?';
        $args[] = $f['sev'];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare("SELECT * FROM anomaly_flags $w ORDER BY CASE severity WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END, id DESC LIMIT $per OFFSET $off");
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM anomaly_flags $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function anomaly_resolve(int $id, string $status): void
{
    if (!in_array($status, ['terbuka', 'ditinjau', 'diabaikan'], true)) {
        return;
    }
    db()->prepare('UPDATE anomaly_flags SET status=?, resolvedBy=?, resolvedAt=? WHERE id=?')
        ->execute([$status, $_SESSION['admin_name'] ?? 'sistem', date('Y-m-d H:i:s'), $id]);
    audit('ANOMALY_RESOLVE', 'AnomalyFlag', $id, 'Status → ' . $status);
}

/* ══════════════════════════════════════════════════════════════════
   BATCH 3 — ROOMING, BUS & BAGASI (v2.0.0)
   Kapasitas kamar per tipe; armada = baris bus_assignments dengan
   bookingPilgrimId=0 (denormalisasi sesuai blueprint); bag tag QR
   payload `mhutu-bag-v1|{code}|{departureId}|{pilgrimId}`.
   ══════════════════════════════════════════════════════════════════ */

const MHUTU_ROOM_CAP = ['SINGLE' => 1, 'DOUBLE' => 2, 'TRIPLE' => 3, 'QUAD' => 4];
const MHUTU_ROOM_LABEL = ['SINGLE' => 'Single (1)', 'DOUBLE' => 'Double (2)', 'TRIPLE' => 'Triple (3)', 'QUAD' => 'Quad (4)'];

/** Matriks jamaah kloter + penugasan kamar, bus, dan bag tag (satu query). */
function rooming_matrix(int $depId): array
{
    $st = db()->prepare(
        "SELECT bp.id AS bpId, bp.passengerType,
                pl.id AS pilgrimId, pl.fullName, pl.gender, pl.passportMasked, pl.passportExpiry,
                b.code AS bookingCode, b.status AS bookingStatus,
                ra.roomNo, ra.roomType, ra.hotelName,
                ba.busNo, ba.seatNo,
                bt.code AS bagCode, bt.status AS bagStatus
         FROM bookings b
         JOIN booking_pilgrims bp ON bp.bookingId=b.id
         JOIN pilgrims pl ON pl.id=bp.pilgrimId
         LEFT JOIN room_assignments ra ON ra.bookingPilgrimId=bp.id
         LEFT JOIN bus_assignments ba ON ba.bookingPilgrimId=bp.id
         LEFT JOIN bag_tags bt ON bt.pilgrimId=bp.pilgrimId AND bt.departureId=?
         WHERE b.departureId=?
         ORDER BY b.id ASC, pl.id ASC"
    );
    $st->execute([$depId, $depId]);
    return $st->fetchAll();
}

/** Konflik kamar: penghuni melebihi kapasitas tipe / tipe kamar campur. */
function room_conflicts(int $depId): array
{
    $st = db()->prepare(
        "SELECT ra.hotelName, ra.roomNo, COUNT(*) c,
                GROUP_CONCAT(DISTINCT ra.roomType) types
         FROM room_assignments ra
         WHERE ra.departureId=? AND ra.bookingPilgrimId>0 AND ra.roomNo<>''
         GROUP BY ra.hotelName, ra.roomNo"
    );
    $st->execute([$depId]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $types = array_filter(explode(',', (string)$r['types']));
        $cap = 0;
        foreach ($types as $t) {
            $cap = max($cap, MHUTU_ROOM_CAP[$t] ?? 0);
        }
        if ($cap === 0) {
            continue;
        }
        if ((int)$r['c'] > $cap) {
            $out[] = ['kind' => 'kapasitas', 'ref' => trim((string)$r['hotelName']) . ' · Kamar ' . $r['roomNo'],
                'detail' => (int)$r['c'] . ' penghuni melebihi kapasitas ' . $cap . ' (' . implode('/', $types) . ')'];
        } elseif (count($types) > 1) {
            $out[] = ['kind' => 'campur', 'ref' => trim((string)$r['hotelName']) . ' · Kamar ' . $r['roomNo'],
                'detail' => 'Tipe kamar bercampur: ' . implode('/', $types)];
        }
    }
    return $out;
}

/** Konflik bus: nomor kursi duplikat / di luar kapasitas armada. */
function bus_conflicts(int $depId): array
{
    $fleet = bus_fleet_of($depId);
    $out = [];
    $st = db()->prepare(
        "SELECT ba.busNo, ba.seatNo, COUNT(*) c FROM bus_assignments ba
         WHERE ba.departureId=? AND ba.bookingPilgrimId>0 AND ba.busNo<>''
         GROUP BY ba.busNo, ba.seatNo HAVING c>1"
    );
    $st->execute([$depId]);
    foreach ($st->fetchAll() as $r) {
        $out[] = ['kind' => 'duplikat', 'ref' => 'Bus ' . $r['busNo'],
            'detail' => 'Kursi ' . (int)$r['seatNo'] . ' dipakai ' . (int)$r['c'] . ' jamaah'];
    }
    $st2 = db()->prepare(
        "SELECT ba.busNo, ba.seatNo, pl.fullName FROM bus_assignments ba
         JOIN booking_pilgrims bp ON bp.id=ba.bookingPilgrimId
         JOIN pilgrims pl ON pl.id=bp.pilgrimId
         WHERE ba.departureId=? AND ba.bookingPilgrimId>0 AND ba.busNo<>''"
    );
    $st2->execute([$depId]);
    foreach ($st2->fetchAll() as $r) {
        $cap = (int)($fleet[$r['busNo']]['capacity'] ?? 0);
        if ($cap > 0 && ((int)$r['seatNo'] < 1 || (int)$r['seatNo'] > $cap)) {
            $out[] = ['kind' => 'kapasitas', 'ref' => 'Bus ' . $r['busNo'],
                'detail' => 'Kursi ' . (int)$r['seatNo'] . ' di luar kapasitas ' . $cap . ' — ' . $r['fullName']];
        }
    }
    return $out;
}

/** Armada per kloter: baris bus_assignments dengan bookingPilgrimId=0, keyed busNo. */
function bus_fleet_of(int $depId): array
{
    $st = db()->prepare(
        "SELECT id, busNo, plateNo, driverName, capacity FROM bus_assignments
         WHERE departureId=? AND bookingPilgrimId=0 ORDER BY busNo ASC, id ASC"
    );
    $st->execute([$depId]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[$r['busNo']] = $r;
    }
    return $out;
}

/** Simpan armada (busNo, plat, pengemudi, kapasitas) — upsert per busNo. */
function bus_fleet_save(int $depId, array $fleet): array
{
    $now = date('Y-m-d H:i:s');
    $who = (string)($_SESSION['admin_name'] ?? 'sistem');
    $role = (string)($_SESSION['admin_role'] ?? 'ADMIN');
    $ok = 0;
    foreach ($fleet as $busNo => $f) {
        $busNo = trim((string)$busNo);
        if ($busNo === '') {
            continue;
        }
        $cap = max(0, (int)($f['capacity'] ?? 0));
        $plate = trim((string)($f['plateNo'] ?? ''));
        $driver = trim((string)($f['driverName'] ?? ''));
        $ex = db()->prepare('SELECT id FROM bus_assignments WHERE departureId=? AND bookingPilgrimId=0 AND busNo=? LIMIT 1');
        $ex->execute([$depId, $busNo]);
        $row = $ex->fetch();
        if ($row) {
            db()->prepare('UPDATE bus_assignments SET plateNo=?, driverName=?, capacity=?, assignedByName=?, assignedRole=?, updatedAt=? WHERE id=?')
                ->execute([$plate, $driver, $cap, $who, $role, $now, (int)$row['id']]);
        } else {
            db()->prepare(
                'INSERT INTO bus_assignments (publicId, tenantId, departureId, bookingPilgrimId, busNo, seatNo, plateNo, driverName, capacity, assignedByName, assignedRole, createdAt, updatedAt)
                 VALUES (?,?,?,?,?,0,?,?,?,?,?,?,?)'
            )->execute([public_id(), 1, $depId, 0, $busNo, $plate, $driver, $cap, $who, $role, $now, $now]);
        }
        $ok++;
    }
    audit('BUS_FLEET_SAVE', 'Departure', $depId, $ok . ' armada bus disimpan');
    return ['ok' => $ok, 'fail' => 0];
}

/** Simpan penugasan kamar massal per baris jamaah (upsert per bookingPilgrimId). */
function rooming_save(int $depId, array $rooms): array
{
    $now = date('Y-m-d H:i:s');
    $who = (string)($_SESSION['admin_name'] ?? 'sistem');
    $role = (string)($_SESSION['admin_role'] ?? 'ADMIN');
    $ok = 0;
    $fail = 0;
    $st = db()->prepare('SELECT id FROM room_assignments WHERE bookingPilgrimId=? LIMIT 1');
    foreach ($rooms as $bpId => $r) {
        $bpId = (int)$bpId;
        $roomNo = trim((string)($r['roomNo'] ?? ''));
        $type = (string)($r['roomType'] ?? '');
        $hotel = trim((string)($r['hotelName'] ?? ''));
        if ($roomNo === '' && $hotel === '') {
            continue; // kosongkan = tanpa penugasan (dibiarkan)
        }
        if (!isset(MHUTU_ROOM_CAP[$type])) {
            $fail++;
            continue;
        }
        $st->execute([$bpId]);
        $ex = $st->fetch();
        if ($ex) {
            db()->prepare('UPDATE room_assignments SET roomNo=?, roomType=?, hotelName=?, assignedByName=?, assignedRole=?, updatedAt=? WHERE id=?')
                ->execute([$roomNo, $type, $hotel, $who, $role, $now, (int)$ex['id']]);
        } else {
            db()->prepare(
                'INSERT INTO room_assignments (publicId, tenantId, departureId, bookingPilgrimId, roomNo, roomType, hotelName, assignedByName, assignedRole, createdAt, updatedAt)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([public_id(), 1, $depId, $bpId, $roomNo, $type, $hotel, $who, $role, $now, $now]);
        }
        $ok++;
    }
    audit('ROOM_ASSIGN_SAVE', 'Departure', $depId, $ok . ' penugasan kamar disimpan' . ($fail ? ', ' . $fail . ' ditolak' : ''));
    return ['ok' => $ok, 'fail' => $fail];
}

/** Simpan penugasan kursi bus massal (upsert per bookingPilgrimId). */
function bus_seats_save(int $depId, array $seats): array
{
    $now = date('Y-m-d H:i:s');
    $who = (string)($_SESSION['admin_name'] ?? 'sistem');
    $role = (string)($_SESSION['admin_role'] ?? 'ADMIN');
    $fleet = bus_fleet_of($depId);
    $ok = 0;
    $fail = 0;
    $notes = [];
    $st = db()->prepare('SELECT id FROM bus_assignments WHERE bookingPilgrimId=? LIMIT 1');
    foreach ($seats as $bpId => $s) {
        $bpId = (int)$bpId;
        $busNo = trim((string)($s['busNo'] ?? ''));
        $seatNo = (int)($s['seatNo'] ?? 0);
        if ($busNo === '' && $seatNo === 0) {
            continue;
        }
        if ($busNo !== '' && !isset($fleet[$busNo])) {
            $fail++;
            $notes[] = 'Bus ' . $busNo . ' belum terdaftar di armada';
            continue;
        }
        $st->execute([$bpId]);
        $ex = $st->fetch();
        if ($ex) {
            db()->prepare('UPDATE bus_assignments SET busNo=?, seatNo=?, assignedByName=?, assignedRole=?, updatedAt=? WHERE id=?')
                ->execute([$busNo, $seatNo, $who, $role, $now, (int)$ex['id']]);
        } else {
            db()->prepare(
                'INSERT INTO bus_assignments (publicId, tenantId, departureId, bookingPilgrimId, busNo, seatNo, plateNo, driverName, capacity, assignedByName, assignedRole, createdAt, updatedAt)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([public_id(), 1, $depId, $bpId, $busNo, $seatNo, '', '', 0, $who, $role, $now, $now]);
        }
        $ok++;
    }
    audit('BUS_ASSIGN_SAVE', 'Departure', $depId, $ok . ' penugasan kursi disimpan' . ($fail ? ', ' . $fail . ' ditolak' : ''));
    return ['ok' => $ok, 'fail' => $fail, 'notes' => $notes];
}

/** Semua bag tag kloter + scan terakhir. */
function bag_tags_of(int $depId): array
{
    $st = db()->prepare(
        "SELECT bt.*, pl.fullName, pl.passportMasked,
                (SELECT kind FROM bag_scans bs WHERE bs.tagId=bt.id ORDER BY id DESC LIMIT 1) lastScan,
                (SELECT scannedAt FROM bag_scans bs WHERE bs.tagId=bt.id ORDER BY id DESC LIMIT 1) lastScanAt
         FROM bag_tags bt
         LEFT JOIN pilgrims pl ON pl.id=bt.pilgrimId
         WHERE bt.departureId=?
         ORDER BY bt.id ASC"
    );
    $st->execute([$depId]);
    return $st->fetchAll();
}

/** Statistik bagasi kloter. */
function bag_stats(int $depId): array
{
    $st = db()->prepare(
        "SELECT status, COUNT(*) c FROM bag_tags WHERE departureId=? GROUP BY status"
    );
    $st->execute([$depId]);
    $out = ['dibuat' => 0, 'dimuat' => 0, 'dikeluarkan' => 0];
    foreach ($st->fetchAll() as $r) {
        if (isset($out[$r['status']])) {
            $out[$r['status']] = (int)$r['c'];
        }
    }
    $st2 = db()->prepare(
        "SELECT kind, COUNT(*) c FROM bag_scans bs JOIN bag_tags bt ON bt.id=bs.tagId WHERE bt.departureId=? GROUP BY kind"
    );
    $st2->execute([$depId]);
    $out['scan_in'] = 0;
    $out['scan_out'] = 0;
    foreach ($st2->fetchAll() as $r) {
        if ($r['kind'] === 'in') {
            $out['scan_in'] = (int)$r['c'];
        } elseif ($r['kind'] === 'out') {
            $out['scan_out'] = (int)$r['c'];
        }
    }
    return $out;
}

/** Buat bag tag untuk jamaah kloter yang belum punya (idempoten). */
function bag_tags_generate(int $depId): array
{
    $now = date('Y-m-d H:i:s');
    $made = 0;
    $rows = departure_pilgrims($depId);
    foreach ($rows as $r) {
        $ex = db()->prepare('SELECT id FROM bag_tags WHERE departureId=? AND pilgrimId=? LIMIT 1');
        $ex->execute([$depId, (int)$r['id']]);
        if ($ex->fetch()) {
            continue;
        }
        $code = '';
        for ($i = 0; $i < 10; $i++) {
            $cand = 'BT-' . date('y') . '-' . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $q = db()->prepare('SELECT id FROM bag_tags WHERE code=? LIMIT 1');
            $q->execute([$cand]);
            if (!$q->fetch()) {
                $code = $cand;
                break;
            }
        }
        if ($code === '') {
            continue;
        }
        $payload = 'mhutu-bag-v1|' . $code . '|' . $depId . '|' . (int)$r['id'];
        db()->prepare('INSERT INTO bag_tags (tenantId, departureId, pilgrimId, code, qrPayload, status, createdAt) VALUES (?,?,?,?,?,?,?)')
            ->execute([1, $depId, (int)$r['id'], $code, $payload, 'dibuat', $now]);
        $made++;
    }
    audit('BAG_TAG_GENERATE', 'Departure', $depId, $made . ' bag tag baru dibuat');
    return ['made' => $made];
}

/** Pindai bagasi: muat (in) / keluar (out) — status dipatuhi, semua tercatat. */
function bag_scan_add(string $code, string $kind, string $note = ''): bool|string
{
    if (!in_array($kind, ['in', 'out'], true)) {
        return 'Jenis pemindaian tidak dikenal.';
    }
    $st = db()->prepare('SELECT * FROM bag_tags WHERE code=? LIMIT 1');
    $st->execute([trim($code)]);
    $tag = $st->fetch();
    if (!$tag) {
        return 'Tag tidak ditemukan: ' . $code;
    }
    $expect = $kind === 'in' ? 'dibuat' : 'dimuat';
    $alsoOk = $kind === 'in' ? 'dikeluarkan' : null;
    if ($tag['status'] !== $expect && ($alsoOk === null || $tag['status'] !== $alsoOk)) {
        return 'Tag ' . $code . ' berstatus "' . $tag['status'] . '" — pemindaian ' . ($kind === 'in' ? 'MUAT' : 'KELUAR') . ' ditolak (urutan tidak sah).';
    }
    $now = date('Y-m-d H:i:s');
    $newStatus = $kind === 'in' ? 'dimuat' : 'dikeluarkan';
    db()->prepare('INSERT INTO bag_scans (tagId, kind, actorName, note, scannedAt) VALUES (?,?,?,?,?)')
        ->execute([(int)$tag['id'], $kind, (string)($_SESSION['admin_name'] ?? 'sistem'), mb_substr(trim($note), 0, 190), $now]);
    db()->prepare('UPDATE bag_tags SET status=? WHERE id=?')->execute([$newStatus, (int)$tag['id']]);
    audit('BAG_SCAN', 'BagTag', (int)$tag['id'], strtoupper($kind) . ' — ' . $code . ' → ' . $newStatus);
    return true;
}

/** Bag tag + nama jamaah berdasarkan kode (untuk hasil scan). */
function bag_tag_by_code(string $code): ?array
{
    $st = db()->prepare(
        'SELECT bt.*, pl.fullName FROM bag_tags bt LEFT JOIN pilgrims pl ON pl.id=bt.pilgrimId WHERE bt.code=? LIMIT 1'
    );
    $st->execute([trim($code)]);
    $r = $st->fetch();
    return $r ?: null;
}

/** Hasil pemindaian terakhir (disimpan di sesi agar tidak bocor via URL). */
function bag_set_last_scan_result(string $code, string $kind, bool|string $res): void
{
    $tag = $res === true ? bag_tag_by_code($code) : null;
    $_SESSION['bag_last_scan'] = [
        'code' => $code, 'kind' => $kind, 'ok' => $res === true,
        'msg' => $res === true
            ? ('Tag ' . $code . ' — ' . ($kind === 'in' ? 'DIMUAT ke bus' : 'DIKELUARKAN dari bus') . (($tag['fullName'] ?? '') !== '' ? ' · ' . $tag['fullName'] : ''))
            : (string)$res,
    ];
}

function bag_last_scan_result(): ?array
{
    $r = $_SESSION['bag_last_scan'] ?? null;
    unset($_SESSION['bag_last_scan']);
    return $r;
}

/* ══════════════════════════════════════════════════════════════════
   BATCH 4 — AGEN POWER UP (v3.0.0) — Ekosistem MOU muhdin.id
   Komisi tiered kumulatif tahun berjalan, downline 3 level dengan
   approval 2 level, target vs realisasi, dan rekap SPT Masa PPh 23.
   ══════════════════════════════════════════════════════════════════ */

/** Semua tier komisi aktif (global + khusus agen) urut basis menurun. */
function commission_tiers_all(?int $agentId = null): array
{
    if ($agentId !== null) {
        $st = db()->prepare("SELECT * FROM commission_tiers WHERE active=1 AND (agentId IS NULL OR agentId=?) ORDER BY minBasisAmount DESC, id ASC");
        $st->execute([$agentId]);
        return $st->fetchAll();
    }
    return db()->query("SELECT * FROM commission_tiers WHERE active=1 ORDER BY minBasisAmount DESC, id ASC")->fetchAll();
}

/** Basis kumulatif tahun berjalan untuk tier: SUM basis komisi puncak (bukan bagian downline) tahun ini. */
function agent_basis_ytd(int $agentId, ?int $year = null): int
{
    $y = $year ?? (int)date('Y');
    $st = db()->prepare(
        "SELECT COALESCE(SUM(basisAmount),0) s FROM commissions
         WHERE agentId=? AND status IN ('accrued','paid')
           AND (tierName IS NULL OR tierName NOT LIKE 'Downline%')
           AND accrualAt LIKE ?"
    );
    $st->execute([$agentId, $y . '-%']);
    return (int)$st->fetch()['s'];
}

/** Realisasi penjualan tahun berjalan (netAmount booking berstatus sah). */
function agent_sales_ytd(int $agentId, ?int $year = null): int
{
    $y = $year ?? (int)date('Y');
    $st = db()->prepare(
        "SELECT COALESCE(SUM(netAmount),0) s FROM bookings
         WHERE agentId=? AND status IN ('confirmed','pending_payment','completed') AND createdAt LIKE ?"
    );
    $st->execute([$agentId, $y . '-%']);
    return (int)$st->fetch()['s'];
}

/** Pilih tier untuk agen berdasar basis kumulatif tahun berjalan (tier khusus agen menang atas global). */
function tier_pick(int $agentId): ?array
{
    $basis = agent_basis_ytd($agentId);
    $special = [];
    $global = [];
    foreach (commission_tiers_all($agentId) as $t) {
        if ($t['agentId'] !== null && (int)$t['agentId'] === $agentId) {
            $special[] = $t;
        } else {
            $global[] = $t;
        }
    }
    foreach (array_merge($special, $global) as $t) {
        if ($basis >= (int)$t['minBasisAmount']) {
            return $t;
        }
    }
    return null;
}

/** Akrue komisi untuk satu receipt (idempoten): mode tiered/rate_bps/fixed + distribusi downline 3 level. */
function commission_accrue_receipt(int $receiptId): array|bool
{
    $st = db()->prepare('SELECT * FROM receipts WHERE id=? LIMIT 1');
    $st->execute([$receiptId]);
    $rcp = $st->fetch();
    if (!$rcp || (int)$rcp['amount'] <= 0) {
        return false;
    }
    $ex = db()->prepare("SELECT COUNT(*) c FROM commissions WHERE receiptId=?");
    $ex->execute([$receiptId]);
    if ((int)$ex->fetch()['c'] > 0) {
        return true; // sudah diakrual — idempoten
    }
    $stb = db()->prepare('SELECT id, code, agentId, netAmount FROM bookings WHERE id=? LIMIT 1');
    $stb->execute([(int)$rcp['bookingId']]);
    $bk = $stb->fetch();
    if (!$bk || (int)($bk['agentId'] ?? 0) === 0) {
        return false; // pembayaran tanpa agen — bukan tugas komisi
    }
    $agentId = (int)$bk['agentId'];
    $sta = db()->prepare('SELECT * FROM agents WHERE id=? LIMIT 1');
    $sta->execute([$agentId]);
    $ag = $sta->fetch();
    if (!$ag || $ag['status'] !== 'aktif') {
        return false;
    }
    $now = date('Y-m-d H:i:s');
    $basis = (int)$rcp['amount'];
    $mode = (string)$ag['commissionMode'];
    $rate = 0;
    $amount = 0;
    $tierName = null;
    if ($mode === 'tiered') {
        $tier = tier_pick($agentId);
        $rate = (int)($tier['rateBps'] ?? 0);
        $tierName = $tier['name'] ?? null;
        $amount = (int)round($basis * $rate / 10000);
    } elseif ($mode === 'fixed') {
        // fixed diberikan sekali per booking (pada receipt pertama)
        $exb = db()->prepare("SELECT COUNT(*) c FROM commissions WHERE bookingId=? AND agentId=?");
        $exb->execute([(int)$bk['id'], $agentId]);
        if ((int)$exb->fetch()['c'] > 0) {
            return true;
        }
        $amount = (int)$ag['commissionFixedAmount'];
    } else {
        $rate = (int)$ag['commissionRateBps'];
        $amount = (int)round($basis * $rate / 10000);
    }
    if ($amount > 0) {
        $num = next_number('KMS');
        db()->prepare(
            "INSERT INTO commissions (publicId, tenantId, agentId, bookingId, receiptId, number, basisAmount, rateBps, amount, status, tierName, accrualAt, createdAt, updatedAt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([public_id(), 1, $agentId, (int)$bk['id'], $receiptId, $num, $basis, $rate, $amount, 'accrued', $tierName, $now, $now]);
        audit('COMMISSION_ACCRUE', 'Commission', null, $num . ' — agen #' . $agentId . ' (' . $ag['code'] . ') — ' . money($amount) . ' · basis ' . money($basis) . ($tierName ? ' · tier ' . $tierName : ''));
    }
    // Distribusi jaringan (downline 3 level): setiap baris struktur milik agen penjual
    // (agentId = downline, uplineAgentId = upline, level 1–3, bps) memberikan share
    // sebesar bps ke upline terkait dari setiap penjualan agen tersebut.
    $sts = db()->prepare('SELECT * FROM commission_structures WHERE agentId=? AND active=1 ORDER BY level ASC, id ASC');
    $sts->execute([$agentId]);
    foreach ($sts->fetchAll() as $sx) {
        $uplineId = (int)$sx['uplineAgentId'];
        if ($uplineId <= 0 || $uplineId === $agentId) {
            continue;
        }
        $dBps = (int)$sx['bps'];
        $dAmt = (int)round($basis * $dBps / 10000);
        if ($dAmt <= 0) {
            continue;
        }
        $dNum = next_number('KMS');
        db()->prepare(
            "INSERT INTO commissions (publicId, tenantId, agentId, bookingId, receiptId, number, basisAmount, rateBps, amount, status, tierName, accrualAt, createdAt, updatedAt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([public_id(), 1, $uplineId, (int)$bk['id'], $receiptId, $dNum, $basis, $dBps, $dAmt, 'accrued', 'Downline L' . (int)$sx['level'], $now, $now]);
        audit('COMMISSION_ACCRUE', 'Commission', null, $dNum . ' — share downline L' . (int)$sx['level'] . ' ke agen #' . $uplineId . ' — ' . money($dAmt) . ' (bps ' . $dBps . ')');
    }
    return ['ok' => true];
}

/** Struktur downline aktif milik satu agen (sebagai downline). */
function structures_of(int $agentId): array
{
    $st = db()->prepare(
        "SELECT cs.*, a.displayName AS uplineName, a.code AS uplineCode
         FROM commission_structures cs LEFT JOIN agents a ON a.id=cs.uplineAgentId
         WHERE cs.agentId=? ORDER BY cs.level ASC, cs.id ASC"
    );
    $st->execute([$agentId]);
    return $st->fetchAll();
}

/** Pohon downline sampai 3 level di bawah agen (agen = upline). */
function downline_tree(int $agentId): array
{
    $tree = [];
    $lvl1 = db()->prepare("SELECT cs.*, a.displayName, a.code, a.status FROM commission_structures cs JOIN agents a ON a.id=cs.agentId WHERE cs.uplineAgentId=? AND cs.level=1 AND cs.active=1 ORDER BY cs.id ASC");
    $lvl1->execute([$agentId]);
    foreach ($lvl1->fetchAll() as $r1) {
        $node1 = $r1;
        $node1['children'] = [];
        $lvl2 = db()->prepare("SELECT cs.*, a.displayName, a.code, a.status FROM commission_structures cs JOIN agents a ON a.id=cs.agentId WHERE cs.uplineAgentId=? AND cs.level=2 AND cs.active=1 ORDER BY cs.id ASC");
        $lvl2->execute([(int)$r1['agentId']]);
        foreach ($lvl2->fetchAll() as $r2) {
            $node2 = $r2;
            $node2['children'] = [];
            $lvl3 = db()->prepare("SELECT cs.*, a.displayName, a.code, a.status FROM commission_structures cs JOIN agents a ON a.id=cs.agentId WHERE cs.uplineAgentId=? AND cs.level=3 AND cs.active=1 ORDER BY cs.id ASC");
            $lvl3->execute([(int)$r2['agentId']]);
            $node2['children'] = $lvl3->fetchAll();
            $node1['children'][] = $node2;
        }
        $tree[] = $node1;
    }
    return $tree;
}

/** Daftar permintaan perubahan struktur (approval 2 level). */
function change_requests_admin(array $f = [], int $page = 1, int $per = 25): array
{
    $where = ['cr.tenantId=1'];
    $args = [];
    if (!empty($f['status'])) {
        $where[] = 'cr.status=?';
        $args[] = $f['status'];
    }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT cr.*, a.displayName AS downlineName, a.code AS downlineCode, u.displayName AS uplineName, u.code AS uplineCode
         FROM commission_change_requests cr
         LEFT JOIN agents a ON a.id=cr.downlineAgentId
         LEFT JOIN agents u ON u.id=cr.uplineAgentId
         $w ORDER BY CASE cr.status WHEN 'menunggu_l1' THEN 0 WHEN 'menunggu_l2' THEN 1 ELSE 2 END, cr.id DESC
         LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM commission_change_requests cr $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

/** Usulkan perubahan struktur komisi (menunggu approval L1 → L2). */
function cr_create(int $downlineAgentId, string $action, int $proposedBps, int $proposedLevel, string $reason): bool|string
{
    $action = strtolower($action);
    if (!in_array($action, ['change_bps', 'change_level'], true)) {
        return 'Aksi tidak dikenal (change_bps / change_level).';
    }
    if ($proposedBps < 0 || $proposedBps > 2000) {
        return 'bps di luar rentang wajar (0–2000 = 0–20%).';
    }
    if ($proposedLevel < 1 || $proposedLevel > 3) {
        return 'Level hanya 1–3 (downline maksimal 3 level).';
    }
    if (mb_strlen(trim($reason)) < 8) {
        return 'Alasan wajib diisi (min. 8 karakter) — jejak keputusan.';
    }
    $st = db()->prepare('SELECT * FROM commission_structures WHERE agentId=? AND active=1 ORDER BY level ASC LIMIT 1');
    $st->execute([$downlineAgentId]);
    $cur = $st->fetch();
    if (!$cur) {
        return 'Agen ini belum punya struktur downline aktif.';
    }
    $now = date('Y-m-d H:i:s');
    db()->prepare(
        "INSERT INTO commission_change_requests (publicId, tenantId, downlineAgentId, uplineAgentId, action, currentBps, proposedBps, currentLevel, proposedLevel, reason, status, requestedBy, createdAt, updatedAt)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    )->execute([
        public_id(), 1, $downlineAgentId, (int)$cur['uplineAgentId'], $action,
        (int)$cur['bps'], $proposedBps, (int)$cur['level'], $proposedLevel,
        mb_substr(trim($reason), 0, 500), 'menunggu_l1',
        (string)($_SESSION['admin_name'] ?? 'sistem'), $now, $now,
    ]);
    audit('STRUCTURE_PROPOSE', 'CommissionStructure', $downlineAgentId, 'Usulan ' . ($action === 'change_bps' ? 'bps ' . (int)$cur['bps'] . '→' . $proposedBps : 'level ' . (int)$cur['level'] . '→' . $proposedLevel) . ' — menunggu L1');
    return true;
}

/** Approval level 1: menunggu_l1 → menunggu_l2 (jejak nama & waktu L1 dicatat). */
function cr_approve_level1(int $id): bool|string
{
    $st = db()->prepare('SELECT * FROM commission_change_requests WHERE id=? LIMIT 1');
    $st->execute([$id]);
    $cr = $st->fetch();
    if (!$cr || $cr['status'] !== 'menunggu_l1') {
        return 'Permintaan tidak ditemukan atau bukan tahap approval level 1.';
    }
    $now = date('Y-m-d H:i:s');
    db()->prepare("UPDATE commission_change_requests SET status='menunggu_l2', approvedByL1=?, approvedAtL1=?, updatedAt=? WHERE id=?")
        ->execute([(string)($_SESSION['admin_name'] ?? 'sistem'), $now, $now, $id]);
    audit('STRUCTURE_APPROVE_1', 'CommissionChangeRequest', $id, 'Approval level 1 lulus → menunggu level 2');
    return true;
}

/** Approval level 2: menunggu_l2 → disetujui + APPLY perubahan ke struktur aktif. */
function cr_approve_level2(int $id): bool|string
{
    $st = db()->prepare('SELECT * FROM commission_change_requests WHERE id=? LIMIT 1');
    $st->execute([$id]);
    $cr = $st->fetch();
    if (!$cr || $cr['status'] !== 'menunggu_l2') {
        return 'Permintaan tidak ditemukan atau belum melewati approval level 1.';
    }
    $now = date('Y-m-d H:i:s');
    db()->beginTransaction();
    try {
        db()->prepare("UPDATE commission_change_requests SET status='disetujui', approvedBy=?, approvedAt=?, updatedAt=? WHERE id=?")
            ->execute([(string)($_SESSION['admin_name'] ?? 'sistem'), $now, $now, $id]);
        $applyDetail = '';
        if ($cr['action'] === 'change_bps') {
            db()->prepare('UPDATE commission_structures SET bps=? WHERE agentId=? AND active=1')
                ->execute([(int)$cr['proposedBps'], (int)$cr['downlineAgentId']]);
            $applyDetail = 'bps ' . (int)$cr['currentBps'] . '→' . (int)$cr['proposedBps'];
        } else {
            db()->prepare('UPDATE commission_structures SET level=? WHERE agentId=? AND active=1')
                ->execute([(int)$cr['proposedLevel'], (int)$cr['downlineAgentId']]);
            $applyDetail = 'level ' . (int)$cr['currentLevel'] . '→' . (int)$cr['proposedLevel'];
        }
        db()->commit();
        audit('STRUCTURE_APPROVE_2', 'CommissionChangeRequest', $id, 'Approval level 2 lulus — diterapkan: ' . $applyDetail);
        return true;
    } catch (Throwable $e) {
        db()->rollBack();
        return 'Gagal menerapkan perubahan: ' . $e->getMessage();
    }
}

/** Tolak permintaan perubahan (dari tahap mana pun). */
function cr_reject(int $id, string $reason = ''): bool|string
{
    $st = db()->prepare('SELECT status FROM commission_change_requests WHERE id=? LIMIT 1');
    $st->execute([$id]);
    $cr = $st->fetch();
    if (!$cr || in_array($cr['status'], ['disetujui', 'ditolak'], true)) {
        return 'Permintaan sudah selesai/ditolak.';
    }
    $now = date('Y-m-d H:i:s');
    db()->prepare("UPDATE commission_change_requests SET status='ditolak', reason=reason || ' — DITOLAK: ' || ?, approvedBy=?, approvedAt=?, updatedAt=? WHERE id=?")
        ->execute([mb_substr(trim($reason), 0, 190), (string)($_SESSION['admin_name'] ?? 'sistem'), $now, $now, $id]);
    audit('STRUCTURE_REJECT', 'CommissionChangeRequest', $id, 'Permintaan perubahan struktur ditolak');
    return true;
}

/** Ringkasan portal agen: target vs realisasi tahunan + komisi + downline. */
function agent_dashboard_data(int $agentId): array
{
    $ag = agent_by_id($agentId);
    if (!$ag) {
        return [];
    }
    $target = (int)$ag['annualTargetAmount'];
    $sales = agent_sales_ytd($agentId);
    $basis = agent_basis_ytd($agentId);
    $tier = tier_pick($agentId);
    $stc = db()->prepare("SELECT COALESCE(SUM(amount),0) s, COUNT(*) n FROM commissions WHERE agentId=? AND status IN ('accrued','paid') AND accrualAt LIKE ?");
    $stc->execute([$agentId, date('Y') . '-%']);
    $row = $stc->fetch();
    $down = db()->prepare("SELECT COUNT(*) c FROM commission_structures WHERE uplineAgentId=? AND active=1");
    $down->execute([$agentId]);
    return [
        'target' => $target,
        'sales' => $sales,
        'pct' => $target > 0 ? min(200, (int)round($sales / $target * 100)) : 0,
        'basis' => $basis,
        'tier' => $tier,
        'commissionTotal' => (int)$row['s'],
        'commissionCount' => (int)$row['n'],
        'downlineCount' => (int)$down->fetch()['c'],
    ];
}

/** Rekap SPT Masa PPh 23 per agen untuk satu tahun (baris siap CSV DJP). */
function spt_pph23_rows(?int $year = null): array
{
    $y = $year ?? (int)date('Y');
    $st = db()->prepare(
        "SELECT a.id, a.code, a.displayName, a.npwp, a.taxBps,
                COALESCE(SUM(c.amount),0) gross,
                COALESCE(SUM(c.basisAmount),0) basis,
                COUNT(c.id) n
         FROM agents a
         LEFT JOIN commissions c ON c.agentId=a.id AND c.status IN ('accrued','paid') AND c.accrualAt LIKE ?
         WHERE a.status='aktif'
         GROUP BY a.id
         ORDER BY a.code ASC"
    );
    $st->execute([$y . '-%']);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $gross = (int)$r['gross'];
        if ($gross === 0) {
            continue;
        }
        $tax = (int)round($gross * (int)$r['taxBps'] / 10000);
        $out[] = [
            'code' => $r['code'],
            'nama' => $r['displayName'],
            'npwp' => $r['npwp'] ?: '—',
            'jumlahTransaksi' => (int)$r['n'],
            'bruto' => $gross,
            'taxBps' => (int)$r['taxBps'],
            'potongan' => $tax,
            'netto' => $gross - $tax,
        ];
    }
    return $out;
}

/** CSV SPT Masa PPh 23 (UTF-8 BOM + separator titik-koma, siap olah ke DJP). */
function spt_pph23_csv(?int $year = null): string
{
    $y = $year ?? (int)date('Y');
    $out = "\xEF\xBB\xBF" . "SPT Masa PPh 23 — MHUTU (PT MHUTU GLOBAL SISTEM) — Tahun {$y}\n";
    $out .= "Kode Agen;Nama Mitra;NPWP;Jumlah Transaksi;Komisi Bruto (Rp);Tarif PPh 23 (bps);Potongan PPh 23 (Rp);Komisi Netto (Rp)\n";
    foreach (spt_pph23_rows($y) as $r) {
        $out .= implode(';', [
            csv_cell($r['code']), csv_cell($r['nama']), csv_cell($r['npwp']),
            csv_cell((string)$r['jumlahTransaksi']), csv_cell((string)$r['bruto']),
            csv_cell((string)$r['taxBps']), csv_cell((string)$r['potongan']), csv_cell((string)$r['netto']),
        ]) . "\n";
    }
    return $out;
}

/* ═══════════════════════════════════════════════════════════════
   BATCH 5 — VAULT DOKUMEN, PEMBELIAN 3-WAY MATCH & GUDANG
   Amanah berbukti: dokumen ber-hash SHA-256, pengadaan dengan tiga
   bukti yang harus cocok (PO → barang diterima → faktur), gudang
   dengan mutasi & opname yang selalu menyisakan jejak. ═══════════ */

/* ================= VAULT DOKUMEN JAMAAH ================= */

/** Jenis dokumen yang disimpan di vault. */
function vault_doc_types(): array
{
    return [
        'paspor'       => 'Paspor',
        'visa'         => 'Visa',
        'foto'         => 'Foto 4x6',
        'vaksin'       => 'Sertifikat Vaksin (Menorea)',
        'ktp'          => 'KTP',
        'kk'           => 'Kartu Keluarga',
        'buku_nikah'   => 'Buku Nikah',
        'surat_sehat'  => 'Surat Keterangan Sehat',
        'tiket'        => 'Tiket',
        'kontrak'      => 'Kontrak / Voucher',
        'lainnya'      => 'Lainnya',
    ];
}

/** Ekstensi dilarang keras — alasan keamanan, bukan selera. */
function vault_dangerous_extensions(): array
{
    return [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar', 'pht',
        'exe', 'com', 'scr', 'msi', 'bat', 'cmd', 'sh', 'bash', 'ps1',
        'js', 'mjs', 'vbs', 'hta', 'htaccess', 'ini', 'cgi', 'pl', 'py', 'rb',
        'asp', 'aspx', 'jsp', 'jar', 'dll', 'so', 'html', 'htm', 'svg', 'xml',
    ];
}

function vault_whitelist_extensions(): array
{
    return ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'bmp', 'tiff',
            'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'zip'];
}

/** Path absolut dari storageKey (key dibangun dari hex SHA-256 — anti path traversal). */
function vault_storage_path(string $storageKey): string
{
    $clean = preg_replace('~[^a-z0-9/_\-\.]~i', '', $storageKey) ?? '';
    $clean = str_replace('..', '', $clean);
    return MHUTU_ROOT . '/data/uploads/' . ltrim($clean, '/');
}

function vault_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["v.tenantId=1"];
    $args = [];
    if (!empty($f['docType'])) { $where[] = "v.docType=?"; $args[] = $f['docType']; }
    if (!empty($f['status']))  { $where[] = "v.status=?";  $args[] = $f['status']; }
    if (!empty($f['pilgrimId'])) { $where[] = "v.pilgrimId=?"; $args[] = (int)$f['pilgrimId']; }
    if (!empty($f['q'])) { $where[] = "(v.fileName LIKE ? OR v.title LIKE ?)"; $args[] = '%' . $f['q'] . '%'; $args[] = '%' . $f['q'] . '%'; }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT v.*, p.fullName AS pilgrimName, p.passportMasked AS pilgrimPassport
         FROM vault_files v LEFT JOIN pilgrims p ON p.id=v.pilgrimId
         $w ORDER BY v.id DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM vault_files v $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function vault_stats(): array
{
    $r = db()->query(
        "SELECT COUNT(*) total,
                COALESCE(SUM(sizeBytes),0) totalBytes,
                SUM(CASE WHEN status='terverifikasi' THEN 1 ELSE 0 END) terverifikasi,
                SUM(CASE WHEN status='menunggu_verifikasi' THEN 1 ELSE 0 END) menunggu,
                SUM(CASE WHEN status='ditolak' THEN 1 ELSE 0 END) ditolak,
                COUNT(DISTINCT sha256) hashUnik
         FROM vault_files WHERE tenantId=1"
    )->fetch();
    return array_map('intval', $r);
}

function vault_file_by_id(int $id): ?array
{
    $st = db()->prepare("SELECT * FROM vault_files WHERE id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/** Upload dokumen: validasi keras → hash SHA-256 → simpan → catat. */
function vault_upload(array $file, int $pilgrimId, string $docType, string $title, string $actor = ''): bool|string
{
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return 'Tidak ada file yang dipilih.';
    }
    if ($err !== UPLOAD_ERR_OK) {
        return 'Upload gagal (kode error PHP ' . $err . ').';
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 10 * 1024 * 1024) {
        return 'Ukuran file harus 1 byte – 10 MB.';
    }
    $origName = (string)($file['name'] ?? 'file');
    $ext = strtolower((string)pathinfo($origName, PATHINFO_EXTENSION));
    if (in_array($ext, vault_dangerous_extensions(), true)) {
        audit('VAULT_BLOCKED', 'VaultFile', null, 'DITOLAK: ekstensi berbahaya ".' . $ext . '" (' . mb_substr(basename($origName), 0, 80) . ') — permintaan tidak pernah disentuh disk.');
        return 'DITOLAK: file ".' . $ext . '" termasuk tipe berbahaya dan tidak boleh masuk vault.';
    }
    if (!in_array($ext, vault_whitelist_extensions(), true)) {
        audit('VAULT_BLOCKED', 'VaultFile', null, 'DITOLAK: ekstensi tidak ada di daftar putih ".' . $ext . '" (' . mb_substr(basename($origName), 0, 80) . ')');
        return 'DITOLAK: ekstensi ".' . $ext . '" tidak ada di daftar putih (pdf/jpg/png/doc/xls/...).';
    }
    $content = @file_get_contents((string)($file['tmp_name'] ?? ''));
    if ($content === false || $content === '') {
        return 'Isi file tidak terbaca.';
    }
    $finfo = @finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (finfo_file($finfo, (string)($file['tmp_name'] ?? '')) ?: 'application/octet-stream') : 'application/octet-stream';
    if ($finfo) { finfo_close($finfo); }
    $sha = hash('sha256', $content);
    $pilgrim = $pilgrimId > 0 ? pilgrim_by_id($pilgrimId) : null;
    if ($pilgrimId > 0 && !$pilgrim) {
        return 'Jamaah tidak ditemukan.';
    }
    $safeName = preg_replace('~[^A-Za-z0-9_\-. ]+~', '_', basename($origName)) ?? 'file';
    $safeName = mb_substr($safeName, -120);
    $storageKey = 't1/' . substr($sha, 0, 2) . '/' . $sha . '__' . $safeName;
    $fullPath = vault_storage_path($storageKey);
    if (!is_dir(dirname($fullPath))) {
        @mkdir(dirname($fullPath), 0775, true);
    }
    if (!is_file($fullPath) && !@move_uploaded_file((string)($file['tmp_name'] ?? ''), $fullPath) && !@rename((string)($file['tmp_name'] ?? ''), $fullPath)) {
        @file_put_contents($fullPath, $content, LOCK_EX);
    }
    if (!is_file($fullPath) || filesize($fullPath) !== $size) {
        return 'Gagal menyimpan file ke vault (izin folder data/uploads?).';
    }
    if (hash_file('sha256', $fullPath) !== $sha) {
        @unlink($fullPath);
        return 'Integritas file gagal diverifikasi setelah disimpan — upload dibatalkan.';
    }
    $title = trim($title) !== '' ? trim($title) : pathinfo($safeName, PATHINFO_FILENAME);
    $docType = isset(vault_doc_types()[$docType]) ? $docType : 'lainnya';
    $now = date('Y-m-d H:i:s');
    insert_ignore('vault_files', [
        'publicId' => public_id(), 'tenantId' => 1, 'pilgrimId' => $pilgrimId > 0 ? $pilgrimId : null,
        'docType' => $docType, 'title' => mb_substr($title, 0, 190), 'fileName' => mb_substr($safeName, 0, 190),
        'mimeType' => mb_substr((string)$mime, 0, 190), 'sizeBytes' => $size, 'sha256' => $sha,
        'storageKey' => $storageKey, 'status' => 'menunggu_verifikasi',
        'scanNote' => 'Ekstensi & MIME lolos daftar putih; hash SHA-256 dihitung saat upload.',
        'uploadedBy' => mb_substr($actor !== '' ? $actor : (string)($_SESSION['admin_name'] ?? 'sistem'), 0, 120),
        'uploadedById' => (int)($_SESSION['admin_id'] ?? 0) ?: null,
        'createdAt' => $now,
    ]);
    if (db_driver() === 'mysql') {
        $fid = (int)db()->query('SELECT LAST_INSERT_ID() i')->fetch()['i'];
    } else {
        $fid = (int)db()->query('SELECT last_insert_rowid() i')->fetch()['i'];
    }
    $pilot = $pilgrim ? ' — jamaah ' . $pilgrim['fullName'] : '';
    audit('VAULT_UPLOAD', 'VaultFile', $fid, mb_substr($safeName, 0, 80) . $pilot . ' — sha256 ' . substr($sha, 0, 16) . '… — ' . $size . ' B');
    return true;
}

/** Set status verifikasi (terverifikasi / ditolak) — selalu menambah jejak. */
function vault_verify(int $id, string $status, string $actor = ''): bool|string
{
    if (!in_array($status, ['terverifikasi', 'ditolak', 'menunggu_verifikasi'], true)) {
        return 'Status verifikasi tidak dikenal.';
    }
    $f = vault_file_by_id($id);
    if (!$f) {
        return 'Dokumen tidak ditemukan.';
    }
    db()->prepare("UPDATE vault_files SET status=?, scanNote=? WHERE id=?")->execute([
        $status,
        mb_substr('Status diganti ' . $status . ' oleh ' . ($actor !== '' ? $actor : (string)($_SESSION['admin_name'] ?? 'sistem')) . ' pada ' . date('Y-m-d H:i:s'), 0, 190),
        $id,
    ]);
    audit('VAULT_VERIFY', 'VaultFile', $id, $f['fileName'] . ' → ' . $status);
    return true;
}

function vault_file_delete(int $id): bool|string
{
    $f = vault_file_by_id($id);
    if (!$f) {
        return 'Dokumen tidak ditemukan.';
    }
    db()->prepare("DELETE FROM vault_files WHERE id=?")->execute([$id]);
    // Berkas fisik hanya dihapus bila tidak ada baris lain yang memakai hash yang sama
    $stc = db()->prepare('SELECT COUNT(*) c FROM vault_files WHERE storageKey=?');
    $stc->execute([(string)$f['storageKey']]);
    if ((int)$stc->fetch()['c'] === 0) {
        $p = vault_storage_path((string)$f['storageKey']);
        if (is_file($p)) {
            @unlink($p);
        }
    }
    audit('VAULT_DELETE', 'VaultFile', $id, mb_substr((string)$f['fileName'], 0, 80) . ' — sha256 ' . substr((string)$f['sha256'], 0, 16) . '… (jejak audit tetap ada)');
    return true;
}

/** Kirim file ke browser sebagai unduhan (dipakai route /vault/download/{id}). */
function vault_download(int $id): bool|string
{
    $f = vault_file_by_id($id);
    if (!$f) {
        return 'Dokumen tidak ditemukan.';
    }
    $path = vault_storage_path((string)$f['storageKey']);
    if (!is_file($path)) {
        return 'Berkas fisik tidak ada di penyimpanan.';
    }
    // Verifikasi hash saat diunduh — bukti tidak boleh berubah diam-diam.
    $ok = hash_file('sha256', $path) === (string)$f['sha256'];
    if (!$ok) {
        audit('VAULT_HASH_MISMATCH', 'VaultFile', $id, 'PERINGATAN: hash berkas fisik ≠ hash tercatat — file mungkin dimanipulasi!');
        return 'INTEGRITAS GAGAL: hash berkas fisik tidak sama dengan hash tercatat (sha256). Unduhan diblokir.';
    }
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . rawurlencode((string)$f['fileName']) . '"');
    header('Content-Length: ' . (string)filesize($path));
    header('Cache-Control: private, max-age=0, must-revalidate');
    readfile($path);
    audit('VAULT_DOWNLOAD', 'VaultFile', $id, 'Unduh ' . mb_substr((string)$f['fileName'], 0, 60) . ' (hash cocok)');
    return true;
}

/* ================= PEMBELIAN — PO BERGARIS, GR, FAKTUR ================= */

function po_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["o.tenantId=1"];
    $args = [];
    if (!empty($f['status'])) { $where[] = "o.status=?"; $args[] = $f['status']; }
    if (!empty($f['q'])) { $where[] = "o.number LIKE ?"; $args[] = '%' . $f['q'] . '%'; }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT o.*, s.displayName AS supplierName, s.code AS supplierCode,
                (SELECT COUNT(*) FROM supplier_order_lines l WHERE l.orderId=o.id) AS lineCount,
                (SELECT COUNT(*) FROM goods_receipts g WHERE g.supplierOrderId=o.id) AS grCount,
                (SELECT GROUP_CONCAT(matchStatus) FROM supplier_invoices iv WHERE iv.supplierOrderId=o.id) AS matchStatuses
         FROM supplier_orders o LEFT JOIN suppliers s ON s.id=o.supplierId
         $w ORDER BY o.id DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM supplier_orders o $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function po_by_id(int $id): ?array
{
    $st = db()->prepare(
        "SELECT o.*, s.displayName AS supplierName, s.code AS supplierCode, s.country AS supplierCountry
         FROM supplier_orders o LEFT JOIN suppliers s ON s.id=o.supplierId WHERE o.id=? LIMIT 1"
    );
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function po_lines(int $orderId): array
{
    $st = db()->prepare(
        "SELECT l.*, i.sku AS itemSku, i.name AS itemName, i.unit AS itemUnit
         FROM supplier_order_lines l LEFT JOIN inventory_items i ON i.id=l.inventoryItemId
         WHERE l.orderId=? ORDER BY l.id ASC"
    );
    $st->execute([$orderId]);
    return $st->fetchAll();
}

function po_grs(int $orderId): array
{
    return db()->query(
        "SELECT g.*, (SELECT COALESCE(SUM(qty),0) FROM goods_receipt_lines gl WHERE gl.goodsReceiptId=g.id) AS totalQty
         FROM goods_receipts g WHERE g.supplierOrderId=" . (int)$orderId . " ORDER BY g.id DESC"
    )->fetchAll();
}

function gr_lines(int $grId): array
{
    $st = db()->prepare("SELECT * FROM goods_receipt_lines WHERE goodsReceiptId=? ORDER BY id ASC");
    $st->execute([$grId]);
    return $st->fetchAll();
}

function po_invoices(int $orderId): array
{
    $st = db()->prepare(
        "SELECT iv.*, s.displayName AS supplierName FROM supplier_invoices iv
         LEFT JOIN suppliers s ON s.id=iv.supplierId WHERE iv.supplierOrderId=? ORDER BY iv.id DESC"
    );
    $st->execute([$orderId]);
    return $st->fetchAll();
}

/** Pembuatan PO bergaris: jumlah PO = Σ(qty × harga satuan) — tidak bisa diketik manual. */
function po_create(int $supplierId, string $serviceDesc, string $currency, array $lines, ?string $promisedAt, string $evidenceNote = ''): array|string
{
    $sup = db()->prepare("SELECT * FROM suppliers WHERE id=? LIMIT 1");
    $sup->execute([$supplierId]);
    $s = $sup->fetch();
    if (!$s) {
        return 'Supplier tidak ditemukan.';
    }
    $clean = [];
    foreach ($lines as $l) {
        $desc = trim((string)($l['description'] ?? ''));
        $qty = (int)round((float)str_replace(['.', ','], '', (string)($l['qty'] ?? '0')));
        $unit = (int)round((float)str_replace(['.', ','], '', (string)($l['unitPriceAmount'] ?? '0')));
        $item = (int)($l['inventoryItemId'] ?? 0);
        if ($desc === '' && $item === 0) {
            continue; // garis kosong dilewati
        }
        if ($qty <= 0 || $unit <= 0) {
            return 'Garis "' . mb_substr($desc, 0, 40) . '": qty dan harga satuan wajib lebih dari 0.';
        }
        if ($item > 0) {
            $c = db()->prepare("SELECT COUNT(*) c FROM inventory_items WHERE id=?");
            $c->execute([$item]);
            if ((int)$c->fetch()['c'] === 0) {
                return 'Item inventori #' . $item . ' tidak dikenal.';
            }
        }
        $clean[] = ['description' => $desc !== '' ? $desc : ('Item #' . $item), 'qty' => $qty, 'unitPriceAmount' => $unit, 'inventoryItemId' => $item > 0 ? $item : null];
    }
    if ($clean === []) {
        return 'Minimal satu garis PO dengan qty & harga.';
    }
    $amount = 0;
    foreach ($clean as $l) {
        $amount += $l['qty'] * $l['unitPriceAmount'];
    }
    $now = date('Y-m-d H:i:s');
    $number = next_number('PO');
    insert_ignore('supplier_orders', [
        'publicId' => public_id(), 'tenantId' => 1, 'supplierId' => $supplierId,
        'departureId' => null, 'number' => $number, 'serviceDesc' => mb_substr(trim($serviceDesc), 0, 900),
        'currency' => strtoupper(mb_substr($currency, 0, 3)) ?: 'IDR', 'amount' => $amount,
        'rateToIdr' => 1, 'status' => 'sent', 'promisedAt' => $promisedAt ?: null,
        'fulfilledAt' => null, 'evidenceNote' => mb_substr($evidenceNote, 0, 900),
        'createdAt' => $now, 'updatedAt' => $now,
    ]);
    $st = db()->prepare("SELECT id FROM supplier_orders WHERE tenantId=1 AND number=? LIMIT 1");
    $st->execute([$number]);
    $oid = (int)$st->fetch()['id'];
    $stl = db()->prepare("INSERT INTO supplier_order_lines (orderId, description, qty, unitPriceAmount, inventoryItemId) VALUES (?,?,?,?,?)");
    foreach ($clean as $l) {
        $stl->execute([$oid, mb_substr($l['description'], 0, 190), $l['qty'], $l['unitPriceAmount'], $l['inventoryItemId']]);
    }
    audit('PO_CREATE', 'SupplierOrder', $oid, $number . ' — ' . $s['displayName'] . ' — ' . count($clean) . ' garis — ' . money($amount));
    return ['id' => $oid, 'number' => $number];
}

/** Terima barang (Goods Receipt): garis PO → stok MASUK otomatis bila terikat item. */
function po_gr_create(int $orderId, array $qtyByLine, string $receivedAt, string $note = ''): bool|string
{
    $po = po_by_id($orderId);
    if (!$po) {
        return 'PO tidak ditemukan.';
    }
    $lines = po_lines($orderId);
    if ($lines === []) {
        return 'PO tanpa garis — gunakan PO bergaris untuk alur 3-way match.';
    }
    $receivedAt = trim($receivedAt) !== '' ? $receivedAt : date('Y-m-d');
    $wh = db()->query("SELECT id FROM warehouses WHERE tenantId=1 AND active=1 ORDER BY id ASC LIMIT 1")->fetch();
    $whId = (int)($wh['id'] ?? 0);
    $clean = [];
    foreach ($lines as $l) {
        $qty = (int)round((float)str_replace(['.', ','], '', (string)($qtyByLine[(int)$l['id']] ?? '0')));
        if ($qty <= 0) {
            continue;
        }
        $sudah = (int)db()->query(
            "SELECT COALESCE(SUM(gl.qty),0) s FROM goods_receipt_lines gl
             JOIN goods_receipts g ON g.id=gl.goodsReceiptId
             WHERE gl.orderLineId=" . (int)$l['id'] . " AND g.status<>'dibatalkan'"
        )->fetch()['s'];
        if ($sudah + $qty > (int)$l['qty']) {
            return 'Terima garis "' . mb_substr((string)$l['description'], 0, 40) . '" melebihi sisa PO (sisa ' . ((int)$l['qty'] - $sudah) . ').';
        }
        $clean[] = ['line' => $l, 'qty' => $qty];
    }
    if ($clean === []) {
        return 'Tidak ada qty yang diisi — GR tidak dibuat.';
    }
    $now = date('Y-m-d H:i:s');
    $number = next_number('GR');
    insert_ignore('goods_receipts', [
        'publicId' => public_id(), 'tenantId' => 1, 'supplierOrderId' => $orderId,
        'number' => $number, 'receivedAt' => $receivedAt, 'status' => 'selesai',
        'note' => mb_substr($note, 0, 900) ?: null,
        'createdByName' => mb_substr((string)($_SESSION['admin_name'] ?? 'sistem'), 0, 120), 'createdAt' => $now,
    ]);
    $st = db()->prepare("SELECT id FROM goods_receipts WHERE tenantId=1 AND number=? LIMIT 1");
    $st->execute([$number]);
    $gid = (int)$st->fetch()['id'];
    $stl = db()->prepare("INSERT INTO goods_receipt_lines (goodsReceiptId, orderLineId, description, qty, inventoryItemId) VALUES (?,?,?,?,?)");
    foreach ($clean as $c) {
        $l = $c['line'];
        $stl->execute([$gid, (int)$l['id'], mb_substr((string)$l['description'], 0, 190), $c['qty'], $l['inventoryItemId'] ? (int)$l['inventoryItemId'] : null]);
        if ($l['inventoryItemId']) {
            $res = stock_move((int)$l['inventoryItemId'], 'MASUK', $c['qty'], $whId, 'GR ' . $number, 'GR', (string)$number);
            if ($res !== true) {
                return 'Gagal mencatat stok: ' . $res;
            }
        }
    }
    $selesai = true;
    foreach ($lines as $l) {
        $sudah = (int)db()->query(
            "SELECT COALESCE(SUM(gl.qty),0) s FROM goods_receipt_lines gl
             JOIN goods_receipts g ON g.id=gl.goodsReceiptId
             WHERE gl.orderLineId=" . (int)$l['id'] . " AND g.status<>'dibatalkan'"
        )->fetch()['s'];
        if ($sudah < (int)$l['qty']) {
            $selesai = false;
        }
    }
    db()->prepare("UPDATE supplier_orders SET status=?, updatedAt=?, fulfilledAt=? WHERE id=?")
        ->execute([$selesai ? 'fulfilled' : 'confirmed', $now, $selesai ? $now : null, $orderId]);
    audit('GR_CREATE', 'GoodsReceipt', $gid, $number . ' — PO ' . $po['number'] . ' — ' . count($clean) . ' garis diterima' . ($selesai ? ' — PO penuh, status fulfilled' : ' — parsial'));
    return true;
}

/** Faktur supplier bergaris — langsung diikuti 3-way match otomatis. */
function po_invoice_create(int $orderId, string $number, string $invoiceDate, array $lines, string $note = ''): bool|string
{
    $po = po_by_id($orderId);
    if (!$po) {
        return 'PO tidak ditemukan.';
    }
    $number = trim($number) !== '' ? $number : next_number('SINV');
    $dupe = db()->prepare("SELECT COUNT(*) c FROM supplier_invoices WHERE tenantId=1 AND number=?");
    $dupe->execute([$number]);
    if ((int)$dupe->fetch()['c'] > 0) {
        return 'Nomor faktur supplier sudah pernah dipakai: ' . $number;
    }
    $clean = [];
    foreach ($lines as $l) {
        $desc = trim((string)($l['description'] ?? ''));
        $qty = (int)round((float)str_replace(['.', ','], '', (string)($l['qty'] ?? '0')));
        $amount = (int)round((float)str_replace(['.', ','], '', (string)($l['amount'] ?? '0')));
        if ($desc === '' || $qty <= 0 || $amount <= 0) {
            continue;
        }
        $clean[] = ['description' => $desc, 'qty' => $qty, 'amount' => $amount];
    }
    if ($clean === []) {
        return 'Minimal satu garis faktur (uraian, qty, jumlah).';
    }
    $amount = 0;
    foreach ($clean as $l) {
        $amount += $l['amount'];
    }
    $now = date('Y-m-d H:i:s');
    insert_ignore('supplier_invoices', [
        'publicId' => public_id(), 'tenantId' => 1, 'supplierId' => (int)$po['supplierId'],
        'supplierOrderId' => $orderId, 'number' => $number, 'invoiceDate' => $invoiceDate ?: date('Y-m-d'),
        'dueDate' => null, 'currency' => (string)$po['currency'], 'amount' => $amount,
        'paidAmount' => 0, 'status' => 'tercatat', 'matchStatus' => null, 'matchDetail' => null,
        'note' => mb_substr($note, 0, 900) ?: null, 'createdAt' => $now, 'updatedAt' => $now,
    ]);
    $st = db()->prepare("SELECT id FROM supplier_invoices WHERE tenantId=1 AND number=? LIMIT 1");
    $st->execute([$number]);
    $iid = (int)$st->fetch()['id'];
    $stl = db()->prepare("INSERT INTO supplier_invoice_lines (supplierInvoiceId, description, qty, amount) VALUES (?,?,?,?)");
    foreach ($clean as $l) {
        $stl->execute([$iid, mb_substr($l['description'], 0, 190), $l['qty'], $l['amount']]);
    }
    audit('SINVOICE_CREATE', 'SupplierInvoice', $iid, $number . ' — PO ' . $po['number'] . ' — ' . money($amount));
    three_way_match($iid); // 3-way match langsung dijalankan — hasil selalu tercatat
    return true;
}

function supplier_invoice_by_id(int $id): ?array
{
    $st = db()->prepare(
        "SELECT iv.*, s.displayName AS supplierName, s.code AS supplierCode, o.number AS poNumber
         FROM supplier_invoices iv LEFT JOIN suppliers s ON s.id=iv.supplierId
         LEFT JOIN supplier_orders o ON o.id=iv.supplierOrderId WHERE iv.id=? LIMIT 1"
    );
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function supplier_invoice_lines(int $id): array
{
    $st = db()->prepare("SELECT * FROM supplier_invoice_lines WHERE supplierInvoiceId=? ORDER BY id ASC");
    $st->execute([$id]);
    return $st->fetchAll();
}

function supplier_invoice_payments(int $id): array
{
    $st = db()->prepare("SELECT * FROM supplier_payments WHERE supplierInvoiceId=? ORDER BY id DESC");
    $st->execute([$id]);
    return $st->fetchAll();
}

/* ═══ MESIN 3-WAY MATCH — jelaskan setiap garis, bukan hanya angka ═══ */

function gr_qty_by_order_line(int $orderId): array
{
    $out = [];
    foreach (db()->query(
        "SELECT gl.orderLineId, COALESCE(SUM(gl.qty),0) s FROM goods_receipt_lines gl
         JOIN goods_receipts g ON g.id=gl.goodsReceiptId
         JOIN supplier_orders o ON o.id=g.supplierOrderId
         WHERE o.id=" . (int)$orderId . " AND g.status<>'dibatalkan' GROUP BY gl.orderLineId"
    )->fetchAll() as $r) {
        $out[(int)$r['orderLineId']] = (int)$r['s'];
    }
    return $out;
}

function norm_desc(string $s): string
{
    $s = mb_strtolower(trim(preg_replace('~\s+~', ' ', strip_tags($s)) ?? ''));
    return $s;
}

/**
 * Jalankan 3-way match untuk satu faktur supplier.
 * Cocokkan tiap garis faktur → garis PO (uraian dinormalisasi) → total barang diterima.
 * Verdict per garis: cocok / parsial / selisih; verdict akhir = yang terburuk.
 * Semua alasan ditulis di matchDetail (JSON) — keputusan bisa dibaca manusia.
 */
function three_way_match(int $invoiceId): array|string
{
    $inv = supplier_invoice_by_id($invoiceId);
    if (!$inv) {
        return 'Faktur tidak ditemukan.';
    }
    if ($inv['supplierOrderId'] === null || (int)$inv['supplierOrderId'] === 0) {
        return 'Faktur tidak terikat PO — 3-way match tidak berlaku.';
    }
    $poId = (int)$inv['supplierOrderId'];
    $po = po_by_id($poId);
    $poLines = po_lines($poId);
    $grQty = gr_qty_by_order_line($poId);
    $invLines = supplier_invoice_lines($invoiceId);

    $poMap = [];
    foreach ($poLines as $pl) {
        $poMap[norm_desc((string)$pl['description'])] = $pl;
    }

    $detail = [
        'checkedAt' => date('Y-m-d H:i:s'),
        'poNumber'  => $po['number'] ?? '',
        'grCount'   => count(po_grs($poId)),
        'lines'     => [],
        'totals'    => [
            'faktur' => (int)$inv['amount'],
            'po'     => array_sum(array_map(fn($l) => (int)$l['qty'] * (int)$l['unitPriceAmount'], $poLines)),
            'diterima' => array_sum($grQty),
        ],
    ];
    $worst = 0; // 0 cocok, 1 parsial, 2 selisih
    foreach ($invLines as $il) {
        $key = norm_desc((string)$il['description']);
        $pl = $poMap[$key] ?? null;
        $row = [
            'uraian'     => (string)$il['description'],
            'fakturQty'  => (int)$il['qty'],
            'fakturJumlah' => (int)$il['amount'],
            'poQty'      => null,
            'hargaPo'    => null,
            'diterima'   => null,
            'status'     => 'cocok',
            'alasan'     => '',
        ];
        if ($pl === null) {
            $row['status'] = 'selisih';
            $row['alasan'] = 'Uraian tidak ada di garis PO mana pun.';
            $worst = 2;
        } else {
            $poQty = (int)$pl['qty'];
            $gr = (int)($grQty[(int)$pl['id']] ?? 0);
            $row['poQty'] = $poQty;
            $row['hargaPo'] = (int)$il['qty'] * (int)$pl['unitPriceAmount'];
            $row['diterima'] = $gr;
            if ((int)$il['qty'] > $poQty) {
                $row['status'] = 'selisih';
                $row['alasan'] = 'Qty faktur ' . $il['qty'] . ' > qty PO ' . $poQty . '.';
                $worst = 2;
            } elseif ((int)$il['amount'] > (int)$il['qty'] * (int)$pl['unitPriceAmount']) {
                $row['status'] = 'selisih';
                $row['alasan'] = 'Harga satuan faktur ' . money((int)round((int)$il['amount'] / max(1, (int)$il['qty']))) . ' > harga PO ' . money((int)$pl['unitPriceAmount']) . ' (qty ' . $il['qty'] . ').';
                $worst = 2;
            } elseif ($gr < (int)$il['qty']) {
                $row['status'] = 'parsial';
                $row['alasan'] = 'Barang diterima baru ' . $gr . ' dari ' . $il['qty'] . ' — tunggu sisa penerimaan.';
                $worst = max($worst, 1);
            } else {
                $row['alasan'] = 'Qty faktur ≤ qty PO, harga satuan ≤ PO, barang diterima lengkap.';
            }
        }
        $detail['lines'][] = $row;
    }
    if (count($invLines) === 0) {
        $worst = 2;
        $detail['lines'][] = ['uraian' => '(faktur tanpa garis)', 'status' => 'selisih', 'alasan' => 'Faktur tidak punya garis — tidak bisa dicocokkan.'];
    }
    $statusMap = [0 => 'cocok', 1 => 'parsial', 2 => 'selisih'];
    $verdict = $statusMap[$worst];
    $detail['verdict'] = $verdict;
    $json = json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    db()->prepare("UPDATE supplier_invoices SET matchStatus=?, matchDetail=?, updatedAt=? WHERE id=?")
        ->execute([$verdict, (string)$json, date('Y-m-d H:i:s'), $invoiceId]);
    audit('MATCH_RUN', 'SupplierInvoice', $invoiceId, '3-way match ' . $inv['number'] . ' vs ' . ($po['number'] ?? '?') . ' → ' . strtoupper($verdict) . ' (' . count($invLines) . ' garis)');
    return ['status' => $verdict, 'detail' => $detail];
}

/** Bayar faktur supplier → jurnal otomatis (utang turun, bank/kas turun). */
function supplier_payment_create(int $invoiceId, int $amount, string $method, string $paidAt, string $note = ''): bool|string
{
    $inv = supplier_invoice_by_id($invoiceId);
    if (!$inv) {
        return 'Faktur tidak ditemukan.';
    }
    $amount = (int)$amount;
    if ($amount <= 0) {
        return 'Nominal pembayaran harus lebih dari 0.';
    }
    $sisa = (int)$inv['amount'] - (int)$inv['paidAmount'];
    if ($amount > $sisa) {
        return 'Melebihi sisa tagihan (' . money($sisa) . ').';
    }
    if ($inv['matchStatus'] === 'selisih') {
        return 'Faktur berstatus 3-way match SELISIH — luruskan dulu sebelum dibayar.';
    }
    $creditAccount = $method === 'tunai' ? '1-1100' : '1-1200';
    $creditName = $method === 'tunai' ? 'Kas' : 'Bank BCA Operasional';
    $j = journal_post(
        'Pelunasan faktur supplier ' . $inv['number'] . ' (PO ' . ($inv['poNumber'] ?? '-') . ') — ' . $inv['supplierName'],
        [
            ['accountCode' => '2-2100', 'debit' => $amount, 'credit' => 0],
            ['accountCode' => $creditAccount, 'debit' => 0, 'credit' => $amount],
        ],
        'AUTO_SUPPLIER_PAY', 'SupplierInvoice', (string)$invoiceId
    );
    if (is_string($j)) {
        return 'Jurnal otomatis gagal: ' . $j;
    }
    $now = date('Y-m-d H:i:s');
    $number = next_number('SPY');
    insert_ignore('supplier_payments', [
        'publicId' => public_id(), 'tenantId' => 1, 'supplierInvoiceId' => $invoiceId,
        'number' => $number, 'amount' => $amount, 'paidAt' => $paidAt ?: date('Y-m-d'),
        'method' => mb_substr($method, 0, 60) ?: 'transfer_bca', 'note' => mb_substr($note, 0, 900) ?: null,
        'createdByName' => mb_substr((string)($_SESSION['admin_name'] ?? 'sistem'), 0, 120),
        'journalNumber' => $j['number'], 'createdAt' => $now,
    ]);
    $paid = (int)$inv['paidAmount'] + $amount;
    $status = $paid >= (int)$inv['amount'] ? 'dibayar' : 'dibayar_sebagian';
    db()->prepare("UPDATE supplier_invoices SET paidAmount=?, status=?, updatedAt=? WHERE id=?")
        ->execute([$paid, $status, $now, $invoiceId]);
    audit('SUPPLIER_PAYMENT_CREATE', 'SupplierPayment', $invoiceId, $number . ' — ' . money($amount) . ' → ' . $inv['number'] . ' (jurnal ' . $j['number'] . ', status faktur: ' . $status . ')');
    return true;
}

/* ================= GUDANG, MUTASI & STOCK OPNAME ================= */

function warehouses_all(bool $activeOnly = false): array
{
    $sql = "SELECT w.*, (SELECT COUNT(*) FROM stock_movements m WHERE m.warehouseId=w.id) AS movementCount
            FROM warehouses w";
    if ($activeOnly) {
        $sql .= " WHERE w.active=1";
    }
    $sql .= " ORDER BY w.id ASC";
    return db()->query($sql)->fetchAll();
}

function warehouse_save(int $id, string $code, string $name, bool $active): bool|string
{
    $code = strtoupper(trim(preg_replace('~[^A-Za-z0-9\-]+~', '-', $code) ?? ''));
    $name = trim($name);
    if ($code === '' || $name === '') {
        return 'Kode dan nama gudang wajib diisi.';
    }
    $dupe = db()->prepare("SELECT COUNT(*) c FROM warehouses WHERE code=? AND id<>?");
    $dupe->execute([$code, $id]);
    if ((int)$dupe->fetch()['c'] > 0) {
        return 'Kode gudang sudah dipakai: ' . $code;
    }
    $now = date('Y-m-d H:i:s');
    if ($id > 0) {
        db()->prepare("UPDATE warehouses SET code=?, name=?, active=? WHERE id=?")->execute([$code, $name, $active ? 1 : 0, $id]);
        audit('WAREHOUSE_UPDATE', 'Warehouse', $id, $code . ' — ' . $name);
        return true;
    }
    insert_ignore('warehouses', ['tenantId' => 1, 'code' => $code, 'name' => $name, 'active' => $active ? 1 : 0, 'createdAt' => $now]);
    $st = db()->prepare("SELECT id FROM warehouses WHERE code=? ORDER BY id DESC LIMIT 1");
    $st->execute([$code]);
    $wid = (int)($st->fetch()['id'] ?? 0);
    audit('WAREHOUSE_CREATE', 'Warehouse', $wid, $code . ' — ' . $name);
    return true;
}

function inventory_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["tenantId=1"];
    $args = [];
    if (!empty($f['q'])) { $where[] = "(sku LIKE ? OR name LIKE ?)"; $args[] = '%' . $f['q'] . '%'; $args[] = '%' . $f['q'] . '%'; }
    if (!empty($f['low'])) { $where[] = "qtyOnHand <= reorderPoint"; }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare("SELECT * FROM inventory_items $w ORDER BY id ASC LIMIT $per OFFSET $off");
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM inventory_items $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function inventory_item_by_id(int $id): ?array
{
    $st = db()->prepare("SELECT * FROM inventory_items WHERE id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/** Satu pintu untuk SEMUA pergerakan stok — selalu menyisakan balanceAfter. */
function stock_move(int $itemId, string $kind, int $qty, ?int $warehouseId, string $note, string $refType = '', string $refId = ''): bool|string
{
    $item = inventory_item_by_id($itemId);
    if (!$item) {
        return 'Item inventori tidak ditemukan.';
    }
    $kinds = ['MASUK', 'KELUAR', 'MUTASI_KELUAR', 'MUTASI_MASUK', 'PENYESUAIAN'];
    if (!in_array($kind, $kinds, true)) {
        return 'Jenis mutasi tidak dikenal: ' . $kind;
    }
    $qty = abs($qty);
    if ($qty <= 0) {
        return 'Qty mutasi harus lebih dari 0.';
    }
    $balance = (int)$item['qtyOnHand'];
    if (in_array($kind, ['KELUAR', 'MUTASI_KELUAR'], true)) {
        if ($qty > $balance) {
            return 'Stok tidak cukup: ' . $item['name'] . ' tersisa ' . $balance . ' ' . $item['unit'] . '.';
        }
        // MUTASI_KELUAR: saldo global item TIDAK berubah (pindah lokasi, bukan hilang)
        $after = $kind === 'MUTASI_KELUAR' ? $balance : $balance - $qty;
    } elseif (in_array($kind, ['MASUK', 'MUTASI_MASUK'], true)) {
        $after = $kind === 'MUTASI_MASUK' ? $balance : $balance + $qty;
    } else { // PENYESUAIAN manual lewat stock_move = tambah; penyesuaian dua arah (plus/minus) lewat stock_opname_create/stock_move_set
        $after = $balance + $qty;
    }
    $now = date('Y-m-d H:i:s');
    insert_ignore('stock_movements', [
        'tenantId' => 1, 'itemId' => $itemId, 'kind' => $kind, 'qty' => $qty,
        'balanceAfter' => $after, 'warehouseId' => $warehouseId ?: null,
        'refType' => $refType !== '' ? $refType : null, 'refId' => $refId !== '' ? $refId : null,
        'note' => mb_substr($note, 0, 500) ?: null,
        'actorName' => mb_substr((string)($_SESSION['admin_name'] ?? 'sistem'), 0, 120), 'occurredAt' => $now,
    ]);
    if ($after !== $balance && in_array($kind, ['MASUK', 'KELUAR', 'PENYESUAIAN'], true)) {
        db()->prepare("UPDATE inventory_items SET qtyOnHand=?, updatedAt=? WHERE id=?")->execute([$after, $now, $itemId]);
    }
    return true;
}

/** Penyesuaian opname butuh saldo akhir eksplisit — pintu khusus agar tidak salah arah. */
function stock_move_set(int $itemId, string $kind, int $qty, int $balanceAfter, ?int $warehouseId, string $note, string $refType = '', string $refId = ''): bool|string
{
    $item = inventory_item_by_id($itemId);
    if (!$item) {
        return 'Item inventori tidak ditemukan.';
    }
    $now = date('Y-m-d H:i:s');
    insert_ignore('stock_movements', [
        'tenantId' => 1, 'itemId' => $itemId, 'kind' => in_array($kind, ['PENYESUAIAN', 'MASUK', 'KELUAR'], true) ? $kind : 'PENYESUAIAN',
        'qty' => abs($qty), 'balanceAfter' => $balanceAfter, 'warehouseId' => $warehouseId ?: null,
        'refType' => $refType !== '' ? $refType : null, 'refId' => $refId !== '' ? $refId : null,
        'note' => mb_substr($note, 0, 500) ?: null,
        'actorName' => mb_substr((string)($_SESSION['admin_name'] ?? 'sistem'), 0, 120), 'occurredAt' => $now,
    ]);
    db()->prepare("UPDATE inventory_items SET qtyOnHand=?, updatedAt=? WHERE id=?")->execute([$balanceAfter, $now, $itemId]);
    return true;
}

function stock_movements_admin(int $limit = 60): array
{
    return db()->query(
        "SELECT m.*, i.sku AS itemSku, i.name AS itemName, i.unit AS itemUnit, w.code AS warehouseCode
         FROM stock_movements m
         LEFT JOIN inventory_items i ON i.id=m.itemId
         LEFT JOIN warehouses w ON w.id=m.warehouseId
         WHERE m.tenantId=1 ORDER BY m.id DESC LIMIT " . (int)$limit
    )->fetchAll();
}

function stock_movements_of(int $itemId, int $limit = 30): array
{
    $st = db()->prepare(
        "SELECT m.*, w.code AS warehouseCode FROM stock_movements m
         LEFT JOIN warehouses w ON w.id=m.warehouseId WHERE m.itemId=? ORDER BY m.id DESC LIMIT " . (int)$limit
    );
    $st->execute([$itemId]);
    return $st->fetchAll();
}

function stock_opnames_admin(array $f = [], int $page = 1, int $per = 20): array
{
    $where = ["so.tenantId=1"];
    $args = [];
    if (!empty($f['status'])) { $where[] = "so.status=?"; $args[] = $f['status']; }
    $w = 'WHERE ' . implode(' AND ', $where);
    $off = max(0, ($page - 1) * $per);
    $st = db()->prepare(
        "SELECT so.*, w.code AS warehouseCode, w.name AS warehouseName,
                (SELECT COUNT(*) FROM stock_opname_lines ol WHERE ol.opnameId=so.id) AS lineCount,
                (SELECT COUNT(*) FROM stock_opname_lines ol WHERE ol.opnameId=so.id AND ol.diffQty<>0) AS diffCount
         FROM stock_opnames so LEFT JOIN warehouses w ON w.id=so.warehouseId
         $w ORDER BY so.id DESC LIMIT $per OFFSET $off"
    );
    $st->execute($args);
    $rows = $st->fetchAll();
    $stc = db()->prepare("SELECT COUNT(*) c FROM stock_opnames so $w");
    $stc->execute($args);
    return ['rows' => $rows, 'total' => (int)$stc->fetch()['c']];
}

function stock_opname_by_id(int $id): ?array
{
    $st = db()->prepare(
        "SELECT so.*, w.code AS warehouseCode, w.name AS warehouseName
         FROM stock_opnames so LEFT JOIN warehouses w ON w.id=so.warehouseId WHERE so.id=? LIMIT 1"
    );
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function stock_opname_lines_of(int $id): array
{
    $st = db()->prepare(
        "SELECT ol.*, i.sku AS itemSku, i.name AS itemName, i.unit AS itemUnit, i.unitCostAmount AS unitCost
         FROM stock_opname_lines ol LEFT JOIN inventory_items i ON i.id=ol.itemId
         WHERE ol.opnameId=? ORDER BY ol.id ASC"
    );
    $st->execute([$id]);
    return $st->fetchAll();
}

/** Stock opname: hitung fisik per gudang → selisih otomatis jadi PENYESUAIAN + jejak. */
function stock_opname_create(int $warehouseId, array $counted, string $note): bool|string
{
    $wh = db()->prepare("SELECT * FROM warehouses WHERE id=? LIMIT 1");
    $wh->execute([$warehouseId]);
    $w = $wh->fetch();
    if (!$w) {
        return 'Gudang tidak ditemukan.';
    }
    $clean = [];
    foreach ($counted as $itemId => $qty) {
        $itemId = (int)$itemId;
        $qty = (int)round((float)str_replace(['.', ','], '', (string)$qty));
        if ($itemId <= 0) {
            continue;
        }
        $item = inventory_item_by_id($itemId);
        if (!$item) {
            return 'Item #' . $itemId . ' tidak dikenal.';
        }
        if ($qty < 0) {
            return 'Hitungan fisik tidak boleh minus (' . $item['name'] . ').';
        }
        $clean[$itemId] = ['item' => $item, 'counted' => $qty, 'system' => (int)$item['qtyOnHand']];
    }
    if ($clean === []) {
        return 'Tidak ada item yang dihitung — opname tidak dibuat.';
    }
    $now = date('Y-m-d H:i:s');
    $number = next_number('OPN');
    insert_ignore('stock_opnames', [
        'publicId' => public_id(), 'tenantId' => 1, 'warehouseId' => $warehouseId,
        'number' => $number, 'opnameDate' => date('Y-m-d'), 'status' => 'selesai',
        'note' => mb_substr($note, 0, 900) ?: null,
        'createdByName' => mb_substr((string)($_SESSION['admin_name'] ?? 'sistem'), 0, 120), 'createdAt' => $now,
    ]);
    $st = db()->prepare("SELECT id FROM stock_opnames WHERE tenantId=1 AND number=? LIMIT 1");
    $st->execute([$number]);
    $oid = (int)$st->fetch()['id'];
    $stl = db()->prepare("INSERT INTO stock_opname_lines (opnameId, itemId, systemQty, countedQty, diffQty, note) VALUES (?,?,?,?,?,?)");
    $diffs = 0;
    foreach ($clean as $itemId => $c) {
        $diff = $c['counted'] - $c['system'];
        $stl->execute([$oid, $itemId, $c['system'], $c['counted'], $diff, $diff !== 0 ? 'Penyesuaian otomatis dari opname' : null]);
        if ($diff !== 0) {
            $diffs++;
            $res = stock_move_set($itemId, 'PENYESUAIAN', abs($diff), $c['counted'], $warehouseId, 'Opname ' . $number . ' — sistem ' . $c['system'] . ' → fisik ' . $c['counted'], 'OPNAME', $number);
            if ($res !== true) {
                return 'Gagal penyesuaian stok: ' . $res;
            }
        }
    }
    audit('OPNAME_CREATE', 'StockOpname', $oid, $number . ' — ' . $w['code'] . ' — ' . count($clean) . ' item dihitung, ' . $diffs . ' selisih dipesuaikan');
    return true;
}

/** Ringkas dashboard: kesehatan pengadaan & gudang satu baris. */
function procurement_dashboard_stats(): array
{
    try {
        $po = db()->query("SELECT SUM(CASE WHEN status NOT IN ('fulfilled','dibatalkan') THEN 1 ELSE 0 END) terbuka, COUNT(*) total FROM supplier_orders WHERE tenantId=1")->fetch();
        $inv = db()->query("SELECT SUM(CASE WHEN matchStatus='cocok' THEN 1 ELSE 0 END) cocok, SUM(CASE WHEN matchStatus='parsial' THEN 1 ELSE 0 END) parsial, SUM(CASE WHEN matchStatus='selisih' THEN 1 ELSE 0 END) selisih FROM supplier_invoices WHERE tenantId=1")->fetch();
        $low = (int)db()->query("SELECT COUNT(*) c FROM inventory_items WHERE tenantId=1 AND qtyOnHand<=reorderPoint")->fetch()['c'];
        $vault = vault_stats();
        return [
            'po_terbuka'  => (int)($po['terbuka'] ?? 0),
            'po_total'    => (int)($po['total'] ?? 0),
            'inv_cocok'   => (int)($inv['cocok'] ?? 0),
            'inv_parsial' => (int)($inv['parsial'] ?? 0),
            'inv_selisih' => (int)($inv['selisih'] ?? 0),
            'stok_low'    => $low,
            'vault_total' => $vault['total'] ?? 0,
        ];
    } catch (Throwable) {
        return ['po_terbuka' => 0, 'po_total' => 0, 'inv_cocok' => 0, 'inv_parsial' => 0, 'inv_selisih' => 0, 'stok_low' => 0, 'vault_total' => 0];
    }
}
