<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * QR Model 2 murni-PHP (app/qrcode.php) — struktur ISO/IEC 18004 yang dapat diperiksa
 * tanpa dekoder: pola pencari + separator, pola pewaktu, modul gelap, pola penyelarasan,
 * pemilihan versi, determinisme, dan keluaran PNG.
 */
final class QrTest extends TestCase
{
    private const FINDER = ['1111111', '1000001', '1011101', '1011101', '1011101', '1000001', '1111111'];

    /** N = 17 + 4 × versi, versi 1–20. */
    private const SIZES = [21, 25, 29, 33, 37, 41, 45, 49, 53, 57, 61, 65, 69, 73, 77, 81, 85, 89, 93, 97];

    /** @return array<int, array<int, bool>> */
    private static function matrix(string $data, string $ecl = 'M'): array
    {
        $q = qr_matrix($data, $ecl);
        self::assertSame(count($q['m']), $q['size'], 'size = jumlah baris matriks');
        self::assertIsInt($q['ver']);
        self::assertIsInt($q['mask']);

        return $q['m'];
    }

    /** @param array<int, array<int, bool>> $m */
    private static function row(array $m, int $r, int $c0, int $len): string
    {
        $s = '';
        for ($i = 0; $i < $len; $i++) {
            $s .= $m[$r][$c0 + $i] ? '1' : '0';
        }

        return $s;
    }

    /** @param array<int, array<int, bool>> $m */
    private static function col(array $m, int $c, int $r0, int $len): string
    {
        $s = '';
        for ($i = 0; $i < $len; $i++) {
            $s .= $m[$r0 + $i][$c] ? '1' : '0';
        }

        return $s;
    }

    /**
     * Pola pencari 7×7 (cermin di semua sudut) pada sudut kiri-atas (r0, c0).
     * @param array<int, array<int, bool>> $m
     */
    private static function assertFinder(array $m, int $r0, int $c0): void
    {
        for ($i = 0; $i < 7; $i++) {
            self::assertSame(self::FINDER[$i], self::row($m, $r0 + $i, $c0, 7), "pola pencari baris $i di ($r0,$c0)");
            self::assertSame(self::FINDER[$i], self::col($m, $c0 + $i, $r0, 7), "pola pencari kolom $i di ($r0,$c0)");
        }
    }

    public function testMatrixIsDeterministicSquareAndBoolean(): void
    {
        $data = 'mhutu-bag-v1|BT-2026-0001|1|12';
        $a = qr_matrix($data);
        $b = qr_matrix($data);
        self::assertSame($a, $b, 'input sama → QR identik (mask & semuanya)');
        $m = $a['m'];
        $n = count($m);
        self::assertContains($n, self::SIZES, 'N = 17 + 4×versi (versi 1–20)');
        foreach ($m as $r) {
            self::assertCount($n, $r, 'matriks persegi');
            foreach ($r as $v) {
                self::assertIsBool($v);
            }
        }
    }

    public function testFinderAndSeparatorPatterns(): void
    {
        $m = self::matrix('MHUTU');
        $n = count($m);
        self::assertFinder($m, 0, 0);
        self::assertFinder($m, 0, $n - 7);
        self::assertFinder($m, $n - 7, 0);
        // Separator: ring terang lebar 1 modul di sisi pencari yang tak menempel tepi
        self::assertSame('00000000', self::row($m, 7, 0, 8), 'separator bawah kiri-atas');
        self::assertSame('00000000', self::col($m, 7, 0, 8), 'separator kanan kiri-atas');
        self::assertSame('00000000', self::row($m, 7, $n - 8, 8), 'separator bawah kanan-atas');
        self::assertSame('00000000', self::col($m, $n - 8, 0, 8), 'separator kiri kanan-atas');
        self::assertSame('00000000', self::row($m, $n - 8, 0, 8), 'separator atas kiri-bawah');
        self::assertSame('00000000', self::col($m, 7, $n - 8, 8), 'separator kanan kiri-bawah');
    }

    public function testTimingPatternAndDarkModule(): void
    {
        $m = self::matrix('MHUTU');
        $n = count($m);
        for ($i = 8; $i < $n - 8; $i++) {
            $dark = $i % 2 === 0;
            self::assertSame($dark, $m[6][$i], "pola pewaktu baris 6, kolom $i (selang-seling)");
            self::assertSame($dark, $m[$i][6], "pola pewaktu kolom 6, baris $i (selang-seling)");
        }
        self::assertTrue($m[$n - 8][8], 'modul gelap (4×versi+9, 8) selalu gelap');
    }

    public function testAlignmentPatternForVersionTwo(): void
    {
        // 20 byte pada level M tidak muat di versi 1 (14 byte) → versi 2, N = 25
        $q = qr_matrix(str_repeat('a', 20));
        self::assertSame(25, $q['size']);
        self::assertSame(2, $q['ver']);
        $m = $q['m'];
        // Pola penyelarasan 5×5 berpusat di (18, 18) untuk versi 2
        self::assertSame('11111', self::row($m, 16, 16, 5));
        self::assertSame('10001', self::row($m, 17, 16, 5));
        self::assertSame('10101', self::row($m, 18, 16, 5));
        self::assertSame('10001', self::row($m, 19, 16, 5));
        self::assertSame('11111', self::row($m, 20, 16, 5));
    }

    public function testPayloadGrowsTheVersionMonotonically(): void
    {
        $sizes = [];
        foreach (['a', str_repeat('a', 14), str_repeat('a', 20), str_repeat('a', 120), str_repeat('a', 400)] as $data) {
            $sizes[] = qr_matrix($data)['size'];
        }
        self::assertSame([21, 21], array_slice($sizes, 0, 2), '14 byte masih versi 1 pada level M');
        self::assertSame(25, $sizes[2], '20 byte → versi 2');
        for ($i = 1; $i < count($sizes); $i++) {
            self::assertGreaterThanOrEqual($sizes[$i - 1], $sizes[$i], 'versi tak pernah mengecil saat payload membesar');
        }
        self::assertGreaterThan($sizes[3], $sizes[4]);
    }

    public function testInvalidErrorCorrectionLevelFallsBackToMedium(): void
    {
        self::assertSame(qr_matrix('MHUTU', 'M'), qr_matrix('MHUTU', 'Z'));
        self::assertSame(qr_matrix('MHUTU', 'm')['m'], qr_matrix('MHUTU', 'M')['m'], 'level tak peka huruf besar/kecil');
        foreach (QR_LEVELS as $name => $lvl) {
            self::assertSame($lvl, QR_LEVELS[$name]);
            $q = qr_matrix('MHUTU', (string)$name);
            self::assertSame($q['size'], count($q['m']));
            self::assertContains($q['size'], self::SIZES);
        }
    }

    public function testUtf8PayloadIncludingArabic(): void
    {
        $q = qr_matrix('عُمْرَة ٩ hari — İstanbul à la carte');
        self::assertSame($q['size'], count($q['m']));
        self::assertGreaterThanOrEqual(25, $q['size'], 'multibyte > 14 byte → minimal versi 2');
    }

    public function testEmptyDataThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        qr_matrix('');
    }

    public function testOversizedDataThrows(): void
    {
        $this->expectException(RuntimeException::class);
        qr_matrix(str_repeat('x', 5000));
    }

    public function testPngOutputDimensions(): void
    {
        $png = qr_png('MHUTU', 3, 2, 'M');
        self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $png, 'tanda tangan PNG');
        self::assertSame('IHDR', substr($png, 12, 4), 'chunk pertama IHDR');
        $w = unpack('N', substr($png, 16, 4))['1'];
        $h = unpack('N', substr($png, 20, 4))['1'];
        // (N + 2 × margin) × skala = (21 + 4) × 3 = 75 piksel
        self::assertSame(75, $w);
        self::assertSame(75, $h);
    }
}
