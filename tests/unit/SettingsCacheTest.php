<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Cache settings per-request (app/bootstrap.php). Kontrak: setelah save_setting() dalam
 * request yang sama, pembaca harus memanggil settings_reset() — regresi dari bug tema
 * (v3.3.0) di mana default tema baru tidak terlihat sampai request berikutnya.
 */
final class SettingsCacheTest extends TestCase
{
    private const KEY = 'unit_cache_probe';

    protected function tearDown(): void
    {
        db()->prepare('DELETE FROM settings WHERE `key`=?')->execute([self::KEY]);
        settings_reset();
    }

    public function testDefaultsIncludeThemeAndAuditSwitch(): void
    {
        $d = default_settings();
        self::assertSame('mhutu', $d['admin_theme'], 'tema bawaan = MHUTU Klasik');
        self::assertSame('1', $d['audit_chain_on'], 'rantai audit aktif secara bawaan');
        self::assertSame(['id', 'en', 'ar'], MHUTU_LANGS);
        foreach (MHUTU_LANGS as $lang) {
            self::assertArrayHasKey('meta_default_' . $lang, $d);
        }
    }

    public function testSettingsCacheMustBeResetAfterSaving(): void
    {
        save_setting(self::KEY, 'pertama');
        settings_reset();
        self::assertSame('pertama', settings()[self::KEY]);

        save_setting(self::KEY, 'kedua');
        self::assertSame('pertama', settings()[self::KEY], 'cache per-request masih nilai lama');
        settings_reset();
        self::assertSame('kedua', settings()[self::KEY]);
        self::assertSame('kedua', setting(self::KEY), 'setting() membaca cache yang sama');
    }

    public function testSettingFallbackWhenAbsent(): void
    {
        self::assertSame('cadangan', setting('unit_tidak_ada', 'cadangan'));
        self::assertSame('', setting('unit_tidak_ada'), 'tanpa cadangan → string kosong');
    }

    public function testSaveSettingUpserts(): void
    {
        save_setting(self::KEY, 'satu');
        settings_reset();
        save_setting(self::KEY, 'dua');
        settings_reset();
        self::assertSame(1, (int)db()->query('SELECT COUNT(*) c FROM settings WHERE `key`=\'' . self::KEY . '\'')->fetch()['c'], 'disimpan dua kali → satu baris');
        self::assertSame('dua', setting(self::KEY));
    }
}
