<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Dokumen PDF resmi (app/pdf.php, FPDF di-vendor): faktur & kwitansi tersusun jadi PDF sah yang berisi
 * data benar, teks dari database disanitasi (tanpa karakter kendali, dibatasi CP1252), nama berkas aman,
 * terbilang benar, kwitansi membawa gambar QR, email kwitansi membawa lampiran PDF, berkas sementara
 * dibersihkan, dan id tak dikenal → null tanpa melempar. Validitas pembaca umum (qpdf/pdftotext)
 * diperiksa tests/test-pdf-e2e.sh bila alatnya ada.
 */
final class PdfTest extends TestCase
{
    private string $spool;
    private array $saved = [];
    private string $suffix;

    protected function setUp(): void
    {
        $this->suffix = bin2hex(random_bytes(3));
        $this->spool = sys_get_temp_dir() . '/mhutu-unit-spool-' . $this->suffix;
        putenv('MHUTU_MAIL_SPOOL_DIR=' . $this->spool);
        foreach (['mail_mode', 'mail_from', 'mail_from_name'] as $k) {
            $this->saved[$k] = setting($k);
        }
        save_setting('mail_mode', 'spool');
        save_setting('mail_from', 'pt@mhutu.test');
        settings_reset();
        $this->clean();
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
        $this->clean();
    }

    private function clean(): void
    {
        db()->exec("DELETE FROM allocations WHERE receiptId IN (SELECT id FROM receipts WHERE publicId LIKE 'pdftest_%')");
        db()->exec("DELETE FROM invoice_lines WHERE invoiceId IN (SELECT id FROM invoices WHERE publicId LIKE 'pdftest_%')");
        db()->exec("DELETE FROM booking_pilgrims WHERE bookingId IN (SELECT id FROM bookings WHERE publicId LIKE 'pdftest_%') OR pilgrimId IN (SELECT id FROM pilgrims WHERE publicId LIKE 'pdftest_%')");
        foreach (['receipts', 'invoices', 'bookings', 'pilgrims'] as $t) {
            db()->exec("DELETE FROM $t WHERE publicId LIKE 'pdftest_%'");
        }
    }

    private function booking(string $code, int $net = 1_000_000): int
    {
        $code .= '-' . $this->suffix;
        db()->prepare('INSERT INTO bookings (publicId, tenantId, code, departureId, status, currency, grossAmount, discountAmount, netAmount, createdAt, updatedAt) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute(['pdftest_bk_' . $this->suffix . '_' . $code, 1, $code, 1, 'confirmed', 'IDR', $net, 0, $net, '2027-01-02 09:00:00', '2027-01-02 09:00:00']);

        return (int)db()->query("SELECT id FROM bookings WHERE code='" . $code . "'")->fetchColumn();
    }

    /** @return array<string, mixed> */
    private function invoice(int $bookingId, string $status = 'issued', int $lines = 1): array
    {
        $number = 'INV-PDFTEST-' . $this->suffix;
        db()->prepare('INSERT INTO invoices (publicId, tenantId, bookingId, number, status, currency, subtotalAmount, taxAmount, discountAmount, totalAmount, dueAt, issuedAt, createdAt, updatedAt) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute(['pdftest_inv_' . $this->suffix, 1, $bookingId, $number, $status, 'IDR', 3 * $lines, 0, 1, 3 * $lines - 1, '2027-02-01', '2027-01-02', '2027-01-02', '2027-01-02']);
        $invId = (int)db()->query("SELECT id FROM invoices WHERE number='" . $number . "'")->fetchColumn();
        $st = db()->prepare('INSERT INTO invoice_lines (invoiceId, lineNo, description, quantity, unitPriceAmount, lineTotalAmount) VALUES (?,?,?,?,?,?)');
        for ($i = 1; $i <= $lines; $i++) {
            $st->execute([$invId, $i, 'Baris uji ' . $i . ' — paket', 1, 3, 3]);
        }

        return ['id' => $invId, 'number' => $number];
    }

    private function pilgrim(string $name, string $email = ''): int
    {
        db()->prepare('INSERT INTO pilgrims (publicId, tenantId, fullName, email, recordStatus, createdAt, updatedAt) VALUES (?,?,?,?,?,?,?)')
            ->execute(['pdftest_pl_' . bin2hex(random_bytes(4)), 1, $name, $email, 'aktif', '2027-01-02 09:00:00', '2027-01-02 09:00:00']);

        return (int)db()->lastInsertId();
    }

    private function receipt(int $bookingId, string $status = 'reconciled', int $amount = 1_250_000): int
    {
        $number = 'RCP-PDFTEST-' . $this->suffix;
        db()->prepare('INSERT INTO receipts (publicId, tenantId, bookingId, number, channel, providerRef, amount, currency, receivedAt, verificationStatus) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute(['pdftest_rc_' . $this->suffix, 1, $bookingId, $number, 'transfer_bca', 'REF-PDF', $amount, 'IDR', '2027-01-02 10:30:00', $status]);

        return (int)db()->query("SELECT id FROM receipts WHERE number='" . $number . "'")->fetchColumn();
    }

    private static function assertPdfSah(string $pdf, int $halaman = 1): void
    {
        self::assertStringStartsWith('%PDF-1.', $pdf, 'kepala PDF');
        self::assertStringEndsWith('%%EOF', trim($pdf), 'ekor PDF');
        self::assertSame(1, preg_match_all('~/Type /Pages\b~', $pdf), 'satu katalog halaman');
        self::assertSame($halaman, preg_match_all('~/Type /Page\n~', $pdf), 'jumlah objek halaman');
        self::assertStringContainsString('/Count ' . $halaman . "\n", $pdf);
        self::assertStringContainsString('/BaseFont /Helvetica', $pdf, 'font inti Helvetica');
        self::assertStringContainsString('/WinAnsiEncoding', $pdf);
    }

    public function testFakturPdfSahDanBerisiData(): void
    {
        $inv = $this->invoice($this->booking('B-PDFTEST-A'), 'issued', 2);
        $pdf = pdf_invoice_bytes((int)$inv['id']);
        self::assertIsString($pdf);
        $pdf = (string)$pdf;
        self::assertPdfSah($pdf);
        self::assertStringContainsString($inv['number'], $pdf, 'nomor faktur');
        self::assertStringContainsString('FAKTUR \(INVOICE\)', $pdf, 'judul (kurung di-escape FPDF)');
        self::assertStringContainsString('(Rp 6)', $pdf, 'total (3 × 2 baris − diskon 1)');
        self::assertStringContainsString('Diterbitkan ' . "\x97" . ' belum dibayar', $pdf, 'status + "—" sebagai CP1252 0x97');
        self::assertStringContainsString('Baris uji 1 ' . "\x97" . ' paket', $pdf, 'deskripsi baris');
        self::assertStringContainsString('B-PDFTEST-A-' . $this->suffix, $pdf, 'kode booking');
        self::assertStringContainsString('Halaman 1 / 1', $pdf, 'nomor halaman (alias {nb} terisi)');
        self::assertStringContainsString('Pembayaran via transfer diverifikasi sistem rekonsiliasi MHUTU', $pdf, 'catatan kaki (badan usaha menyusul, dibungkus MultiCell)');
    }

    public function testDaftarItemPanjangMenambahHalaman(): void
    {
        $inv = $this->invoice($this->booking('B-PDFTEST-B'), 'issued', 50); // 50 baris = 2 × 25 baris per halaman
        $pdf = pdf_invoice_bytes((int)$inv['id']);
        self::assertIsString($pdf);
        self::assertPdfSah((string)$pdf, 2);
        self::assertSame(1, substr_count((string)$pdf, 'FAKTUR \(INVOICE\)'), 'judul hanya di halaman 1 (kepala "FAKTUR" berulang tiap halaman, judul lengkap tidak)');
        self::assertStringContainsString('Halaman 2 / 2', (string)$pdf);
    }

    public function testKwitansiPdfDenganQrDanTerbilang(): void
    {
        $b = $this->booking('B-PDFTEST-C');
        $pl = $this->pilgrim('Ahmad Uji');
        db()->prepare('INSERT INTO booking_pilgrims (bookingId, pilgrimId, passengerType, priceAmount, status) VALUES (?,?,?,?,?)')->execute([$b, $pl, 'adult', 1000, 'aktif']);
        $rid = $this->receipt($b, 'reconciled', 1_250_000);
        $pdf = pdf_receipt_bytes($rid);
        self::assertIsString($pdf);
        $pdf = (string)$pdf;
        self::assertPdfSah($pdf);
        self::assertStringContainsString('KWITANSI PEMBAYARAN', $pdf);
        self::assertSame(1, preg_match_all('~/Subtype /Image\b~', $pdf), 'satu gambar: kode QR');
        self::assertStringContainsString('Terbilang: satu juta dua ratus lima puluh ribu rupiah.', $pdf);
        self::assertStringContainsString('(Rp 1.250.000)', $pdf);
        self::assertStringContainsString('Ahmad Uji', $pdf, 'nama jamaah');
        self::assertStringContainsString('Terkonsiliasi', $pdf);
        self::assertStringContainsString('Transfer BCA / REF-PDF', $pdf, 'kanal + referensi');
        self::assertStringNotContainsString('BELUM SAH', $pdf, 'kwitansi terkonsiliasi sah');
        self::assertSame([], glob(sys_get_temp_dir() . '/mhutu-pdf-*') ?: [], 'berkas temp QR dibersihkan');
    }

    public function testKwitansiBelumTervalidasiDitandaiBelumSah(): void
    {
        $rid = $this->receipt($this->booking('B-PDFTEST-D'), 'pending_reconciliation', 500_000);
        $pdf = (string)pdf_receipt_bytes($rid);
        self::assertStringContainsString('KWITANSI INI BELUM SAH sebagai bukti pelunasan.', $pdf);
        self::assertStringContainsString('Menunggu rekonsiliasi', $pdf);
        self::assertStringContainsString('Terbilang: lima ratus ribu rupiah.', $pdf);
    }

    public function testTeksDisanitasiUntukBadanPdf(): void
    {
        self::assertSame('abcd', pdf_text("ab\x00\x01\x1b\x7Fcd"), 'karakter kendali dibuang');
        self::assertSame('a    b', pdf_text("a\tb"), 'tab → 4 spasi');
        self::assertSame("x\ny", pdf_text("x\r\ny"), 'CRLF → LF');
        self::assertSame('x' . "\x97" . 'y' . "\x96" . 'z', pdf_text('x—y–z'), '— dan – → CP1252');
        self::assertSame(' ', pdf_text('عربي حج'), 'aksara non-Latin dibuang (font inti tak punya glyph), ASCII tetap');
        self::assertSame('  <>{}~', pdf_text('عربي حج <>{}~'), 'aksara non-Latin dibuang, ASCII & spasi tetap');
        self::assertSame('ab??cd', pdf_text("ab\xFF\xFEcd"), 'byte UTF-8 tak valid diganti "?" (mb_scrub), sisanya utuh');
        self::assertSame('', pdf_text(null), 'null → kosong');
        self::assertSame('', pdf_text(''), 'kosong → kosong');
    }

    public function testNamaBerkasAman(): void
    {
        self::assertSame('Faktur_INV_2026_0001.pdf', pdf_filename('Faktur/INV 2026:0001'));
        self::assertSame('Kwitansi_RCP-2027-0001.pdf', pdf_filename('Kwitansi RCP-2027-0001'));
        self::assertSame('dokumen.pdf', pdf_filename(''), 'kosong → nama cadangan');
        self::assertSame('dokumen.pdf', pdf_filename('../../../'));
        foreach (['a/b\\c', "x\"y'z", 'nama dengan spasi', 'Ünïcödé — nama.pdf', str_repeat('x', 200)] as $kasus) {
            $f = pdf_filename($kasus);
            self::assertStringEndsWith('.pdf', $f, $kasus);
            self::assertSame(0, preg_match('~[/\\\\\"\'\x00-\x1F]~', $f), 'tanpa pemisah jalur/kutip/kendali: ' . $f);
            self::assertSame(1, preg_match('~^[A-Za-z0-9._-]+\.pdf$~', $f), 'hanya ASCII aman: ' . $f);
            self::assertLessThanOrEqual(85, strlen($f), 'panjang dibatasi');
        }
        self::assertSame('cari_mhutu.pdf', pdf_filename('../cari/mhutu'), 'titik-titik di awal dibuang');
    }

    public function testTerbilang(): void
    {
        $harap = [
            0 => 'nol', 5 => 'lima', 10 => 'sepuluh', 11 => 'sebelas', 12 => 'dua belas', 20 => 'dua puluh', 21 => 'dua puluh satu',
            100 => 'seratus', 101 => 'seratus satu', 112 => 'seratus dua belas', 999 => 'sembilan ratus sembilan puluh sembilan',
            1000 => 'seribu', 1001 => 'seribu satu', 11000 => 'sebelas ribu', 2100 => 'dua ribu seratus',
            100_000 => 'seratus ribu', 125_000 => 'seratus dua puluh lima ribu', 1_250_000 => 'satu juta dua ratus lima puluh ribu',
            1_000_000 => 'satu juta', 1_500_000_000 => 'satu miliar lima ratus juta', 2_000_000_000_000 => 'dua triliun',
        ];
        foreach ($harap as $n => $kata) {
            self::assertSame($kata, pdf_terbilang((int)$n), (string)$n);
        }
        self::assertSame('minus lima', pdf_terbilang(-5));
    }

    public function testLabelStatusBahkanIndonesia(): void
    {
        self::assertSame('LUNAS', pdf_label('invoice', 'paid'));
        self::assertSame('Dibayar sebagian', pdf_label('invoice', 'partially_paid'));
        self::assertSame('Virtual account Mandiri', pdf_label('channel', 'va_mandiri'));
        self::assertSame('status_aneh', pdf_label('invoice', 'status_aneh'), 'tak dikenal → apa adanya');
        self::assertSame('Kanal Baru', pdf_label('channel', 'kanal_baru'), 'kanal tak dikenal → nama humanis');
        self::assertSame('x', pdf_label('jenis-aneh', 'x'), 'jenis tak dikenal → status apa adanya');
    }

    public function testIdTakDikenalNullDanTakMemicuPencatatanGalat(): void
    {
        self::assertNull(pdf_invoice_bytes(999_999_999));
        self::assertNull(pdf_receipt_bytes(999_999_999));
        self::assertSame([], glob(sys_get_temp_dir() . '/mhutu-pdf-*') ?: []);
    }

    public function testEmailKwitansiMembawaLampiranPdf(): void
    {
        $b = $this->booking('B-PDFTEST-E');
        $pl = $this->pilgrim('Siti Uji', 'siti.pdf@example.test');
        db()->prepare('INSERT INTO booking_pilgrims (bookingId, pilgrimId, passengerType, priceAmount, status) VALUES (?,?,?,?,?)')->execute([$b, $pl, 'adult', 1000, 'aktif']);
        $rid = $this->receipt($b);
        $hasil = mail_receipt_send($rid);
        self::assertCount(1, $hasil);
        self::assertTrue($hasil[0]['ok']);
        self::assertSame('spooled', $hasil[0]['status']);
        $eml = (string)file_get_contents((string)($hasil[0]['spool'] ?? ''));
        self::assertStringContainsString('Kwitansi ' . 'RCP-PDFTEST-' . $this->suffix, $eml, 'subjek');
        self::assertStringContainsString('Content-Type: application/pdf;', $eml, 'bagian PDF');
        self::assertSame(1, preg_match_all('~Content-Disposition: attachment~', $eml), 'satu lampiran');
        self::assertSame(1, preg_match('~Content-Disposition: attachment; filename="?Kwitansi-RCP-PDFTEST-' . $this->suffix . '\.pdf"?~', $eml), 'nama lampiran');
        self::assertSame(1, preg_match_all('~Content-Type: multipart/mixed~', $eml), 'HTML + lampiran → multipart/mixed');
        // isi lampiran didekodekan base64 → PDF utuh, identik dengan unduhan langsung
        self::assertSame(1, preg_match('~Content-Type: application/pdf;.*?\r?\n\r?\n(.+?)\r?\n--~s', $eml, $m), 'badan base64 lampiran');
        $pdf = (string)base64_decode((string)preg_replace('~\s~', '', $m[1]));
        self::assertStringStartsWith('%PDF-1.', $pdf, 'lampiran didekodekan jadi PDF');
        self::assertStringEndsWith('%%EOF', trim($pdf));
        self::assertSame(strlen($pdf), strlen((string)pdf_receipt_bytes($rid)), 'ukuran sama dengan unduhan langsung');
    }

    public function testEmailKwitansiTetapTerkirimTanpaLampiranBilaRusak(): void
    {
        // lampiran cacat dilewati mail_build: email tetap terkirim tanpa lampiran
        $b = $this->booking('B-PDFTEST-F');
        $pl = $this->pilgrim('Tanpa Lampiran', 'tanpa.pdf@example.test');
        db()->prepare('INSERT INTO booking_pilgrims (bookingId, pilgrimId, passengerType, priceAmount, status) VALUES (?,?,?,?,?)')->execute([$b, $pl, 'adult', 1000, 'aktif']);
        $hasil = mail_send('x@example.test', 'Subjek', '<p>Isi</p>', '', ['attach_data' => [['name' => 'rusak.pdf', 'data' => ''], ['nama' => 1], 'bukan-array', ['name' => 'ok.txt', 'data' => 'halo', 'mime' => 'text/plain']]]);
        self::assertTrue($hasil['ok']);
        $eml = (string)file_get_contents((string)($hasil['spool'] ?? ''));
        self::assertSame(1, preg_match_all('~Content-Disposition: attachment~', $eml), 'hanya butir lampiran valid yang ikut');
        self::assertSame(1, preg_match('~Content-Disposition: attachment; filename=?ok\.txt"?~', $eml), 'hanya lampiran valid yang ikut');
        self::assertStringNotContainsString('application/pdf', $eml);
    }
}
