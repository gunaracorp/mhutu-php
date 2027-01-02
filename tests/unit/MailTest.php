<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * app/mail.php — kontrak mail_send(): (1) tak pernah melempar pengecualian, (2) selalu mencatat
 * ke mail_log, (3) injeksi header dinetralkan, (4) spool = berkas MIME utuh tanpa jaringan,
 * (5) mode off hanya mencatat, (6) SMTP gagal → status failed + keterangan.
 * Antrean dialihkan ke direktori sementara lewat env MHUTU_MAIL_SPOOL_DIR; DB uji adalah SQLite
 * sementara milik tests/unit/bootstrap.php — tidak ada pengiriman nyata.
 */
final class MailTest extends TestCase
{
    private string $spool;
    private array $saved = [];

    protected function setUp(): void
    {
        $this->spool = sys_get_temp_dir() . '/mhutu-unit-spool-' . bin2hex(random_bytes(4));
        putenv('MHUTU_MAIL_SPOOL_DIR=' . $this->spool);
        foreach (['mail_mode', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'mail_from', 'mail_from_name'] as $k) {
            $this->saved[$k] = setting($k);
        }
        $this->setMode('spool');
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $k => $v) {
            save_setting($k, $v);
        }
        settings_reset();
        putenv('MHUTU_MAIL_SPOOL_DIR');
        foreach (glob($this->spool . '/*/*.eml') ?: [] as $f) {
            @unlink($f);
        }
        foreach (glob($this->spool . '/*') ?: [] as $d) {
            @rmdir($d);
        }
        @rmdir($this->spool);
    }

    /** setMode <mode> [host] [port] [secure] [user] */
    private function setMode(string $mode, string $host = '', string $port = '', string $secure = 'none', string $user = ''): void
    {
        save_setting('mail_mode', $mode);
        save_setting('smtp_host', $host);
        save_setting('smtp_port', $port);
        save_setting('smtp_secure', $secure);
        save_setting('smtp_user', $user);
        settings_reset();
    }

    /** @return list<string> */
    private function spoolFiles(): array
    {
        $out = [];
        foreach (glob($this->spool . '/*/*.eml') ?: [] as $f) {
            $out[] = $f;
        }

        return $out;
    }

    /** Isi teks polos dari pesan spool (baris CRLF dibuang). */
    private function bodyText(string $emlPath): string
    {
        $m = (string)file_get_contents($emlPath);
        $p = (int)strpos($m, 'Content-Type: text/plain');
        $chunk = substr($m, $p);
        $end = (int)strpos($chunk, "\r\n--");

        return $end > 0 ? substr($chunk, 0, $end) : $chunk;
    }

    public function testSpoolModeWritesMimeAndLogsRow(): void
    {
        $before = (int)db()->query('SELECT COUNT(*) c FROM mail_log')->fetch()['c'];
        $tpl = mail_test_template('MHUTU Uji');
        $r = mail_send('jamaah@contoh.id', 'Kwitansi RCP-1', $tpl['html'], $tpl['text'], ['relatedType' => 'Receipt', 'relatedId' => 7]);
        self::assertTrue($r['ok']);
        self::assertSame('spooled', $r['status']);
        self::assertNull($r['error']);
        self::assertNotEmpty($r['messageId']);
        $files = $this->spoolFiles();
        self::assertCount(1, $files, 'tepat satu .eml ditulis');
        self::assertSame($files[0], $r['spool'], 'jalur spool (penuh, karena di luar akar repo) dilaporkan');
        $mime = (string)file_get_contents($files[0]);
        self::assertStringContainsString('To: jamaah@contoh.id', $mime);
        self::assertStringContainsString('Subject: Kwitansi RCP-1', $mime);
        self::assertStringContainsString('X-Mailer: MHUTU', $mime);
        self::assertStringContainsString('Content-Type: multipart/alternative', $mime, 'teks polos + HTML');
        self::assertSame(1, substr_count($mime, 'Content-Type: text/plain'));
        self::assertSame(1, substr_count($mime, 'Content-Type: text/html'));
        self::assertIsInt($r['id']);
        $row = db()->query('SELECT * FROM mail_log WHERE id=' . $r['id'])->fetch();
        self::assertSame('jamaah@contoh.id', $row['toEmail']);
        self::assertSame('Kwitansi RCP-1', $row['subject']);
        self::assertSame('spool', $row['mode']);
        self::assertSame('spooled', $row['status']);
        self::assertSame('Receipt', $row['relatedType']);
        self::assertSame(7, (int)$row['relatedId']);
        self::assertSame('sistem', $row['senderName'], 'tanpa sesi admin → "sistem"');
        self::assertSame($before + 1, (int)db()->query('SELECT COUNT(*) c FROM mail_log')->fetch()['c']);
        self::assertStringContainsString('Uji pengiriman email dari MHUTU Uji', $this->bodyText($files[0]), 'bagian teks polos ikut disusun (templat uji)');
        self::assertFileExists($this->spool . '/.htaccess', '.htaccess penolak dibuat di folder antrean');
        self::assertSame(0, (int)db()->query("SELECT COUNT(*) c FROM audit_events WHERE subjectType='MailLog' AND subjectId='" . $r['id'] . "'")->fetch()['c'], 'kirim sukses TIDAK masuk audit trail (hanya mail_log)');
    }

    public function testInvalidAddressAndHeaderInjectionAreRejected(): void
    {
        $before = (int)db()->query('SELECT COUNT(*) c FROM mail_log')->fetch()['c'];
        $r = mail_send("victim@contoh.id\r\nBcc: x@y.z", 'subjek', '<p>halo</p>');
        self::assertFalse($r['ok']);
        self::assertSame('failed', $r['status']);
        self::assertSame('alamat email penerima tak valid', $r['error']);
        self::assertIsInt($r['id'], 'percobaan yang gagal pun tercatat');
        self::assertSame($before + 1, (int)db()->query('SELECT COUNT(*) c FROM mail_log')->fetch()['c']);
        self::assertSame('victim@contoh.id Bcc: x@y.z', db()->query('SELECT toEmail FROM mail_log WHERE id=' . $r['id'])->fetchColumn(), 'CR/LF dilipat jadi spasi');
        self::assertCount(0, $this->spoolFiles(), 'tak ada keluaran');
        self::assertSame('baris1 baris2 Tab', mail_one_line("baris1\r\nbaris2\tTab"), 'CR/LF/tab dilipat jadi spasi, satu baris');
    }

    public function testSubjectHeaderInjectionIsNeutralized(): void
    {
        $r = mail_send('aman@contoh.id', "Laporan\r\nBcc: menyusup@contoh.id\r\nX-Evil: 1", '<p>isi</p>');
        self::assertSame('spooled', $r['status'], 'alamat sah tetap dikirim');
        $mime = (string)file_get_contents($this->spoolFiles()[0]);
        $header = substr($mime, 0, (int)strpos($mime, "\r\n\r\n"));
        self::assertSame(0, preg_match('/^(Bcc|X-Evil):/mi', $header), 'tak ada header menyusup');
        $lines = array_values(array_filter(explode("\r\n", $header), static fn(string $l): bool => str_starts_with($l, 'Subject:')));
        self::assertCount(1, $lines, 'subjek tepat satu baris header');
        self::assertStringContainsString('Laporan Bcc: menyusup@contoh.id X-Evil: 1', $lines[0], 'injeksi jadi teks subjek biasa');
    }

    public function testOffModeRecordsOnly(): void
    {
        $this->setMode('off');
        $r = mail_send('siapapun@contoh.id', 'subjek', '<p>halo</p>');
        self::assertFalse($r['ok'], 'off bukan "terkirim"');
        self::assertSame('off', $r['status']);
        self::assertSame('off', db()->query('SELECT status FROM mail_log WHERE id=' . $r['id'])->fetchColumn());
        self::assertCount(0, $this->spoolFiles());
    }

    public function testSmtpFailureIsReportedNotThrown(): void
    {
        $this->setMode('smtp', '127.0.0.1', '2526', 'none');
        $r = mail_send('penerima@contoh.id', 'subjek', '<p>halo</p>');
        self::assertFalse($r['ok']);
        self::assertSame('failed', $r['status']);
        self::assertStringContainsString('Could not connect to SMTP host', (string)$r['error']);
        self::assertSame('failed', db()->query('SELECT status FROM mail_log WHERE id=' . $r['id'])->fetchColumn());
        self::assertSame('smtp', db()->query('SELECT mode FROM mail_log WHERE id=' . $r['id'])->fetchColumn());
        self::assertCount(0, $this->spoolFiles(), 'mode smtp gagal TIDAK diam-diam jatuh ke spool');
        $audit = db()->query("SELECT summary FROM audit_events WHERE actionCode='MAIL_SEND' AND subjectType='MailLog' AND subjectId='" . $r['id'] . "'")->fetchColumn();
        self::assertIsString($audit, 'kegagalan kirim tercatat di audit trail');
        self::assertStringContainsString('pe***@contoh.id', $audit, 'alamat tersamar di audit');
        self::assertStringContainsString('GAGAL', $audit);
        self::assertStringNotContainsString('penerima@contoh.id', $audit, 'alamat utuh tak masuk audit');
    }

    public function testSmtpModeWithoutHostFallsBackToSpool(): void
    {
        $this->setMode('smtp', '', '', 'tls');
        self::assertSame('spool', mail_mode(), 'smtp tanpa host → spool (tak pernah kirim ke sembarang tujuan)');
        $this->setMode('smtp', '127.0.0.1', '2526', 'tls');
        self::assertSame('smtp', mail_mode());
        $this->setMode('spool');
        self::assertSame('spool', mail_mode());
        save_setting('mail_mode', 'aneh');
        settings_reset();
        self::assertSame('spool', mail_mode(), 'nilai tak dikenal → spool');
    }

    public function testConfigEnvOverridesAndStatusHidesPassword(): void
    {
        $this->setMode('smtp', 'smtp.contoh.id', '465', 'ssl', 'akun');
        $c = mail_config();
        self::assertSame('smtp.contoh.id', $c['host']);
        self::assertSame(465, $c['port']);
        self::assertSame('ssl', $c['secure']);
        self::assertSame(true, isset($c['pass']), 'sandinya dibaca dari setting');
        putenv('MHUTU_SMTP_HOST=env-host.contoh.id');
        putenv('MHUTU_SMTP_PORT=2525');
        putenv('MHUTU_SMTP_SECURE=none');
        putenv('MHUTU_SMTP_PASS=Sandi-Dari-Env');
        try {
            $c = mail_config();
            self::assertSame('env-host.contoh.id', $c['host'], 'env menang atas setting');
            self::assertSame(2525, $c['port']);
            self::assertSame('none', $c['secure']);
            self::assertSame('Sandi-Dari-Env', $c['pass']);
            $s = mail_status();
            self::assertArrayNotHasKey('pass', $s['config'], 'mail_status() tak boleh mengekspos sandi');
            self::assertTrue($s['config']['pass_env']);
            self::assertSame('7.5.3', $s['lib']);
        } finally {
            putenv('MHUTU_SMTP_HOST');
            putenv('MHUTU_SMTP_PORT');
            putenv('MHUTU_SMTP_SECURE');
            putenv('MHUTU_SMTP_PASS');
        }
        // port kosong → bawaan menurut keamanan; mail_from kosong → kontak situs
        $this->setMode('spool', 'x', '', 'tls');
        self::assertSame(587, mail_config()['port'], 'STARTTLS → 587');
        $this->setMode('spool', 'x', '', 'ssl');
        self::assertSame(465, mail_config()['port'], 'SMTPS → 465');
        $this->setMode('spool', 'x', '', 'none');
        self::assertSame(25, mail_config()['port'], 'tanpa enkripsi → 25');
        $this->setMode('spool');
        $c = mail_config();
        self::assertSame('halo@mhutu.web.id', $c['from'], 'mail_from kosong → kontak situs');
        self::assertSame('MHUTU', $c['fromName'], 'mail_from_name kosong → nama situs');
    }

    public function testTemplateEscapesHtmlAndBuildsText(): void
    {
        $t = mail_template('Judul <b>tebal</b> & "kutip"', '<p>Satu</p><ul><li>Dua</li></ul><p>Tiga &amp; empat</p>');
        self::assertSame('Judul <b>tebal</b> & "kutip"', $t['subject'], 'subjek mentah (PHPMailer yang meng-encode header)');
        self::assertStringContainsString('Judul &lt;b&gt;tebal&lt;/b&gt; &amp; &quot;kutip&quot;', $t['html'], 'judul di-escape');
        self::assertStringNotContainsString('Judul <b>tebal</b>', $t['html']);
        self::assertStringContainsString('<p>Satu</p><ul><li>Dua</li></ul>', $t['html'], 'isi HTML dari kode aplikasi (sudah di-escape pengirimnya)');
        self::assertStringContainsString("Satu\nDua\nTiga & empat", $t['text'] ?? '', 'teks polos tersusun dari HTML (entitas diterjemahkan)');
        self::assertStringContainsString('Tiga & empat', $t['text']);
        self::assertSame("a\n\nb\n\nc", mail_text_fallback("<p>a</p>\r\n<p>b</p>\n\n\n<p>c</p>"), 'CR/LF dan baris kosong berlebih dirapikan jadi satu baris kosong');
        self::assertSame('a b c', mail_text_fallback('<table><tr><td>a</td><td>b</td><td>c</td></table>'), 'sel tabel dipisah spasi, bukan dilekatkan');
    }

    public function testReceiptRecipientsDedupeValidateAndCountOnce(): void
    {
        $now = date('Y-m-d H:i:s');
        db()->exec('DELETE FROM booking_pilgrims');
        db()->exec('DELETE FROM pilgrims');
        $st = db()->prepare('INSERT INTO pilgrims (publicId, tenantId, fullName, email, recordStatus, createdAt, updatedAt) VALUES (?,?,?,?,?,?,?)');
        $ids = [];
        foreach ([['A', 'a@contoh.id'], ['B', 'A@contoh.id'], /* sama, beda kapital → dihitung sekali */ ['C', ''], ['D', 'bukan email']] as [$name, $email]) {
            $st->execute(['pl_' . $name, 1, $name, $email, 'active', $now, $now]);
            $ids[$name] = (int)db()->lastInsertId(); // id TIDAK mulai dari 1: tabel dipakai uji lain — jangan dianggap
        }
        $bp = db()->prepare('INSERT INTO booking_pilgrims (bookingId, pilgrimId, passengerType, priceAmount, status) VALUES (?,?,?,?,?)');
        foreach ([1 => ['A', 'B', 'C', 'D'], 2 => ['A']] as $booking => $names) {
            foreach ($names as $n) {
                $bp->execute([$booking, $ids[$n], 'dewasa', 0, 'active']);
            }
        }
        $r = mail_receipt_recipients(1);
        self::assertCount(1, $r);
        self::assertSame('a@contoh.id', $r[0]['email']);
        self::assertSame('A', $r[0]['name']);
        self::assertCount(1, mail_receipt_recipients(2), 'booking lain tak ikut');
        self::assertCount(0, mail_receipt_recipients(999));
        self::assertSame([], mail_receipt_send(999), 'kwitansi tak ada → kosong, tanpa error');
        self::assertSame('ju***@contoh.id', mail_mask_email('jumat@contoh.id'));
        self::assertSame('ab***', mail_mask_email('abc'), 'tanpa domain');
    }

    public function testMaskEmailNeverKeepsWholeLocalPart(): void
    {
        self::assertStringNotContainsString('rahasia', mail_mask_email('rahasia@contoh.id'));
        self::assertSame(1, preg_match('/^[^@]{1,2}\*\*\*@d\.id$/', mail_mask_email('x@d.id')));
    }
}
