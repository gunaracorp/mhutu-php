<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Grafik dashboard (app/charts.php + admin_trend_series()/admin_booking_status_counts() di app/models.php):
 * deret harian kontinu, spesifikasi JSON untuk ECharts, penyematan JSON yang aman di <script>,
 * format rupiah ringkas. Tanpa grafik nyata — yang digambar diuji di tests/browser-charts-check.sh.
 */
final class ChartTest extends TestCase
{
    protected function setUp(): void
    {
        db()->exec('DELETE FROM receipts');
        db()->exec('DELETE FROM bookings');
    }

    protected function tearDown(): void
    {
        db()->exec('DELETE FROM receipts');
        db()->exec('DELETE FROM bookings');
    }

    private function booking(string $code, int $net, string $createdAt): void
    {
        db()->prepare('INSERT INTO bookings (publicId, tenantId, code, departureId, status, currency, grossAmount, discountAmount, netAmount, createdAt, updatedAt) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute(['bk_' . $code, 1, $code, 1, 'confirmed', 'IDR', $net, 0, $net, $createdAt, $createdAt]);
    }

    private function receipt(int $bookingId, int $amount, string $receivedAt, string $status = 'reconciled'): void
    {
        db()->prepare('INSERT INTO receipts (publicId, tenantId, bookingId, number, channel, amount, currency, receivedAt, verificationStatus) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute(['rc_' . $bookingId . '_' . $amount . '_' . strtotime($receivedAt), 1, $bookingId, 'RCP-T-' . random_int(1, 10 ** 6), 'transfer_bca', $amount, 'IDR', $receivedAt, $status]);
    }

    public function testSeriesIsContinuousAndEndsToday(): void
    {
        $s = admin_trend_series();
        self::assertCount(14, $s);
        self::assertSame(date('Y-m-d'), $s[13]['d'], 'hari ini adalah titik terakhir');
        self::assertSame(date('Y-m-d', strtotime('-13 days')), $s[0]['d'], '13 hari lalu adalah titik pertama');
        self::assertSame(['d', 'total', 'n', 'paid'], array_keys($s[0]));
        foreach ($s as $r) {
            self::assertSame(['total' => 0, 'n' => 0, 'paid' => 0], array_diff_key($r, ['d' => 1]), 'DB kosong → semua nol, tetap 14 baris');
        }
        self::assertCount(3, admin_trend_series(3), 'jumlah hari bisa diubah');
        self::assertCount(90, admin_trend_series(400), 'dibatasi 90 hari');
        self::assertCount(1, admin_trend_series(0), 'minimal 1 hari');
    }

    public function testSeriesAggregatesPerDayInclusiveWindow(): void
    {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $old = date('Y-m-d', strtotime('-20 days'));
        $this->booking('B-T1', 1_000_000, $today . ' 10:00:00');
        $this->booking('B-T2', 2_500_000, $today . ' 23:30:00');
        $this->booking('B-Y1', 4_000_000, $yesterday . ' 08:00:00');
        $this->booking('B-OLD', 9_000_000, $old . ' 08:00:00'); // di luar jendela 14 hari
        $this->booking('B-BORDER', 7_000_000, date('Y-m-d 00:00:00', strtotime('-13 days')) . ''); // hari pertama jendela: ikut
        $bid = (int)db()->query("SELECT id FROM bookings WHERE code='B-T1'")->fetchColumn();
        $this->receipt($bid, 600_000, $today . ' 12:00:00');
        $this->receipt($bid, 200_000, $today . ' 13:00:00', 'pending_reconciliation'); // belum direkonsiliasi: tak dihitung
        $this->receipt($bid, 300_000, $yesterday . ' 09:00:00');
        $this->receipt($bid, 5_000_000, $old . ' 09:00:00'); // di luar jendela
        $s = admin_trend_series();
        self::assertSame(13, array_search($today, array_column($s, 'd'), true));
        self::assertSame(['total' => 3_500_000, 'n' => 2, 'paid' => 600_000], array_diff_key($s[13], ['d' => 1]), 'hari ini: 2 booking, 1 pembayaran');
        self::assertSame(['total' => 4_000_000, 'n' => 1, 'paid' => 300_000], array_diff_key($s[12], ['d' => 1]), 'kemarin');
        self::assertSame(['total' => 7_000_000, 'n' => 1, 'paid' => 0], array_diff_key($s[0], ['d' => 1]), 'hari pertama jendela ikut (00:00:00)');
        self::assertSame(14_500_000, array_sum(array_column($s, 'total')), 'booking 20 hari lalu tak ikut');
        self::assertSame(900_000, array_sum(array_column($s, 'paid')), 'pembayaran pending & di luar jendela tak ikut');
    }

    public function testTrendSpecHasLabelsAndTwoSeries(): void
    {
        $series = [
            ['d' => '2027-01-01', 'total' => 0, 'n' => 0, 'paid' => 0],
            ['d' => '2027-01-02', 'total' => 125000000, 'n' => 2, 'paid' => 71000000],
        ];
        $spec = chart_trend_spec($series);
        self::assertSame('trend', $spec['type']);
        self::assertSame(['1 Jan', '2 Jan'], $spec['x']);
        self::assertSame(['Nilai booking', 'Pembayaran diterima'], array_column($spec['series'], 'name'));
        self::assertSame([0, 125000000], $spec['series'][0]['data']);
        self::assertSame([0, 71000000], $spec['series'][1]['data']);
        self::assertSame('IDR', $spec['unit']);
        self::assertSame(31, count(chart_trend_spec(admin_trend_series(31))['x']), 'label satu per hari');
        self::assertSame('31 Des', chart_label_hari('2026-12-31'));
        self::assertSame('29 Feb', chart_label_hari('2028-02-29'));
        self::assertSame('?', chart_bulan_pendek(13));
    }

    public function testStatusSpecOrderedLabelledAndTolerant(): void
    {
        $spec = chart_status_spec(['pending_payment' => 2, 'cancelled' => 1, 'confirmed' => 3, 'weird_status' => 4, 'completed' => 1, 'draft' => 0]);
        self::assertSame('donut', $spec['type']);
        self::assertSame(['Selesai', 'Terkonfirmasi', 'Menunggu bayar', 'Dibatalkan', 'weird_status'], array_column($spec['data'], 'name'), 'urut sesuai daftar; status tak dikenal tetap tampil');
        self::assertSame([1, 3, 2, 1, 4], array_column($spec['data'], 'value'));
        self::assertSame('other', $spec['data'][4]['key'], 'status tak dikenal → key "other" (warna abu)');
        self::assertNotContains('draft', array_column($spec['data'], 'key'), 'status berjumlah 0 tak ditampilkan');
        self::assertSame('booking', $spec['unit']);
        $counts = admin_booking_status_counts();
        self::assertSame([], $counts, 'DB kosong');
        $this->booking('B-S1', 100, date('Y-m-d H:i:s'));
        $this->booking('B-S2', 100, date('Y-m-d H:i:s'));
        db()->exec("UPDATE bookings SET status='pending_payment' WHERE code='B-S2'");
        self::assertSame(['confirmed' => 1, 'pending_payment' => 1], admin_booking_status_counts());
    }

    public function testJsonEmbeddingIsSafeInScriptTag(): void
    {
        $evil = ['t' => "</script><script>alert('x')</script>", 'q' => '" onmouseover="x', 'amp' => 'A & B < C'];
        $json = chart_json($evil);
        self::assertStringNotContainsString('</script>', $json);
        self::assertStringNotContainsString('<', $json, 'semua tag di-escape');
        self::assertStringNotContainsString('A & B', $json, 'karakter & di-escape sehingga aman juga di dalam HTML');
        self::assertSame($evil, json_decode($json, true), 'setelah dibaca ulang, datanya tetap sama');
        $bad = chart_json(["\xB1\x31"]); // UTF-8 tak valid: diganti U+FFFD, bukan fatal error
        self::assertStringContainsString("\u{FFFD}", $bad);
        self::assertIsArray(json_decode($bad, true), 'keluaran tetap JSON sah (bukan false)');
    }

    public function testCompactRupiah(): void
    {
        self::assertSame('Rp 125 jt', chart_rp_ringkas(125000000));
        self::assertSame('Rp 41,23 jt', chart_rp_ringkas(41225000));
        self::assertSame('Rp 1,5 jt', chart_rp_ringkas(1500000));
        self::assertSame('Rp 2,5 M', chart_rp_ringkas(2500000000));
        self::assertSame('Rp 1,5 rb', chart_rp_ringkas(1500));
        self::assertSame('Rp 1', chart_rp_ringkas(1));
        self::assertSame('Rp 0', chart_rp_ringkas(0));
    }
}
