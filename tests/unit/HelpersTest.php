<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Penolong umum (app/helpers.php) dan fungsi model yang memvalidasi SEBELUM menyentuh
 * database — perilaku kontrak yang dipakai ratusan pemanggilan di view.
 */
final class HelpersTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        $_POST = [];
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_POST = [];
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
    }

    public function testHtmlEscapingCoversQuotesAndNull(): void
    {
        self::assertSame('&lt;a href=&quot;x&quot;&gt;&#039;', e('<a href="x">\''), 'tanda kutip ganda & tunggal ikut dienkode');
        self::assertSame('', e(null));
        self::assertSame('', e(''));
    }

    public function testSlugifyKeepsArabicAndNeverReturnsEmpty(): void
    {
        self::assertSame('umrah-9-hari-reguler', slugify('Umrah 9 Hari — Reguler!'));
        self::assertSame('item', slugify('!!!'), 'tanpa karakter sah → "item", tak pernah kosong');
        self::assertSame('عمرة-2026', slugify('عمرة 2026'), 'huruf Arab dipertahankan');
    }

    public function testMoneyFormattingIndonesianStyle(): void
    {
        self::assertSame('Rp 1.234.567', money(1234567));
        self::assertSame('Rp 0', money(0));
        self::assertSame('Rp 0', money(null), 'null → Rp 0, bukan "Rp "');
        self::assertSame('2.500.000', money_plain(2500000));
    }

    public function testIndonesianDate(): void
    {
        self::assertSame('17 Agustus 2026', tanggal_id('2026-08-17 10:05:00'));
        self::assertSame('17 Agustus 2026 10:05 WIB', tanggal_id('2026-08-17 10:05:00', true));
        self::assertSame('—', tanggal_id(null), 'kosong → em-dash, bukan 1970');
        self::assertSame('—', tanggal_id('bukan-tanggal'), 'tak terurai → em-dash');
    }

    public function testExcerptStripsTagsAndEllipsizes(): void
    {
        self::assertSame('Halo dunia…', excerpt_of('<p>Halo <b>dunia</b> batam</p>', 11));
        self::assertSame('pendek', excerpt_of('pendek', 10), 'pendek → apa adanya');
    }

    public function testPublicIdShapeAndUniqueness(): void
    {
        $ids = [];
        for ($i = 0; $i < 200; $i++) {
            $id = public_id();
            self::assertSame(1, preg_match('~^m[0-9a-z]{6,}[0-9a-f]{10}$~', $id), "bentuk id: $id");
            $ids[] = $id;
        }
        self::assertCount(200, array_unique($ids), '200 id harus unik');
    }

    public function testCsrfTokenIsStablePerSessionAndChecked(): void
    {
        self::assertFalse(csrf_check(), 'tanpa token → ditolak');
        $t = csrf_token();
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $t);
        self::assertSame($t, csrf_token(), 'token stabil sepanjang sesi');
        self::assertStringContainsString('<input type="hidden" name="_csrf" value="' . $t . '">', csrf_field());
        self::assertFalse(csrf_check(), 'token di sesi tapi belum dikirim → ditolak');
        $_POST['_csrf'] = $t;
        self::assertTrue(csrf_check());
        $_POST['_csrf'] = str_repeat('0', 64);
        self::assertFalse(csrf_check(), 'panjang sama tetapi beda → ditolak (hash_equals)');
        unset($_POST['_csrf']);
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $t;
        self::assertTrue(csrf_check(), 'token boleh lewat header X-CSRF-Token');
        $_SESSION = [];
        self::assertFalse(csrf_check(), 'sesi kosong → selalu ditolak');
    }

    public function testCsrfAcceptsTokenAliasUsedByGentelellaBundle(): void
    {
        $_SESSION = [];
        $t = csrf_token();
        $_POST['_token'] = $t;
        self::assertTrue(csrf_check(), '_token = alias _csrf (bundle Gentelella mengirim _token)');
        $_POST['_token'] = str_repeat('f', 64);
        self::assertFalse(csrf_check());
    }

    public function testIconSvgFallsBackToStarAndEscapesClass(): void
    {
        self::assertStringStartsWith('<svg class="ic-x"', icon_svg('menu', 'ic-x'));
        self::assertSame(icon_svg('star'), icon_svg('ikon-yang-tidak-ada'), 'ikon tak dikenal → bintang, bukan error');
        self::assertStringContainsString('class="x&quot;y"', icon_svg('menu', 'x"y'), 'kelas dienkode');
        foreach (array_column(theme_nav_items(), 'icon') as $icon) {
            if ($icon !== 'star') {
                self::assertNotSame(icon_svg('star'), icon_svg($icon), "ikon menu '$icon' harus tersedia, bukan jatuh ke bintang");
            }
        }
    }

    public function testFileCacheRoundTrip(): void
    {
        cache_clear('unit_probe');
        self::assertNull(cache_get('unit_probe'));
        cache_set('unit_probe', ['a' => 1, 'b' => 'dua', 'c' => [1, 2]]);
        self::assertSame(['a' => 1, 'b' => 'dua', 'c' => [1, 2]], cache_get('unit_probe'), 'struktur array bertahan');
        cache_clear('unit_probe');
        self::assertNull(cache_get('unit_probe'));
    }

    public function testBagScanMessageWithAndWithoutPilgrimName(): void
    {
        $_SESSION = [];
        bag_set_last_scan_result('BT-UJI', 'in', 'Gagal: bukan tag terdaftar');
        self::assertSame(
            ['code' => 'BT-UJI', 'kind' => 'in', 'ok' => false, 'msg' => 'Gagal: bukan tag terdaftar'],
            $_SESSION['bag_last_scan']
        );
        // tag tak dikenal → tanpa nama; tidak boleh ada sisa pemisah " · " (presedensi ?? pernah membuatnya kabur)
        bag_set_last_scan_result('BT-TIDAK-ADA', 'out', true);
        self::assertSame('Tag BT-TIDAK-ADA — DIKELUARKAN dari bus', $_SESSION['bag_last_scan']['msg']);
        self::assertTrue($_SESSION['bag_last_scan']['ok']);
    }
}
