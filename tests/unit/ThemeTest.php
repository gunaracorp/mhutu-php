<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Theme Manager (app/theme.php): registri, prioritas tema aktif, satu sumber menu,
 * JSON aman, dan jaminan "panel tidak pernah blank" (fallback tema bawaan).
 */
final class ThemeTest extends TestCase
{
    private string $savedDefault;

    protected function setUp(): void
    {
        $_GET = [];
        $_SESSION = [];
        settings_reset();
        theme_registry_reset();
        $this->savedDefault = theme_default();
    }

    protected function tearDown(): void
    {
        theme_set_default($this->savedDefault);
        $_GET = [];
        $_SESSION = [];
        settings_reset();
        theme_registry_reset();
    }

    private static function capture(callable $render): string
    {
        ob_start();
        $render();

        return (string)ob_get_clean();
    }

    public function testRegistryContainsTheThreeThemesWithCompleteManifests(): void
    {
        $list = theme_list();
        self::assertSame(['mhutu', 'adminlte', 'gentelella'], array_keys($list), 'tema bawaan selalu pertama');
        foreach ($list as $id => $m) {
            self::assertSame($id, $m['id']);
            self::assertSame(theme_default_id() === $id ? 'MIT (milik MHUTU)' : 'MIT', $m['license']);
            foreach (['name', 'version', 'desc', 'source', 'license'] as $k) {
                self::assertArrayHasKey($k, $m);
            }
            self::assertNotEmpty($m['name']);
            self::assertNotEmpty($m['version']);
            self::assertIsArray($m['supports']);
            self::assertArrayHasKey('sidebar', $m['preview']);
            self::assertArrayHasKey('accent', $m['preview']);
            self::assertArrayHasKey('bg', $m['preview']);
        }
        self::assertSame('4.10.6', $list['adminlte']['version']);
        self::assertSame(['admin-lte' => '4.10.6', 'bootstrap' => '5.3.9'], $list['adminlte']['vendor']);
        self::assertSame('4.2.2', $list['gentelella']['version']);
        self::assertSame(MHUTU_VERSION, $list['mhutu']['version']);
    }

    public function testThemeValidityAndManifestFallback(): void
    {
        foreach (['mhutu', 'adminlte', 'gentelella'] as $id) {
            self::assertTrue(theme_valid($id));
        }
        foreach (['', 'bukan-tema', '../etc', 'ADMINLTE', 'adminlte ', 'a/b'] as $id) {
            self::assertFalse(theme_valid($id), "id '$id' harus ditolak");
        }
        self::assertSame(theme_manifest(theme_default_id()), theme_manifest('takada'), 'id tak dikenal → manifest tema bawaan');
    }

    /** Aset vendor tema wajib ada di repo (penjaga regresi aturan vendor/ di .gitignore). */
    public function testVendorAssetsReferencedByTheThemeExist(): void
    {
        foreach (['adminlte', 'gentelella'] as $id) {
            $files = glob(themes_dir() . '/' . $id . '/vendor/*', GLOB_ONLYDIR);
            self::assertNotEmpty($files, "$id: folder vendor/ wajib ada di repo");
            foreach ($files as $dir) {
                self::assertNotEmpty(glob($dir . '/LICENSE*'), "$id: lisensi wajib menyertai aset dist");
            }
            self::assertFileExists(themes_dir() . '/' . $id . '/layout.php');
            self::assertFileExists(themes_dir() . '/' . $id . '/auth.php');
            self::assertFileExists(themes_dir() . '/' . $id . '/bridge.css');
            // semua aset yang dirujuk head.php/layout.php milik tema harus ada di disk
            foreach (['head.php', 'layout.php'] as $f) {
                $php = (string)file_get_contents(themes_dir() . '/' . $id . '/' . $f);
                preg_match_all('~\$a\(\x27([^\x27]+)\x27\)~', $php, $mm);
                self::assertNotEmpty($mm[1], "$id/$f merujuk aset lewat \$a(...)");
                foreach (array_unique($mm[1]) as $rel) {
                    self::assertFileExists(themes_dir() . '/' . $id . '/' . ltrim($rel, '/'), "$id merujuk $rel");
                }
            }
        }
    }

    public function testDefaultThemeSelfHealsAndRejectsUnknownIds(): void
    {
        self::assertSame(theme_default_id(), theme_default(), 'DB uji dimulai dari tema bawaan');
        self::assertTrue(theme_set_default('gentelella'));
        self::assertSame('gentelella', theme_default(), 'settings_reset() → langsung terlihat dalam request yang sama');
        save_setting('admin_theme', 'tema-yang-sudah-dihapus');
        settings_reset();
        self::assertSame(theme_default_id(), theme_default(), 'id yang sudah tak ada → pulih ke tema bawaan');
        self::assertFalse(theme_set_default('bukan-tema'));
        self::assertSame(theme_default_id(), theme_default());
    }

    public function testActiveThemePriorityPreviewThenSessionThenDefault(): void
    {
        theme_set_default('gentelella');
        self::assertSame('gentelella', theme_active(), '1) default sistem');

        self::assertTrue(theme_set_personal('adminlte'));
        self::assertSame('adminlte', theme_active(), '2) pilihan pribadi menang atas default');
        self::assertTrue(theme_is_personal());

        $_GET['theme'] = 'mhutu';
        self::assertSame('mhutu', theme_active(), '3) ?theme= (pratinjau) menang atas semuanya');
        self::assertSame('mhutu', $_SESSION['admin_theme'], 'pratinjau disimpan ke sesi');

        foreach (['../../etc/passwd', 'bukan-tema', ['adminlte'], 42] as $bad) {
            $_GET['theme'] = $bad;
            self::assertSame('mhutu', theme_active(), '?theme= asing diabaikan: ' . json_encode($bad));
        }

        $_GET = [];
        $_SESSION = [];
        self::assertSame('gentelella', theme_active());
        $_SESSION['admin_theme'] = 'tema-yang-sudah-dihapus';
        self::assertSame('gentelella', theme_active(), 'tema pribadi yang sudah hilang → default');
        self::assertFalse(theme_is_personal());

        $_SESSION = [];
        self::assertFalse(theme_set_personal('bukan-tema'));
        self::assertArrayNotHasKey('admin_theme', $_SESSION, 'id tak dikenal ditolak tanpa menyentuh sesi');
        self::assertSame('gentelella', theme_active());
    }

    public function testOnlyDirectorMayChangeTheSystemDefault(): void
    {
        self::assertTrue(theme_can_set_default(['role' => 'DIREKTUR']));
        self::assertTrue(theme_can_set_default(['role' => 'direktur']), 'peka huruf besar/kecil');
        foreach ([['role' => 'FINANCE'], ['role' => 'SALES'], ['role' => ''], [], ['role' => null]] as $me) {
            self::assertFalse(theme_can_set_default($me));
        }
    }

    public function testUserComesFromSession(): void
    {
        self::assertSame(['id' => 0, 'name' => 'Admin', 'role' => ''], theme_user(), 'tanpa sesi → nilai netral, bukan error');
        $_SESSION['admin_id'] = '7';
        $_SESSION['admin_name'] = 'Admin Uji';
        $_SESSION['admin_role'] = 'DIREKTUR';
        self::assertSame(['id' => 7, 'name' => 'Admin Uji', 'role' => 'DIREKTUR'], theme_user());
    }

    public function testNavItemsAreUniqueAndComplete(): void
    {
        $items = theme_nav_items();
        self::assertCount(29, $items);
        $paths = array_column($items, 'path');
        self::assertSame(array_values(array_unique($paths)), $paths, 'tidak ada jalur menu ganda');
        self::assertSame('/', $paths[0], 'Dashboard pertama');
        self::assertContains('/tema', $paths, 'menu pemilih tema wajib ada');
        foreach ($items as $it) {
            self::assertNotSame('', $it['icon']);
            self::assertNotSame('', $it['label']);
            self::assertSame(1, preg_match('~^/?([a-z0-9_-]+(?:/[a-z0-9_-]+)*)?$~', $it['path']), 'jalur menu: ' . $it['path']);
        }
    }

    public function testNavGroupsCoverEveryItemExactlyOnce(): void
    {
        $groups = theme_nav_groups();
        self::assertCount(9, $groups);
        $seen = [];
        foreach ($groups as $g) {
            self::assertNotSame('', $g['label']);
            self::assertNotSame('', $g['icon']);
            foreach ($g['items'] as $it) {
                $seen[] = $it['path'];
            }
        }
        $expected = array_column(theme_nav_items(), 'path');
        sort($seen);
        sort($expected);
        self::assertSame($expected, $seen, 'setiap item nav muncul tepat satu kali di grup');
    }

    public function testNavActiveUsesLongestPrefix(): void
    {
        $items = theme_nav_items();
        self::assertSame('/', theme_nav_active($items, '/'));
        self::assertSame('/', theme_nav_active($items, ''));
        self::assertNull(theme_nav_active($items, '/halaman-di-luar-menu'));
        self::assertSame('/komisi/tier', theme_nav_active($items, '/komisi/tier'), '/komisi/tier tidak menyalakan /komisi');
        self::assertSame('/komisi/permintaan', theme_nav_active($items, '/komisi/permintaan/5'));
        self::assertSame('/komisi', theme_nav_active($items, '/komisi/123'));
        self::assertSame('/gudang', theme_nav_active($items, '/gudang/barang'));
        self::assertSame('/gudang/opname', theme_nav_active($items, '/gudang/opname'));
        self::assertSame('/invoice', theme_nav_active($items, '/invoice/2/edit'));
        self::assertSame('/laporan/spt-pph23', theme_nav_active($items, '/laporan/spt-pph23'));
        self::assertSame('/jamaah', theme_nav_active($items, '/jamaah'), '/jamaahx tidak boleh cocok');
    }

    public function testInitialsTakeFirstLettersOfTwoWords(): void
    {
        self::assertSame('AU', theme_initials('Admin Uji'));
        self::assertSame('MY', theme_initials('  muhammad   yusuf '));
        self::assertSame('A', theme_initials('Admin'), 'satu kata → satu huruf');
        self::assertSame('A', theme_initials(''), 'kosong → "A" (avatar tak pernah kosong)');
        self::assertSame('مع', theme_initials('محمد علي'), 'huruf awal dua kata digabung tanpa spasi');
    }

    public function testAssetUrlCarriesFileVersion(): void
    {
        $file = themes_dir() . '/adminlte/bridge.css';
        self::assertSame('/themes/adminlte/bridge.css?v=' . filemtime($file), theme_asset('adminlte', 'bridge.css'));
        self::assertSame('/themes/adminlte/bridge.css?v=' . filemtime($file), theme_asset('adminlte', '/bridge.css'), 'garis miring depan dibuang');
        self::assertStringEndsWith('?v=' . MHUTU_ASSET_VER, theme_asset('gentelella', 'tidak-ada.css'), 'berkas tak ada → versi aplikasi');
    }

    public function testJsonIsSafeToEmbedInScriptTag(): void
    {
        $data = ['t' => '</script><img src=x onerror=alert(1)>', 'q' => 'a"b&c\'d<e>', 'ar' => 'عُمْرَة', 'n' => 1];
        $json = theme_json($data);
        self::assertStringNotContainsString('<', $json);
        self::assertStringNotContainsString('>', $json);
        self::assertStringNotContainsString('&', $json);
        self::assertSame($data, json_decode($json, true, 512, JSON_THROW_ON_ERROR));
        self::assertSame('{}', theme_json(["\xB1\x31" => 'x']), 'UTF-8 tak valid → objek kosong, bukan false');
    }

    /** Tema terdaftar yang layoutnya hilang → shell tema bawaan + isi tetap tampil (panel tak pernah blank). */
    public function testLayoutFallsBackToBuiltInWhenThemeLayoutGoesMissing(): void
    {
        $dir = themes_dir() . '/zzunit';
        try {
            mkdir($dir);
            file_put_contents($dir . '/manifest.php', "<?php return ['name' => 'Tema Uji', 'version' => '0.0.1'];\n");
            file_put_contents($dir . '/layout.php', "<?php echo 'LAYOUT-TEMA-UJI';\n");
            theme_registry_reset();
            self::assertTrue(theme_valid('zzunit'), 'terdaftar selama layout.php ada');

            unlink($dir . '/layout.php');          // "deploy gagal": layout hilang setelah registri dibaca
            $_SESSION['admin_theme'] = 'zzunit';
            self::assertSame('zzunit', theme_active());
            $out = self::capture(static fn () => theme_layout('<p>ISI-KONTEN</p>', ['title' => 'Judul Uji']));
            self::assertStringNotContainsString('LAYOUT-TEMA-UJI', $out);
            self::assertStringContainsString('ISI-KONTEN', $out, 'isi halaman tetap dirender');
            self::assertStringContainsString('Judul Uji', $out);
            self::assertStringContainsString(MHUTU_CODENAME, $out, 'shell tema bawaan yang dipakai');

            theme_registry_reset();
            self::assertFalse(theme_valid('zzunit'), 'registri dibangun ulang → tema tanpa layout dilewati');
        } finally {
            @unlink($dir . '/layout.php');
            @unlink($dir . '/manifest.php');
            @rmdir($dir);
            theme_registry_reset();
        }
    }

    public function testExternalThemesRenderTheirOwnShellAndAuthPage(): void
    {
        foreach (['adminlte' => 'app-wrapper', 'gentelella' => 'gentelella-shell-config'] as $id => $marker) {
            $_SESSION['admin_theme'] = $id;
            $shell = self::capture(static fn () => theme_layout('<p>ISI-SHELL</p>', ['title' => 'Uji Shell']));
            self::assertStringContainsString($marker, $shell, "$id: shell milik tema");
            self::assertStringContainsString('ISI-SHELL', $shell);
            self::assertStringContainsString('Uji Shell', $shell);

            $auth = self::capture(static fn () => theme_layout('<p>ISI-LOGIN</p>', ['title' => 'Masuk'], 'auth'));
            self::assertStringContainsString('ISI-LOGIN', $auth);
            self::assertStringNotContainsString($marker, $auth, "$id: halaman login tanpa shell admin");
        }
    }
}
