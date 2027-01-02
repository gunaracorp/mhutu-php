<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — Kirim email (v3.5.0) — PHPMailer di-vendor, tanpa Composer
 * ═══════════════════════════════════════════════════════════════
 * PHPMailer 7.5.3 ada di app/lib/PHPMailer (LGPL-2.1 — berkasnya TIDAK diubah;
 * asal-usul + SHA-256: app/lib/PHPMailer/README.md). Fungsi mail() bawaan PHP
 * TIDAK dipakai (header tak terkendali, tak ada bukti pengiriman, tak ada TLS).
 *
 * Tiga mode (setting mail_mode):
 *   'spool' (bawaan) : pesan MIME utuh ditulis ke data/mail-spool/ — TIDAK ada
 *                      pengiriman nyata. Aman untuk demo/staging/lokal.
 *   'smtp'           : dikirim lewat SMTP (setting smtp_* atau env MHUTU_SMTP_*).
 *                      Bila host kosong → jatuh ke spool (tak pernah "kirim ke mana pun").
 *   'off'            : permintaan kirim hanya tercatat (status off).
 *
 * Setiap percobaan tercatat di tabel mail_log; yang GAGAL juga masuk audit trail (MAIL_SEND) —
 * kirim yang berhasil/spool/off tidak membanjiri audit (lihat keterangan di mail_send()).
 * mail_send() TIDAK pernah melempar pengecualian ke pemanggil — selalu mengembalikan array hasil.
 *
 * Sandi SMTP: simpan di env MHUTU_SMTP_PASS (disarankan) atau setting smtp_pass
 * (tersimpan polos di tabel settings — halaman admin tak pernah menampilkannya).
 */

declare(strict_types=1);

/** Muat kelas PHPMailer (tanpa Composer). `require_once` eksplisit agar analisis statis ikut membacanya. */
function mail_lib_load(): void
{
    if (!class_exists(PHPMailer\PHPMailer\PHPMailer::class)) {
        // urutan penting utk antarmuka: OAuthTokenProvider (interface) harus sudah ada saat OAuth dideklarasikan
        require_once __DIR__ . '/lib/PHPMailer/src/Exception.php';
        require_once __DIR__ . '/lib/PHPMailer/src/OAuthTokenProvider.php';
        require_once __DIR__ . '/lib/PHPMailer/src/OAuth.php';
        require_once __DIR__ . '/lib/PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/lib/PHPMailer/src/SMTP.php';
        require_once __DIR__ . '/lib/PHPMailer/src/POP3.php';
        require_once __DIR__ . '/lib/PHPMailer/src/DSNConfigurator.php';
    }
}

/** Mode aktif: 'spool' | 'smtp' | 'off'. */
function mail_mode(): string
{
    $mode = (string)setting('mail_mode');
    if ($mode === 'off') {
        return 'off';
    }
    if ($mode === 'smtp') {
        $host = trim((string)setting('smtp_host'));
        $envHost = (string)(getenv('MHUTU_SMTP_HOST') ?: '');
        return $host === '' && $envHost === '' ? 'spool' : 'smtp';
    }
    return 'spool';
}

/** Versi PHPMailer yang di-vendor (untuk halaman pengaturan/diagnostik). */
function mail_lib_version(): string
{
    mail_lib_load();

    return PHPMailer\PHPMailer\PHPMailer::VERSION;
}

/** Konfigurasi pengiriman: setting + env (env MENANG — untuk sandi tanpa menyimpannya di DB). */
function mail_config(): array
{
    $env = static fn(string $k): string => (string)(getenv($k) ?: '');
    $secure = $env('MHUTU_SMTP_SECURE') !== '' ? $env('MHUTU_SMTP_SECURE') : (string)setting('smtp_secure', 'tls');
    if (!in_array($secure, ['tls', 'ssl', 'none'], true)) {
        $secure = 'tls';
    }
    $port = (int)($env('MHUTU_SMTP_PORT') !== '' ? $env('MHUTU_SMTP_PORT') : setting('smtp_port'));
    if ($port <= 0) {
        $port = $secure === 'ssl' ? 465 : ($secure === 'none' ? 25 : 587);
    }
    $from = (string)setting('mail_from');
    $fromName = (string)setting('mail_from_name');

    return [
        'mode'     => mail_mode(),
        'host'     => $env('MHUTU_SMTP_HOST') !== '' ? $env('MHUTU_SMTP_HOST') : trim((string)setting('smtp_host')),
        'port'     => $port,
        'secure'   => $secure,
        'user'     => $env('MHUTU_SMTP_USER') !== '' ? $env('MHUTU_SMTP_USER') : (string)setting('smtp_user'),
        'pass'     => $env('MHUTU_SMTP_PASS') !== '' ? $env('MHUTU_SMTP_PASS') : (string)setting('smtp_pass'),
        'from'     => $from !== '' ? $from : (string)setting('email'),
        'fromName' => $fromName !== '' ? $fromName : (string)setting('site_name'),
    ];
}

/** Satu baris bebas CR/LF — alamat, subjek, nama: pencegah injeksi header. */
function mail_one_line(string $s): string
{
    $clean = preg_replace('/[\r\n\t\0]+/', ' ', $s) ?? '';

    return trim($clean);
}

/** Alamat tersamar utk log/audit: ju***@contoh.id (tak pernah menyimpan yang tak valid mentah-mentah). */
function mail_mask_email(string $email): string
{
    [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
    if ($domain === '') {
        return mb_substr($local, 0, 2) . '***';
    }

    return mb_substr($local, 0, 2) . '***@' . $domain;
}

/** Direktori antrean spool (env MHUTU_MAIL_SPOOL_DIR menang — untuk uji). */
function mail_spool_dir(): string
{
    $d = (string)(getenv('MHUTU_MAIL_SPOOL_DIR') ?: '');
    if ($d !== '') {
        return rtrim($d, '/\\');
    }

    return MHUTU_ROOT . '/data/mail-spool';
}

/** Tulis pesan MIME ke antrean → jalur relatif dari akar data; melempar RuntimeException bila gagal. */
function mail_spool_write(string $mime): string
{
    $dir = mail_spool_dir() . '/' . date('Y-m-d');
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('direktori spool tak dapat dibuat: ' . $dir);
    }
    $file = $dir . '/' . public_id() . '.eml';
    // Lapisan kedua (Apache): folder antrean tak boleh diambil lewat web bila .htaccess akar diganti
    $deny = $dir . '/../.htaccess';
    if (!is_file($deny)) {
        @file_put_contents($deny, "# MHUTU — antrean email memuat data jamaah: tak boleh diambil lewat web\nOptions -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
    }
    if (file_put_contents($file, $mime, LOCK_EX) === false) {
        throw new RuntimeException('gagal menulis berkas spool');
    }
    @chmod($file, 0640);

    // jalur relatif dari akar bila di dalam repo; jalur penuh bila spool dialihkan keluar (uji)
    return str_starts_with($file, MHUTU_ROOT . DIRECTORY_SEPARATOR) ? substr($file, strlen(MHUTU_ROOT) + 1) : $file;
}

/** Teks polos dari HTML (cadangan AltBody). Sederhana & sadar-UTF8; tak untuk tampilan. */
function mail_text_fallback(string $html): string
{
    $t = str_replace(["\r\n", "\r"], "\n", $html); // satu macam baris baru
    $t = preg_replace('~<(br|/p|/div|/li|/tr|/h[1-6])\s*/?>~i', "\n", $t) ?? $t;
    $t = preg_replace('~<style.*?</style>~is', '', $t) ?? $t;
    $t = preg_replace('~</t[dh]>~i', ' ', $t) ?? $t; // sel tabel: label dan isian dipisah spasi
    $t = strip_tags($t);
    $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace("/[ \\t]+/m", ' ', $t) ?? $t;
    $t = preg_replace("/\\n{3,}/", "\n\n", $t) ?? $t;

    return trim($t);
}

/**
 * Bungkus isi dalam templat email MHUTU (satu kolom, tabel inline, sadar gelap).
 * Mengembalikan ['subject', 'html', 'text']. Teks polos dibuat dari $htmlBody.
 */
function mail_template(string $title, string $htmlBody): array
{
    $site = (string)setting('site_name');
    $legal = (string)setting('legal_entity');
    $addr  = (string)setting('address');
    $css = 'font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#1a1410';
    $eTitle = e($title);
    $eSite = e($site);
    $eLegal = e($legal);
    $eAddr = e($addr);
    $addrLine = $eAddr !== '' ? ' · ' . $eAddr : '';
    $html = <<<HTML
<!DOCTYPE html>
<html lang="id"><body style="margin:0;padding:0;background:#f4efe4">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0">{$eTitle}</div>
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4efe4"><tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="560" cellspacing="0" cellpadding="0" style="max-width:560px;width:100%;background:#fffdf8;border:1px solid #e0d5bc;border-radius:14px">
      <tr><td style="background:#0d1b2a;border-radius:14px 14px 0 0;padding:16px 24px">
        <span style="color:#f4e9d8;font-family:Arial,Helvetica,sans-serif;font-size:18px;font-weight:800;letter-spacing:2px">{$eSite}</span>
      </td></tr>
      <tr><td style="padding:24px 24px 8px">
        <h1 style="{$css};font-size:19px;margin:0 0 12px;color:#0d1b2a">{$eTitle}</h1>
        <div style="{$css}">{$htmlBody}</div>
      </td></tr>
      <tr><td style="padding:16px 24px 22px;border-top:1px solid #e0d5bc">
        <p style="{$css};font-size:12.5px;color:#5b5140;margin:0">Email transaksi dari {$eSite} · {$eLegal}{$addrLine}<br>
        Bila Anda merasa menerima email ini keliru, abaikan saja — tak ada tautan yang perlu diklik.</p>
      </td></tr>
    </table>
  </td></tr></table>
</body></html>
HTML;
    $text = $title . "\n\n" . mail_text_fallback($htmlBody) . "\n\n--\n" . $site . ' · ' . $legal . ($addr !== '' ? ' · ' . $addr : '')
        . "\nEmail transaksi; abaikan bila Anda merasa menerimanya keliru.";

    return ['subject' => $title, 'html' => $html, 'text' => $text];
}

/** Hanya DIREKTUR yang boleh mengubah/menguji pengaturan email. */
function mail_can_configure(array $me): bool
{
    return strtoupper((string)($me['role'] ?? '')) === 'DIREKTUR';
}

/**
 * Susun pesan dengan PHPMailer. Melempar Exception PHPMailer bila alamat/nama tak valid.
 * Di mode smtp koneksi SMTP juga dikonfigurasi di sini.
 *
 * @param array<string, mixed> $cfg hasil mail_config()
 * @param list<string> $attach jalur berkas lampiran (opsional)
 * @param array<int|string, mixed> $attachData lampiran dari string (v3.6.0: kwitansi PDF) — tiap butir
 *               divalidasi di sini: array{name: string, data: string, mime?: string}
 */
function mail_build(string $to, string $subject, string $html, string $text, array $cfg, array $attach = [], array $attachData = []): PHPMailer\PHPMailer\PHPMailer
{
    mail_lib_load();
    $m = new PHPMailer\PHPMailer\PHPMailer(true); // exception aktif — ditangkap mail_send()
    $m->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
    $m->XMailer = 'MHUTU';
    $m->Timeout = 10;
    $m->setFrom((string)$cfg['from'], mail_one_line((string)$cfg['fromName']));
    $m->addAddress($to);
    $m->Subject = mail_one_line($subject);
    $text = trim($text) !== '' ? $text : mail_text_fallback($html);
    if (trim($html) !== '') {
        $m->isHTML(true);
        $m->Body = $html;
        $m->AltBody = $text;
    } else {
        $m->isHTML(false);
        $m->Body = $text;
    }
    foreach ($attach as $path) {
        $m->addAttachment($path);
    }
    foreach ($attachData as $a) {
        if (!is_array($a) || !is_string($a['name'] ?? null) || !is_string($a['data'] ?? null) || $a['data'] === '') {
            continue; // butir lampiran cacat dilewati — email tetap terkirim tanpa lampiran itu
        }
        $m->addStringAttachment($a['data'], mail_one_line($a['name']), 'base64', (string)($a['mime'] ?? 'application/octet-stream'), 'attachment');
    }
    if (($cfg['mode'] ?? '') === 'smtp') {
        $m->isSMTP();
        $m->Host = (string)$cfg['host'];
        $m->Port = (int)$cfg['port'];
        $m->SMTPSecure = match ((string)$cfg['secure']) {
            'ssl' => PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS,
            'none' => '',
            default => PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS,
        };
        $m->SMTPAuth = (string)$cfg['user'] !== '';
        $m->Username = (string)$cfg['user'];
        $m->Password = (string)$cfg['pass'];
        $m->SMTPAutoTLS = ((string)$cfg['secure']) !== 'none';
    }

    return $m;
}

/** Nilai + keterangan tiap mode utk tampilan. */
function mail_modes(): array
{
    return [
        'spool' => 'SPOOL — pesan ditulis ke data/mail-spool, TIDAK dikirim (bawaan; aman utk demo/staging)',
        'smtp' => 'SMTP — dikirim lewat server SMTP di bawah',
        'off' => 'MATI — permintaan kirim hanya tercatat',
    ];
}

/** Daftar terbaru mail_log (utk halaman pengaturan/diagnostik). */
function mail_log_recent(int $limit = 15): array
{
    $st = db()->prepare('SELECT * FROM mail_log ORDER BY id DESC LIMIT ' . max(1, min(200, $limit)));
    $st->execute();

    return $st->fetchAll();
}

/** Status pengiriman utk ringkasan — mode aktif, konfigurasi, jumlah per status 30 hari. */
function mail_status(): array
{
    $cfg = mail_config();
    $cfg['pass_set'] = $cfg['pass'] !== '';
    $cfg['pass_env'] = (string)(getenv('MHUTU_SMTP_PASS') ?: '') !== '';
    unset($cfg['pass']);
    $counts = ['sent' => 0, 'spooled' => 0, 'off' => 0, 'failed' => 0];
    foreach (db()->query("SELECT status, COUNT(*) c FROM mail_log WHERE createdAt > '" . date('Y-m-d H:i:s', time() - 30 * 86400) . "' GROUP BY status") as $r) {
        $counts[(string)$r['status']] = (int)$r['c'];
    }

    return ['mode' => mail_mode(), 'lib' => mail_lib_version(), 'config' => $cfg, 'counts' => $counts];
}

/**
 * Kirim email (atau spool/off sesuai mode). Tak pernah melempar pengecualian.
 * $meta: ['relatedType' => 'Receipt', 'relatedId' => 12, 'template' => 'kwitansi', 'attach' => ['/jalur/berkas']].
 *
 * @param array<string, mixed> $meta
 * @return array{ok: bool, status: string, id: int, error: ?string, messageId: ?string, spool: ?string}
 */
function mail_send(string $to, string $subject, string $html, string $text = '', array $meta = []): array
{
    $to = mail_one_line($to);
    $subject = mail_one_line($subject);
    $cfg = mail_config();
    $mode = mail_mode();
    $status = 'failed';
    $error = null;
    $messageId = null;
    $spool = null;
    try {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('alamat email penerima tak valid');
        }
        if ($mode === 'off') {
            $status = 'off';
        } else {
            if (!filter_var((string)$cfg['from'], FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('alamat pengirim belum valid — isi mail_from / email di pengaturan');
            }
            $attach = isset($meta['attach']) && is_array($meta['attach']) ? array_map('strval', $meta['attach']) : [];
            $attachData = isset($meta['attach_data']) && is_array($meta['attach_data']) ? $meta['attach_data'] : [];
            $m = mail_build($to, $subject, $html, $text, $cfg, $attach, $attachData);
            if ($mode === 'spool') {
                $m->preSend(); // validasi + susun MIME, tanpa jaringan
                $messageId = $m->getLastMessageID();
                $spool = mail_spool_write($m->getSentMIMEMessage());
                $status = 'spooled';
            } else {
                $m->send();
                $messageId = $m->getLastMessageID();
                $status = 'sent';
            }
        }
    } catch (PHPMailer\PHPMailer\Exception $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }

    $logId = mail_log_insert($to, $subject, $mode, $status, $error, $messageId, $spool, $meta);
    // Audit trail HANYA utk kegagalan (perlu ditelusuri). Kirim yang berhasil/spool/off dicatat di
    // mail_log saja — entri audit per email sukses akan membanjiri halaman audit dan mendorong
    // kejadian lain keluar dari halaman pertama. Perubahan/pelanggaran pengaturan email tetap diaudit.
    if ($status === 'failed') {
        audit('MAIL_SEND', 'MailLog', $logId, mail_mask_email($to) . ' — ' . mb_substr($subject, 0, 60) . ' — GAGAL: ' . mb_substr((string)$error, 0, 120));
    }

    return [
        'ok' => $status === 'sent' || $status === 'spooled',
        'status' => $status,
        'id' => $logId,
        'error' => $error,
        'messageId' => $messageId,
        'spool' => $spool,
    ];
}

/**
 * @param array<string, mixed> $meta
 */
function mail_log_insert(string $to, string $subject, string $mode, string $status, ?string $error, ?string $messageId, ?string $spool, array $meta = []): int
{
    db()->prepare(
        'INSERT INTO mail_log (publicId, tenantId, toEmail, subject, mode, status, error, messageId, relatedType, relatedId, spoolPath, senderName, senderRole, createdAt)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        public_id(), 1,
        mb_substr($to, 0, 190), mb_substr($subject, 0, 190), $mode, $status,
        $error === null ? null : mb_substr($error, 0, 190), $messageId === null ? null : mb_substr($messageId, 0, 190),
        isset($meta['relatedType']) ? mb_substr((string)$meta['relatedType'], 0, 190) : null,
        isset($meta['relatedId']) && is_numeric($meta['relatedId']) ? (int)$meta['relatedId'] : null,
        $spool === null ? null : mb_substr($spool, 0, 190),
        mb_substr((string)($_SESSION['admin_name'] ?? 'sistem'), 0, 190),
        mb_substr((string)($_SESSION['admin_role'] ?? 'SYSTEM'), 0, 190),
        date('Y-m-d H:i:s'),
    ]);

    return (int)db()->lastInsertId();
}

/* ================= KWITANSI → EMAIL JAMAAH ================= */

/** Penerima kwitansi sebuah booking: email jamaah yang valid (unik). */
function mail_receipt_recipients(int $bookingId): array
{
    $st = db()->prepare(
        'SELECT pl.fullName, pl.email FROM booking_pilgrims bp JOIN pilgrims pl ON pl.id=bp.pilgrimId WHERE bp.bookingId=? ORDER BY bp.id'
    );
    $st->execute([$bookingId]);
    $out = [];
    $seen = [];
    foreach ($st->fetchAll() as $pl) {
        $email = mail_one_line((string)($pl['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seen[strtolower($email)])) {
            continue;
        }
        $seen[strtolower($email)] = true;
        $out[] = ['name' => (string)$pl['fullName'], 'email' => $email];
    }

    return $out;
}

/** Email kwitansi utk semua penerima booking (atau satu bila $onlyEmail). Mengembalikan hasil mail_send() per penerima. */
function mail_receipt_send(int $receiptId, ?string $onlyEmail = null): array
{
    $st = db()->prepare('SELECT r.*, b.code AS bookingCode, p.name AS pkgName FROM receipts r JOIN bookings b ON b.id=r.bookingId JOIN departures d ON d.id=b.departureId JOIN packages p ON p.id=d.packageId WHERE r.id=?');
    $st->execute([$receiptId]);
    $r = $st->fetch();
    if (!$r) {
        return [];
    }
    $results = [];
    $lampiran = pdf_receipt_bytes($receiptId); // null bila FPDF hilang/penyusunan gagal → email tetap terkirim tanpa lampiran
    foreach (mail_receipt_recipients((int)$r['bookingId']) as $to) {
        if ($onlyEmail !== null && strcasecmp($onlyEmail, $to['email']) !== 0) {
            continue;
        }
        $tpl = mail_receipt_template((string)$to['name'], $r);
        $meta = ['relatedType' => 'Receipt', 'relatedId' => $receiptId];
        if ($lampiran !== null) { // v3.6.0: kwitansi PDF dilampirkan (pdf_receipt_bytes tak pernah melempar keluar)
            $meta['attach_data'] = [['name' => pdf_filename('Kwitansi-' . (string)$r['number']), 'data' => $lampiran, 'mime' => 'application/pdf']];
        }
        $results[] = mail_send($to['email'], $tpl['subject'], $tpl['html'], $tpl['text'], $meta);
    }

    return $results;
}

/**
 * Isi email kwitansi. @param array<string, mixed> $r baris receipts (dengan bookingCode, pkgName)
 * @return array{subject: string, html: string, text: string}
 */
function mail_receipt_template(string $recipientName, array $r): array
{
    $amount = money((int)($r['amount'] ?? 0));
    $number = (string)($r['number'] ?? '');
    $when = tanggal_id((string)($r['receivedAt'] ?? ''), true);
    $code = (string)($r['bookingCode'] ?? '');
    $pkg = (string)($r['pkgName'] ?? '');
    $greeting = trim($recipientName) !== '' ? 'Yth. Bapak/Ibu <strong>' . e($recipientName) . '</strong>,' : 'Yth. Bapak/Ibu,';
    $eNumber = e($number);
    $eAmount = e($amount);
    $eCode = e($code);
    $ePkg = e($pkg);
    $eWhen = e($when);
    $body = <<<HTML
<p>{$greeting}</p>
<p>Pembayaran Anda telah kami terima dan tercatat. Berikut rinciannya:</p>
<table role="presentation" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:14px 0;font-size:15px">
  <tr><td style="padding:6px 14px 6px 0;color:#5b5140">Nomor kwitansi</td><td style="padding:6px 0"><strong>{$eNumber}</strong></td></tr>
  <tr><td style="padding:6px 14px 6px 0;color:#5b5140">Jumlah</td><td style="padding:6px 0"><strong>{$eAmount}</strong></td></tr>
  <tr><td style="padding:6px 14px 6px 0;color:#5b5140">Kode booking</td><td style="padding:6px 0">{$eCode}</td></tr>
  <tr><td style="padding:6px 14px 6px 0;color:#5b5140">Paket</td><td style="padding:6px 0">{$ePkg}</td></tr>
  <tr><td style="padding:6px 14px 6px 0;color:#5b5140">Diterima</td><td style="padding:6px 0">{$eWhen}</td></tr>
</table>
<p>Simpan email ini sebagai bukti pembayaran. Untuk pertanyaan, hubungi kami dengan menyebut nomor kwitansi.</p>
HTML;

    return mail_template('Kwitansi ' . $number, $body);
}

/** Email uji (dari halaman pengaturan). */
function mail_test_template(string $site): array
{
    $mode = mail_mode();
    $lib = mail_lib_version();
    $now = tanggal_id(date('Y-m-d H:i:s'), true);

    return mail_template(
        'Uji pengiriman email dari ' . $site,
        '<p>Ini email uji dari panel admin <strong>' . e($site) . '</strong>.</p>'
        . '<p>Waktu kirim: <strong>' . e($now) . '</strong> · mode: <strong>' . e($mode) . '</strong> · PHPMailer ' . e($lib) . '.</p>'
        . '<p>Bila email ini sampai ke kotak masuk Anda, konfigurasi email sudah benar.</p>',
    );
}
