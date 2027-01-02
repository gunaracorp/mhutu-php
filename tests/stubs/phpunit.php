<?php
/**
 * MHUTU — stub PHPUnit untuk PHPStan (BUKAN kode runtime, tidak pernah dimuat aplikasi)
 * ───────────────────────────────────────────────────────────────────────────────
 * Uji unit dijalankan dari phpunit.phar resmi (tanpa Composer). PHAR PHPUnit 11 tidak bisa
 * dipindai PHPStan, jadi deklarasi minimal di bawah membuat analisis statis mengenal metode
 * yang dipakai tests/unit. Metode uji yang dipakai harus tercantum di sini — kalau tidak,
 * PHPStan melaporkan "undefined method" dan stub ini perlu dilengkapi.
 */
namespace PHPUnit\Framework;

class TestCase
{
    protected function setUp(): void
    {
    }

    protected function tearDown(): void
    {
    }

    /** @never-return */
    public function expectException(string $exception): void
    {
    }

    public static function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
    }

    public static function assertNotSame(mixed $expected, mixed $actual, string $message = ''): void
    {
    }

    public static function assertTrue(mixed $condition, string $message = ''): void
    {
    }

    public static function assertFalse(mixed $condition, string $message = ''): void
    {
    }

    public static function assertNull(mixed $actual, string $message = ''): void
    {
    }

    public static function assertCount(int $expectedCount, iterable $haystack, string $message = ''): void
    {
    }

    public static function assertContains(mixed $needle, iterable $haystack, string $message = ''): void
    {
    }

    public static function assertNotContains(mixed $needle, iterable $haystack, string $message = ''): void
    {
    }

    public static function assertArrayHasKey(mixed $key, array $array, string $message = ''): void
    {
    }

    public static function assertArrayNotHasKey(mixed $key, array $array, string $message = ''): void
    {
    }

    public static function assertNotEmpty(mixed $actual, string $message = ''): void
    {
    }

    public static function assertFileExists(string $filename, string $message = ''): void
    {
    }

    public static function assertIsArray(mixed $actual, string $message = ''): void
    {
    }

    public static function assertIsBool(mixed $actual, string $message = ''): void
    {
    }

    public static function assertIsString(mixed $actual, string $message = ''): void
    {
    }

    public static function assertIsInt(mixed $actual, string $message = ''): void
    {
    }

    public static function assertLessThanOrEqual(mixed $expected, mixed $actual, string $message = ''): void
    {
    }

    public static function assertGreaterThan(mixed $expected, mixed $actual, string $message = ''): void
    {
    }

    public static function assertGreaterThanOrEqual(mixed $expected, mixed $actual, string $message = ''): void
    {
    }

    public static function assertStringContainsString(string $needle, string $haystack, string $message = ''): void
    {
    }

    public static function assertStringNotContainsString(string $needle, string $haystack, string $message = ''): void
    {
    }

    public static function assertStringStartsWith(string $prefix, string $string, string $message = ''): void
    {
    }

    public static function assertStringEndsWith(string $suffix, string $string, string $message = ''): void
    {
    }

    public static function assertMatchesRegularExpression(string $pattern, string $string, string $message = ''): void
    {
    }
}
