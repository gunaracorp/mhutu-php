<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Aset UI per halaman (admin_extra_assets() di app/helpers.php, v3.6.0): pustaka DataTables/Tom
 * Select hanya dimuat bila halaman memuat penandanya; semua <script> tunda (defer); berkas yang
 * dirujuk benar-benar ada; penanda di view hanya boleh menempel pada <table>/<select> yang tepat.
 */
final class UiAssetsTest extends TestCase
{
    private const TANPA = '<p>Dashboard</p><table class="tbl"><tr><th>Nama</th></tr></table>'
        . '<select name="x"><option>1</option></select><a href="/x">data</a>';

    public function testTanpaPenandaTakMemuatApaPun(): void
    {
        self::assertSame('', admin_extra_assets(self::TANPA), 'tabel/select biasa tanpa penanda: nol aset tambahan');
        self::assertSame('', admin_extra_assets(''), 'konten kosong');
    }

    public function testPenandaTabelMemuatDataTablesSajaDalamUrutanBenar(): void
    {
        $out = admin_extra_assets('<table class="tbl" data-mhutu-table>');
        self::assertStringContainsString('<link rel="stylesheet" href="/assets/vendor/datatables/dataTables.dataTables.min.css?v=3.1.8">', $out);
        self::assertStringContainsString('<script src="/assets/vendor/datatables/dataTables.min.js?v=3.1.8" defer></script>'
            . '<script src="/assets/vendor/datatables/dataTables.dataTables.min.js?v=3.1.8" defer></script>'
            . '<script src="/assets/js/tables.js?v=' . MHUTU_ASSET_VER . '" defer></script>', $out, 'CSS → mesin → integrasi gaya → skrip MHUTU (berurutan, semua tunda)');
        self::assertStringNotContainsString('tom-select', $out);
        self::assertStringNotContainsString('selects.js', $out);
        self::assertSame($out, admin_extra_assets('<table class="tbl" data-mhutu-table="urut">'), 'mode "urut" memuat aset yang sama');
    }

    public function testPenandaSelectMemuatTomSelectSaja(): void
    {
        $out = admin_extra_assets('<select name="akun" data-mhutu-select><option>1</option></select>');
        self::assertSame('<link rel="stylesheet" href="/assets/vendor/tom-select/tom-select.default.min.css?v=2.7.0">'
            . '<script src="/assets/vendor/tom-select/tom-select.base.min.js?v=2.7.0" defer></script>'
            . '<script src="/assets/js/selects.js?v=' . MHUTU_ASSET_VER . '" defer></script>', $out);
        self::assertStringNotContainsString('datatables', $out);
        self::assertStringNotContainsString('tables.js', $out);
    }

    public function testDuaPenandaSemuaSkripTunda(): void
    {
        $out = admin_extra_assets('<table data-mhutu-table></table><select data-mhutu-select></select>');
        self::assertSame(5, preg_match_all('~<script\b~', $out), '5 skrip');
        self::assertSame(0, preg_match_all('~<script(?![^>]*\bdefer\b)~', $out), 'tiap skrip tunda — tidak memblok render');
        self::assertSame(2, preg_match_all('~<link\b~', $out), '2 lembar gaya');
        self::assertGreaterThan(strpos($out, 'dataTables.min.js'), strpos($out, 'tables.js'), 'pustaka sebelum skrip pemakai');
        self::assertGreaterThan(strpos($out, 'tom-select.base.min.js'), strpos($out, 'selects.js'), 'pustaka sebelum skrip pemakai');
    }

    public function testBerkasYangDirujukAdaDiRepo(): void
    {
        $out = admin_extra_assets('data-mhutu-table data-mhutu-select');
        preg_match_all('~(?:href|src)="/([^"?]+)~', $out, $m);
        $files = array_values(array_unique($m[1]));
        self::assertCount(7, $files);
        self::assertSame([
            'assets/vendor/datatables/dataTables.dataTables.min.css', 'assets/vendor/datatables/dataTables.min.js',
            'assets/vendor/datatables/dataTables.dataTables.min.js', 'assets/js/tables.js',
            'assets/vendor/tom-select/tom-select.default.min.css', 'assets/vendor/tom-select/tom-select.base.min.js',
            'assets/js/selects.js',
        ], $files, 'jalur relatif akar situs, tanpa CDN — urutan sama dengan keluaran');
        foreach ($files as $f) {
            self::assertFileExists(MHUTU_ROOT . '/' . $f, $f);
        }
    }

    public function testPenandaDiViewHanyaPadaElemenYangTepat(): void
    {
        $nTable = 0;
        $nSelect = 0;
        foreach (glob(MHUTU_ROOT . '/admin/views/*.php') ?: [] as $file) {
            $src = (string)file_get_contents($file);
            $name = basename($file);
            // data-mhutu-select hanya boleh menempel pada <select> — selain itu aset tak akan berguna
            if (str_contains($src, 'data-mhutu-select')) {
                self::assertSame(substr_count($src, 'data-mhutu-select'), preg_match_all('~<select\b[^>]*\bdata-mhutu-select\b~', $src), $name . ': penanda select bukan pada <select>');
                $nSelect += (int)preg_match_all('~<select\b[^>]*\bdata-mhutu-select\b~', $src);
            }
            // data-mhutu-table hanya pada <table class="tbl"> (dengan atau tanpa mode)
            if (str_contains($src, 'data-mhutu-table')) {
                self::assertSame(substr_count($src, 'data-mhutu-table'), preg_match_all('~<table\b[^>]*\bdata-mhutu-table(?:="urut")?\b[^>]*>~', $src), $name . ': penanda tabel bukan pada <table>');
                self::assertSame(1, preg_match_all('~<table\b[^>]*\bdata-mhutu-table~', $src), $name . ': satu tabel per halaman yang ditandai (lihat admin_extra_assets: per halaman)');
                self::assertSame(1, preg_match_all('~<table\b[^>]*\bclass="tbl"[^>]*\bdata-mhutu-table\b~', $src), $name . ': tabel bertanda wajib berkelas .tbl');
                $nTable++;
            }
        }
        self::assertGreaterThanOrEqual(25, $nTable, 'penanda tabel terpasang pada puluhan halaman daftar');
        self::assertGreaterThanOrEqual(9, $nSelect, 'penanda select terpasang pada formulir dengan daftar panjang');
    }

    public function testPenandaDitemukanDiManaPunDalamIsiTetapiYangMiripTakMemicu(): void
    {
        // isi halaman hasil render: penanda di mana pun di dalamnya (tabel maupun select) cukup untuk memuat aset
        $out = admin_extra_assets('<div class="panel"><table class="tbl" data-mhutu-table="urut"><tr><th>A</th></tr></table></div>');
        self::assertStringContainsString('tables.js', $out);
        // string yang mirip penanda tetapi bukan — tidak boleh memicu (hindari pemuatan aset yang tak dipakai)
        self::assertSame('', admin_extra_assets('<p>data-mhutu-tabel</p><p>data-table-mhutu</p>'));
    }
}
