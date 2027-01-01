<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * hijri_hint() (app/helpers.php) — penanda tanggal Hijriah. Server hanya menaruh tanggal ISO
 * dan teksnya diisi di browser (assets/js/hijri.js, Intl Umm al-Qura); kontraknya:
 * tanggal kosong/tak valid → tanpa markup, tanggal sah → ISO harfiah + pemisah yang di-escape.
 */
final class HijriTest extends TestCase
{
    public function testEmptyOrInvalidDateGivesNoMarkup(): void
    {
        self::assertSame('', hijri_hint(null), 'null (mis. returnDate kosong)');
        self::assertSame('', hijri_hint(''), 'string kosong');
        self::assertSame('', hijri_hint('0000-00-00'), 'tanggal nol MySQL');
        self::assertSame('', hijri_hint('bukan tanggal'));
        self::assertSame('', hijri_hint('2027-13-40'), 'bulan/hari di luar jangkauan');
    }

    public function testMarkerCarriesIsoDateAndEscapedPrefix(): void
    {
        self::assertSame(
            '<small class="hijri" lang="id" data-hijri="2027-02-01" data-prefix=" · "'
            . ' title="Perkiraan kalender Hijriah (Umm al-Qura); tanggal resmi mengikuti keputusan Kemenag"></small>',
            hijri_hint('2027-02-01 06:00:00'),
            'jam menit diabaikan: hanya tanggal ISO yang dikirim, tanpa teks (diisi browser)',
        );
        self::assertStringContainsString('data-prefix="&quot;x&quot;"', hijri_hint('2027-02-01', '"x"'), 'pemisah di-escape — teks, bukan HTML');
        self::assertStringContainsString('data-prefix=""', hijri_hint('2027-02-01', ''), 'tanpa pemisah (baris kedua di tabel)');
        self::assertSame('2027-05-02', $this->isoOf(hijri_hint('2027-05-02')), 'tanggal seed: 2 Mei 2027');
    }

    public function testMarkerDayMatchesTanggalIdForTheSameString(): void
    {
        // keduanya membaca string yang sama → hari yang sama, dari tengah malam menjelang malam berikutnya
        foreach (['2027-02-13 00:00:00', '2027-02-13 06:30:00', '2027-02-13 23:59:00', '2027-02-13'] as $dt) {
            self::assertSame('2027-02-13', $this->isoOf(hijri_hint($dt)), "ISO penanda untuk $dt");
            self::assertSame('13 Februari 2027', tanggal_id($dt), "tanggal Masehi yang tampil di sampingnya ($dt)");
        }
    }

    public function testCombinedOutputIsTanggalIdPlusMarker(): void
    {
        self::assertSame(
            '1 Februari 2027<small class="hijri" lang="id" data-hijri="2027-02-01" data-prefix=" · "'
            . ' title="Perkiraan kalender Hijriah (Umm al-Qura); tanggal resmi mengikuti keputusan Kemenag"></small>',
            tanggal_id_hijri('2027-02-01 06:00:00'),
            'satu ekspresi = tanggal Masehi ter-escape + penanda (jumlah bacaan variabel template tak bertambah)',
        );
        // 23:59 tak boleh bergeser ke hari berikutnya; pemisah kosong (baris kedua di tabel)
        self::assertSame(
            '28 Februari 2027<small class="hijri" lang="id" data-hijri="2027-02-28" data-prefix=""'
            . ' title="Perkiraan kalender Hijriah (Umm al-Qura); tanggal resmi mengikuti keputusan Kemenag"></small>',
            tanggal_id_hijri('2027-02-28 23:59:00', ''),
        );
        self::assertSame('—', tanggal_id_hijri(null), 'tanggal kosong → hanya tanda pisah, tanpa penanda');
    }

    private function isoOf(string $markup): string
    {
        self::assertMatchesRegularExpression('/data-hijri="(\d{4}-\d{2}-\d{2})"/', $markup, 'penanda memuat data-hijri ISO');
        preg_match('/data-hijri="(\d{4}-\d{2}-\d{2})"/', $markup, $m);

        return $m[1];
    }
}
