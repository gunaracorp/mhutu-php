<?php
/**
 * MHUTU — Dokumen PDF resmi (v3.6.0, langkah 7)
 * ══════════════════════════════════════════════════════════════════════════�
 * FPDF 1.9.0 di-vendor di app/lib/fpdf (tanpa Composer; berkas tak diubah, hash blob Git
 * tercatat di SHA256SUMS.json, diperiksa CI). Faktur (invoice) dan kwitansi pembayaran sebagai
 * PDF baku — untuk arsip, cetak, dan lampiran email kwitansi (app/mail.php).
 *
 * - Teks dari database → pdf_text(): tab → spasi, karakter kendali dibuang (pencegahan "injeksi"
 *   ke struktur PDF), lalu dibatasi ke CP1252 (font inti Helvetica/WinAnsi). Metadata: UTF-8.
 * - Kwitansi memuat kode QR (app/qrcode.php, murni PHP): nomor, jumlah, waktu, status.
 * - Berkas temp QR dicatat pdf_tmp() dan dihapus pdf_render() apa pun hasilnya.
 * - Tanpa FPDF / kegagalan penyusunan → null; panel tetap menampilkan halaman HTML.
 */

/** Muat pustaka FPDF sekali. */
function pdf_lib_load(): void
{
    if (!class_exists('FPDF', false)) {
        require_once __DIR__ . '/lib/fpdf/fpdf.php';
    }
}

/**
 * Teks aman untuk badan PDF (font inti, WinAnsi/CP1252): tab → spasi, karakter kendali dibuang,
 * byte UTF-8 tak valid diganti "?" (mb_scrub), karakter di luar CP1252 dibuang (aksara non-Latin tak punya glyph).
 */
function pdf_text(?string $s): string
{
    $s = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], (string)$s);
    $s = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', mb_scrub($s, 'UTF-8')); // kendali, kecuali \n
    // tanpa //TRANSLIT: hasil deterministik di semua platform — karakter CP1252 (— – " " … €) tetap, lainnya dibuang
    $t = @iconv('UTF-8', 'CP1252//IGNORE', $s);

    return $t === false ? '' : strtr($t, ["\xA0" => ' ']);
}

/** Nama berkas unduhan: ASCII, tanpa pemisah jalur, diakhiri .pdf */
function pdf_filename(string $name): string
{
    $name = trim((string)preg_replace('~_+~', '_', (string)preg_replace('~[^A-Za-z0-9._-]+~', '_', $name)), '._-');

    return ($name === '' ? 'dokumen' : substr($name, 0, 80)) . '.pdf';
}

/** Label status dokumen keuangan dalam bahasa Indonesia */
function pdf_label(string $kind, string $status): string
{
    $tabel = [
        'invoice' => ['issued' => 'Diterbitkan — belum dibayar', 'partially_paid' => 'Dibayar sebagian', 'paid' => 'LUNAS', 'void' => 'Dibatalkan', 'cancelled' => 'Dibatalkan'],
        'receipt' => ['reconciled' => 'Terkonsiliasi', 'pending_reconciliation' => 'Menunggu rekonsiliasi', 'exception' => 'Pengecualian — perlu ditinjau', 'reversed' => 'DIBATALKAN (storno)'],
        'channel' => ['transfer_bca' => 'Transfer BCA', 'va_mandiri' => 'Virtual account Mandiri', 'tunai' => 'Tunai', 'gateway' => 'Gerbang pembayaran'],
    ];
    if (isset($tabel[$kind][$status])) {
        return $tabel[$kind][$status];
    }

    return $kind === 'channel' ? ucwords(str_replace('_', ' ', $status), ' ') : $status;
}

/** Bilangan bulat → kata bahasa Indonesia (kwitansi "terbilang"); 0 → "nol", negatif → "minus …" */
function pdf_terbilang(int $n): string
{
    $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    $tiga = static function (int $x) use (&$tiga, $satuan): string { // 0–999
        if ($x < 12) {
            return $satuan[$x];
        }
        if ($x < 20) {
            return $tiga($x - 10) . ' belas';
        }
        if ($x < 100) {
            return $tiga((int)($x / 10)) . ' puluh' . ($x % 10 > 0 ? ' ' . $tiga($x % 10) : '');
        }
        if ($x < 200) {
            return 'seratus' . ($x % 100 > 0 ? ' ' . $tiga($x % 100) : '');
        }

        return $tiga((int)($x / 100)) . ' ratus' . ($x % 100 > 0 ? ' ' . $tiga($x % 100) : '');
    };
    if ($n < 0) {
        return 'minus ' . pdf_terbilang(-$n);
    }
    if ($n === 0) {
        return 'nol';
    }
    $out = '';
    foreach ([1_000_000_000_000 => 'triliun', 1_000_000_000 => 'miliar', 1_000_000 => 'juta', 1000 => 'ribu'] as $bagi => $nama) {
        $part = (int)($n / $bagi);
        $n %= $bagi;
        if ($part === 0) {
            continue;
        }
        $out .= ($bagi === 1000 && $part === 1 ? 'seribu' : $tiga($part) . ' ' . $nama) . ' '; // "seribu", bukan "satu ribu"; "satu juta", bukan "sejuta"
    }

    return trim($out . ($n > 0 ? $tiga($n) : ''));
}

/** Berkas sementara milik proses pembuatan PDF (QR) — dibersihkan pdf_render() */
function pdf_tmp(string $content): string
{
    $f = (string)tempnam(sys_get_temp_dir(), 'mhutu-pdf-');
    file_put_contents($f, $content);
    $GLOBALS['__pdf_tmp'] = array_merge($GLOBALS['__pdf_tmp'] ?? [], [$f]);

    return $f;
}

/** Dokumen MHUTU: kop, kaki, warna, dan susunan teks bergaya MHUTU */
pdf_lib_load(); // kelas turunan FPDF hanya bisa dideklarasikan setelah induknya dimuat
final class MhutuPdf extends FPDF
{
    public const NAVY = [29, 58, 91];
    public const GOLD = [201, 162, 39];
    public const INK = [26, 20, 16];
    public const SOFT = [91, 81, 64];
    public const GARIS = [232, 226, 210];
    public const HIJAU = [30, 126, 70];
    public const MERAH = [179, 38, 30];
    private string $docTitle;

    public function __construct(string $judul, string $docTitle)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->docTitle = pdf_text($docTitle);
        $this->SetTitle($judul, true); // metadata disimpan FPDF sebagai UTF-16BE
        $this->SetAuthor((string)setting('site_name'), true);
        $this->SetCreator('MHUTU v' . MHUTU_VERSION, true);
        $this->SetDisplayMode('fullwidth');
        $this->SetCompression(false); // dokumen 1–2 halaman: aliran teks tanpa zlib → teks bisa diperiksa langsung (uji) & hasil deterministik
        $this->SetAutoPageBreak(true, 28);
        $this->AliasNbPages();
        $this->SetMargins(18, 34, 18);
    }

    public function Header(): void
    {
        $this->SetDrawColor(...self::GOLD);
        $this->SetLineWidth(0.8);
        $this->Line(18, 16, 192, 16);
        $this->SetFont('Helvetica', 'B', 16);
        $this->warna(self::NAVY);
        $this->SetXY(18, 19);
        $this->Cell(100, 7, pdf_text((string)setting('site_name')), 0, 0, 'L');
        $this->SetFont('Helvetica', 'B', 9);
        $this->warna(self::GOLD);
        $this->SetXY(118, 20.5);
        $this->Cell(74, 6, $this->docTitle, 0, 0, 'R');
        $this->SetFont('Helvetica', '', 8);
        $this->soft();
        $this->SetXY(18, 27);
        $baris = array_filter([(string)setting('site_long'), (string)setting('address'), (string)setting('phone'), (string)setting('email')], static fn(string $v): bool => trim($v) !== '');
        $this->Cell(174, 5, pdf_text(implode(' · ', $baris)), 0, 0, 'L');
    }

    public function Footer(): void
    {
        $this->SetDrawColor(...self::GARIS);
        $this->SetLineWidth(0.3);
        $this->Line(18, 276, 192, 276);
        $this->SetFont('Helvetica', '', 7.5);
        $this->soft();
        $this->SetY(279);
        $this->Cell(140, 5, pdf_text('Dokumen resmi dihasilkan MHUTU v' . MHUTU_VERSION . ' pada ' . date('d-m-Y H:i') . ' WIB'), 0, 0, 'L');
        $this->Cell(34, 5, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
    }

    public function warna(array $rgb): void
    {
        $this->SetTextColor((int)$rgb[0], (int)$rgb[1], (int)$rgb[2]);
    }

    public function ink(): void
    {
        $this->warna(self::INK);
    }

    public function soft(): void
    {
        $this->warna(self::SOFT);
    }

    /** Pasangan label–nilai (label lebar tetap 40mm); nilai dipotong bila melebihi kolom */
    public function pasang(float $x, float $y, string $label, string $nilai, float $w = 80, float $labelW = 40): void
    {
        $this->SetFont('Helvetica', '', 8.5);
        $this->soft();
        $this->SetXY($x, $y);
        $this->Cell($labelW, 5, $this->potong($label, $labelW - 1, '', 8.5), 0, 0, 'L');
        $this->SetFont('Helvetica', 'B', 9);
        $this->ink();
        $this->SetXY($x + $labelW, $y);
        $this->Cell($w - $labelW, 5, $this->potong($nilai, $w - $labelW - 2, 'B', 9), 0, 0, 'L');
    }

    /** Teks yang dijamin muat dalam lebar mm (dipotong dengan "…" bila perlu) */
    public function potong(string $s, float $maks, string $style = '', float $size = 9): string
    {
        $this->SetFont('Helvetica', $style, $size);
        $penuh = pdf_text($s);
        if ($this->GetStringWidth($penuh) <= $maks) {
            return $penuh;
        }
        while (mb_strlen($s) > 1 && $this->GetStringWidth(pdf_text($s) . '...') > $maks) {
            $s = mb_substr($s, 0, -1);
        }

        return pdf_text($s) . '...';
    }
}

/** Faktur (invoice) sebagai PDF; null bila invoice tak ada / penyusunan gagal */
function pdf_invoice_bytes(int $id): ?string
{
    $inv = invoice_by_id($id);
    if (!$inv) {
        return null;
    }
    $lines = invoice_lines($id);
    $st = db()->prepare('SELECT COALESCE(SUM(amount),0) s FROM allocations WHERE invoiceId=?');
    $st->execute([$id]);
    $paid = (int)$st->fetch()['s'];
    $nomor = (string)$inv['number'];
    $draw = static function (MhutuPdf $p) use ($inv, $lines, $paid, $nomor): void {
        $p->AddPage();
        $p->SetFont('Helvetica', 'B', 13);
        $p->ink();
        $p->SetXY(18, 38);
        $p->Cell(120, 7, 'FAKTUR (INVOICE)', 0, 0, 'L');
        $p->pasang(18, 48, 'Nomor', $nomor);
        $p->pasang(18, 54, 'Diterbitkan', tanggal_id((string)$inv['issuedAt']));
        $p->pasang(18, 60, 'Jatuh tempo', tanggal_id((string)$inv['dueAt']));
        $p->pasang(110, 48, 'Status', pdf_label('invoice', (string)$inv['status']), 82, 22);
        $p->pasang(110, 54, 'Booking', (string)($inv['bookingCode'] ?? '—'), 82, 22);
        $p->pasang(110, 60, 'Kloter', (string)($inv['depCode'] ?? '—') . ' · ' . (string)($inv['pkgName'] ?? '—'), 82, 22);
        $cols = [10, 88, 14, 30, 32]; // #, Deskripsi, Qty, Harga, Jumlah (mm) — total 174
        $kepala = static function (MhutuPdf $p) use ($cols): void {
            $p->SetFillColor(...MhutuPdf::NAVY);
            $p->SetTextColor(255, 255, 255);
            $p->SetFont('Helvetica', 'B', 8.5);
            $p->SetDrawColor(232, 226, 210);
            $p->SetLineWidth(0.3);
            $p->SetX(18);
            foreach (['#', 'Deskripsi', 'Qty', 'Harga', 'Jumlah'] as $i => $t) {
                $p->Cell($cols[$i], 7, $t, 0, 0, $i >= 2 ? 'R' : 'L', true);
            }
            $p->Ln(8.5);
        };
        $p->Ln(12);
        $kepala($p);
        foreach ($lines as $l) {
            if ($p->GetY() > 248) {
                $p->AddPage(); // daftar item panjang → lanjut ke halaman berikut, kepala diulang
                $kepala($p);
            }
            $p->ink();
            $p->SetX(18);
            $p->SetFont('Helvetica', '', 9);
            $p->Cell($cols[0], 6.5, (string)(int)$l['lineNo'], 0, 0, 'L');
            $p->Cell($cols[1], 6.5, $p->potong((string)$l['description'], $cols[1] - 4), 0, 0, 'L');
            $p->Cell($cols[2], 6.5, (string)(int)$l['quantity'], 0, 0, 'R');
            $p->Cell($cols[3], 6.5, pdf_text(money((int)$l['unitPriceAmount'])), 0, 0, 'R');
            $p->Cell($cols[4], 6.5, pdf_text(money((int)$l['lineTotalAmount'])), 0, 0, 'R');
            $p->Ln(7);
            $p->Line(18, $p->GetY() - 1.2, 192, $p->GetY() - 1.2);
        }
        if ($lines === []) {
            $p->soft();
            $p->Cell(174, 7, 'Tidak ada baris item.', 0, 0, 'L');
            $p->Ln(8);
        }
        // ringkasan ke kanan bawah daftar
        $y = max($p->GetY() + 4, 150);
        $p->SetDrawColor(...MhutuPdf::GOLD);
        $p->SetLineWidth(0.5);
        $p->Line(100, $y, 192, $y);
        $ringkas = static function (MhutuPdf $p, float $yy, string $label, string $nilai, bool $tebal, array $warna): void {
            $p->SetFont('Helvetica', $tebal ? 'B' : '', $tebal ? 10 : 9);
            $p->soft();
            $p->SetXY(100, $yy);
            $p->Cell(70, 7, $label, 0, 0, 'L');
            $p->warna($warna);
            $p->Cell(22, 7, pdf_text($nilai), 0, 0, 'R');
        };
        $ringkas($p, $y + 2, 'Subtotal', money((int)$inv['subtotalAmount']), false, MhutuPdf::INK);
        $ringkas($p, $y + 9, 'Pajak', money((int)$inv['taxAmount']), false, MhutuPdf::INK);
        $ringkas($p, $y + 16, 'Diskon', (int)$inv['discountAmount'] > 0 ? '- ' . money((int)$inv['discountAmount']) : money(0), false, MhutuPdf::INK);
        $ringkas($p, $y + 23, 'Total', money((int)$inv['totalAmount']), true, MhutuPdf::NAVY);
        $ringkas($p, $y + 31, 'Dibayar', money($paid), false, MhutuPdf::INK);
        $ringkas($p, $y + 38, 'Sisa', money(max(0, (int)$inv['totalAmount'] - $paid)), true, (int)$inv['totalAmount'] - $paid > 0 ? MhutuPdf::MERAH : MhutuPdf::HIJAU);
        $p->soft();
        $p->SetFont('Helvetica', '', 8);
        $p->SetXY(18, 258);
        $p->MultiCell(174, 4, pdf_text('Pembayaran via transfer diverifikasi sistem rekonsiliasi MHUTU. Faktur ini diterbitkan sistem dan menjadi bukti tagihan resmi ' . (string)setting('legal_entity') . '.'), 0, 'L');
    };

    return pdf_render('Faktur ' . $nomor, 'FAKTUR', $draw);
}

/** Kwitansi pembayaran sebagai PDF (dengan kode QR); null bila kwitansi tak ada / penyusunan gagal */
function pdf_receipt_bytes(int $id): ?string
{
    $st = db()->prepare(
        'SELECT r.*, b.code AS bookingCode, p.name AS pkgName FROM receipts r
         JOIN bookings b ON b.id=r.bookingId LEFT JOIN departures d ON d.id=b.departureId
         LEFT JOIN packages p ON p.id=d.packageId WHERE r.id=? AND r.tenantId=1 LIMIT 1'
    );
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) {
        return null;
    }
    $ps = db()->prepare('SELECT pl.fullName FROM booking_pilgrims bp JOIN pilgrims pl ON pl.id=bp.pilgrimId WHERE bp.bookingId=? ORDER BY bp.id');
    $ps->execute([(int)$r['bookingId']]);
    $nama = array_column($ps->fetchAll(), 'fullName');
    $nomor = (string)$r['number'];
    $status = pdf_label('receipt', (string)$r['verificationStatus']);
    $payload = 'MHUTU|KWITANSI|' . $nomor . '|' . (int)$r['amount'] . '|' . (string)$r['receivedAt'] . '|' . (string)$r['bookingCode'] . '|' . strtoupper((string)$r['verificationStatus']);
    if (!function_exists('qr_png')) {
        require_once __DIR__ . '/qrcode.php'; // dimuat sesuai kebutuhan (sama seperti halaman boarding pass)
    }
    $qr = pdf_tmp(qr_png(mb_substr($payload, 0, 120), 6, 2, 'M'));
    $sah = (string)$r['verificationStatus'] === 'reconciled';
    $draw = static function (MhutuPdf $p) use ($r, $nama, $nomor, $status, $qr, $sah): void {
        $p->AddPage();
        $p->SetFont('Helvetica', 'B', 13);
        $p->ink();
        $p->SetXY(18, 38);
        $p->Cell(120, 7, 'KWITANSI PEMBAYARAN', 0, 0, 'L');
        $p->SetFont('Helvetica', 'B', 12);
        $p->warna(MhutuPdf::NAVY);
        $p->SetXY(18, 47);
        $p->Cell(120, 7, pdf_text('Nomor ' . $nomor), 0, 0, 'L');
        $p->SetFont('Helvetica', '', 9);
        $p->soft();
        $p->SetXY(138, 48.5);
        $p->Cell(54, 6, pdf_text('ID #' . (int)$r['id'] . ' · ' . tanggal_id((string)$r['receivedAt'], true)), 0, 0, 'R');
        $p->pasang(18, 58, 'Telah diterima dari', $nama === [] ? '—' : implode(', ', $nama), 174, 40);
        $p->pasang(18, 64, 'Untuk pembayaran', (string)$r['bookingCode'] . ($r['pkgName'] ? ' — ' . (string)$r['pkgName'] : ''), 174);
        $ref = (string)($r['providerRef'] ?? '');
        $p->pasang(18, 70, 'Kanal / referensi', pdf_label('channel', (string)$r['channel']) . ($ref !== '' ? ' / ' . $ref : ''), 174, 40);
        $p->SetFont('Helvetica', 'B', 9);
        $p->soft();
        $p->SetXY(18, 80);
        $p->Cell(45, 8, 'Jumlah yang diterima', 0, 0, 'L');
        $p->SetFont('Helvetica', 'B', 22);
        $p->ink();
        $p->Cell(110, 8, pdf_text(money((int)$r['amount'])), 0, 0, 'L');
        $p->SetFont('Helvetica', '', 9);
        $p->soft();
        $p->Cell(19, 8, pdf_text((string)$r['currency'] === 'IDR' ? 'IDR' : (string)$r['currency']), 0, 0, 'R');
        $p->SetDrawColor(...MhutuPdf::GARIS);
        $p->SetLineWidth(0.3);
        $p->Line(18, 92, 192, 92);
        $p->pasang(18, 96, 'Status verifikasi', $status, 174);
        if (!$sah) {
            $p->SetFont('Helvetica', 'B', 8.5);
            $p->warna(MhutuPdf::MERAH);
            $p->SetXY(18, 102);
            $p->Cell(174, 5, pdf_text('KWITANSI INI BELUM SAH sebagai bukti pelunasan.'), 0, 0, 'L');
        }
        // QR verifikasi (kiri) + tempat meterai (kanan)
        $p->Image($qr, 18, 110, 36, 36, 'PNG');
        $p->SetFont('Helvetica', '', 7.5);
        $p->soft();
        $p->SetXY(58, 116);
        $p->MultiCell(78, 4, pdf_text('Kode QR memuat nomor kwitansi, jumlah, waktu penerimaan, booking, dan status verifikasi — pindai untuk mencocokkan dengan catatan sistem.'), 0, 'L');
        $p->SetDrawColor(...MhutuPdf::GOLD);
        $p->SetLineWidth(0.4);
        $p->Rect(140, 110, 52, 36, 'D');
        $p->SetFont('Helvetica', 'B', 8);
        $p->SetXY(140, 124);
        $p->Cell(52, 6, 'Meterai', 0, 0, 'C');
        $p->SetFont('Helvetica', '', 7);
        $p->SetXY(140, 129.5);
        $p->Cell(52, 5, pdf_text('(tempel bila wajib)'), 0, 0, 'C');
        $p->Line(18, 150, 192, 150);
        $p->SetFont('Helvetica', '', 9);
        $p->ink();
        $p->SetXY(18, 154);
        $p->MultiCell(174, 5, pdf_text('Terbilang: ' . pdf_terbilang((int)$r['amount']) . ' rupiah.'), 0, 'L');
        $p->soft();
        $p->SetFont('Helvetica', '', 7.5);
        $p->SetXY(18, 164);
        $p->MultiCell(174, 4, pdf_text($sah ? 'Kwitansi resmi diterbitkan sistem MHUTU dan tercatat di buku besar; sah tanpa tanda tangan bila diperoleh langsung dari sistem.' : 'Status verifikasi belum final — dokumen ini bukan bukti pelunasan sampai rekonsiliasi selesai.'), 0, 'L');
        // tanda tangan
        $p->SetFont('Helvetica', '', 8.5);
        $p->soft();
        $p->SetXY(18, 196);
        $p->Cell(80, 6, pdf_text('Diterima oleh, ' . tanggal_id((string)$r['receivedAt'])), 0, 0, 'L');
        $p->SetXY(112, 196);
        $p->Cell(80, 6, pdf_text('Yang menandatangani,'), 0, 0, 'L');
        $p->SetDrawColor(...MhutuPdf::GARIS);
        $p->Line(18, 232, 96, 232);
        $p->Line(112, 232, 192, 232);
        $p->ink();
        $p->SetFont('Helvetica', 'B', 9.5);
        $p->SetXY(112, 234);
        $p->Cell(80, 6, $p->potong((string)setting('legal_entity'), 80, 'B', 9.5), 0, 0, 'L');
        $p->soft();
        $p->SetFont('Helvetica', '', 8);
        $p->SetXY(18, 234);
        $p->Cell(80, 6, '(nama & tanda tangan)', 0, 0, 'L');
        $p->SetXY(112, 240);
        $p->Cell(80, 6, pdf_text('(nama & jabatan)'), 0, 0, 'L');
    };

    return pdf_render('Kwitansi ' . $nomor, 'KWITANSI', $draw);
}

/** Susun PDF dari fungsi gambar; null bila pustaka tak tersedia/penyusunan gagal; tak pernah melempar keluar */
function pdf_render(string $judul, string $docTitle, callable $draw): ?string
{
    try {
        pdf_lib_load();
        if (!class_exists('FPDF', false)) {
            return null;
        }
        $p = new MhutuPdf($judul, $docTitle);
        $draw($p);
        $bytes = $p->Output('S');
        if (!is_string($bytes) || !str_starts_with($bytes, '%PDF-')) {
            return null;
        }

        return $bytes;
    } catch (Throwable $e) {
        error_log('[MHUTU] PDF gagal dibuat (' . $judul . '): ' . $e->getMessage());

        return null;
    } finally {
        foreach ($GLOBALS['__pdf_tmp'] ?? [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        $GLOBALS['__pdf_tmp'] = [];
    }
}

/** Kirim PDF sebagai unduhan (atau tampil sebaris) lalu akhiri permintaan */
function pdf_send(string $filename, string $bytes, bool $inline = false): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . pdf_filename($filename) . '"');
    header('Content-Length: ' . strlen($bytes));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    echo $bytes;
    exit;
}
