<?php

declare(strict_types=1);

namespace Mhutu\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Rantai audit tamper-evident (app/helpers.php: audit(), audit_verify_chain()).
 * hash = sha256(prevHash '#' kanon); baris lama tak pernah berubah.
 */
final class AuditChainTest extends TestCase
{
    /** @return array<string, mixed> baris rantai terakhir */
    private static function lastRow(): array
    {
        $row = db()->query('SELECT * FROM audit_events WHERE tenantId=1 AND hash IS NOT NULL ORDER BY entryNo DESC LIMIT 1')->fetch();
        self::assertIsArray($row, 'harus ada minimal satu baris rantai');

        return $row;
    }

    /** @return array<string, mixed> baris rantai dengan entryNo tertentu */
    private static function rowWithEntryNo(int $entryNo): array
    {
        $st = db()->prepare('SELECT * FROM audit_events WHERE tenantId=1 AND hash IS NOT NULL AND entryNo=?');
        $st->execute([$entryNo]);
        $row = $st->fetch();
        self::assertIsArray($row, "baris entryNo $entryNo harus ada");

        return $row;
    }

    /** Pulihkan satu baris secara utuh (semua kolom, termasuk id) setelah diubah/dihapus. */
    private static function restoreRow(array $row): void
    {
        $cols = implode(',', array_map(static fn (string $k): string => "`$k`", array_keys($row)));
        $marks = rtrim(str_repeat('?,', count($row)), ',');
        db()->prepare("DELETE FROM audit_events WHERE id=?")->execute([(int)$row['id']]);
        db()->prepare("INSERT INTO audit_events ($cols) VALUES ($marks)")->execute(array_values($row));
    }

    protected function setUp(): void
    {
        $_SESSION = [];
        settings_reset();
        // Seed TIDAK menulis event audit (hanya tindakan nyata) → uji cukup sendiri: ≥ 3 baris rantai.
        // Ditempel nomor urut berkelanjutan; 'seed' di sini = menyiapkan data uji, bukan seed_data().
        $st = audit_verify_chain();
        self::assertSame($st['total'], $st['checked'], 'DB uji harus punya rantai utuh sebelum tiap uji');
        self::assertTrue($st['ok']);
        for ($i = (int)$st['total']; $i < 3; $i++) {
            audit('UNIT_SETUP', 'TestCase', $i, 'menyiapkan baris rantai untuk uji');
        }
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        settings_reset();
    }

    public function testAuditAppendsAndChainStaysIntact(): void
    {
        $before = (int)self::lastRow()['entryNo'];
        audit('UNIT_TEST', 'TestCase', 1, 'tambahan satu');
        $row = self::lastRow();
        self::assertSame($before + 1, (int)$row['entryNo'], 'nomor urut bertambah satu');
        self::assertSame('UNIT_TEST', $row['actionCode']);
        self::assertSame('TestCase', $row['subjectType']);
        self::assertSame('sistem', $row['actorName'], 'tanpa sesi login → aktor "sistem"');
        self::assertSame('SYSTEM', $row['actorRole']);
        self::assertSame(64, strlen((string)$row['hash']), 'hash sha256 heksadesimal');

        $_SESSION['admin_name'] = 'Admin Uji';
        $_SESSION['admin_role'] = 'DIREKTUR';
        audit('UNIT_TEST', 'TestCase', 2, 'tambahan dua');
        $row2 = self::lastRow();
        self::assertSame('Admin Uji', $row2['actorName']);
        self::assertSame('DIREKTUR', $row2['actorRole']);
        self::assertSame($row['hash'], $row2['prevHash'], 'prevHash = hash baris sebelumnya');

        $st = audit_verify_chain();
        self::assertTrue($st['ok']);
        self::assertSame($before + 2, $st['checked']);
        self::assertSame($st['total'], $st['checked']);
    }

    public function testTamperedSummaryIsDetected(): void
    {
        audit('UNIT_TEST', 'TestCase', 3, 'ringkasan asli');
        $row = self::lastRow();
        try {
            db()->prepare("UPDATE audit_events SET summary='dimodifikasi' WHERE id=?")->execute([(int)$row['id']]);
            $st = audit_verify_chain();
            self::assertFalse($st['ok']);
            self::assertSame((int)$row['entryNo'], $st['broken_at'], 'posisi putus = baris yang diubah');
        } finally {
            self::restoreRow($row);
        }
        self::assertTrue(audit_verify_chain()['ok'], 'pulih → rantai utuh lagi');
    }

    public function testTamperedHashIsDetected(): void
    {
        audit('UNIT_TEST', 'TestCase', 4, 'hash asli');
        $row = self::lastRow();
        try {
            db()->prepare('UPDATE audit_events SET hash=? WHERE id=?')->execute([str_repeat('0', 64), (int)$row['id']]);
            $st = audit_verify_chain();
            self::assertFalse($st['ok']);
            self::assertSame((int)$row['entryNo'], $st['broken_at']);
        } finally {
            self::restoreRow($row);
        }
        self::assertTrue(audit_verify_chain()['ok']);
    }

    public function testDeletedMiddleEventIsDetected(): void
    {
        // pastikan ≥ 3 baris, lalu hapus baris kedua
        audit('UNIT_TEST', 'TestCase', 5, 'awal');
        audit('UNIT_TEST', 'TestCase', 6, 'tengah');
        audit('UNIT_TEST', 'TestCase', 7, 'akhir');
        $first = (int)self::rowWithEntryNo(1)['entryNo'];
        $second = self::rowWithEntryNo($first + 1);
        try {
            db()->prepare('DELETE FROM audit_events WHERE id=?')->execute([(int)$second['id']]);
            $st = audit_verify_chain();
            self::assertFalse($st['ok']);
            self::assertSame($first + 2, $st['broken_at'], 'putus terdeteksi di baris SETELAH yang dihapus (prevHash tak cocok)');
        } finally {
            self::restoreRow($second);
        }
        self::assertTrue(audit_verify_chain()['ok']);
    }

    public function testLegacyRowWithoutHashIsIgnored(): void
    {
        $total = audit_verify_chain()['total'];
        db()->prepare('INSERT INTO audit_events (tenantId, actorName, actorRole, actionCode, subjectType, subjectId, correlationId, occurredAt, summary, meta, prevHash, hash, entryNo) VALUES (1,?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, NULL, NULL)')
            ->execute(['legacy', 'SYSTEM', 'LEGACY', 'Migrasi', null, '', date('Y-m-d H:i:s'), 'baris lama tanpa hash']);
        try {
            $st = audit_verify_chain();
            self::assertTrue($st['ok']);
            self::assertSame($total, $st['total'], 'baris tanpa hash tidak masuk rantai');
        } finally {
            db()->exec("DELETE FROM audit_events WHERE actionCode='LEGACY'");
        }
    }

    public function testAuditCanBeSwitchedOffBySetting(): void
    {
        $before = audit_verify_chain()['total'];
        try {
            save_setting('audit_chain_on', '0');
            settings_reset();
            audit('UNIT_TEST', 'TestCase', 9, 'tak boleh tercatat');
            self::assertSame($before, audit_verify_chain()['total'], 'audit_chain_on=0 → tidak menambah baris');
        } finally {
            save_setting('audit_chain_on', '1');
            settings_reset();
        }
        audit('UNIT_TEST', 'TestCase', 10, 'tercatat lagi');
        self::assertSame($before + 1, audit_verify_chain()['total']);
    }

    /** Batasan yang diketahui: rantai tanpa "jangkar" tidak mendeteksi pemotongan EKOR. */
    public function testTailTruncationAloneIsNotDetected(): void
    {
        $tail = self::lastRow();
        try {
            db()->prepare('DELETE FROM audit_events WHERE id=?')->execute([(int)$tail['id']]);
            $st = audit_verify_chain();
            self::assertTrue($st['ok'], 'sisa rantai tetap valid — total berkurang, itulah satu-satunya jejaknya');
            self::assertSame(1, $tail['entryNo'] - $st['total']);
        } finally {
            self::restoreRow($tail);
        }
        self::assertTrue(audit_verify_chain()['ok']);
    }
}
