<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — Data grafik dashboard (v3.5.0) — di atas Apache ECharts
 * ═══════════════════════════════════════════════════════════════
 * Server hanya menyusun DATA (JSON) dan grafik fallback SVG; yang menggambar
 * adalah assets/js/charts.js memakai ECharts di-vendor (assets/vendor/echarts).
 * Tanpa JS/ECharts, view tetap menampilkan SVG buatan sendiri — ECharts penyempurnaan
 * bertahap, bukan syarat. Tidak ada nilai dari pengguna masuk ke sini.
 */

declare(strict_types=1);

/** Nama bulan pendek Indonesia utk label sumbu (1 → "Jan"). */
function chart_bulan_pendek(int $bulan): string
{
    $nama = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    return $nama[$bulan] ?? '?';
}

/** Tanggal ISO → label pendek "2 Jan" (tanpa tahun). */
function chart_label_hari(string $iso): string
{
    if (strlen($iso) < 10) {
        return $iso;
    }

    return (int)substr($iso, 8, 2) . ' ' . chart_bulan_pendek((int)substr($iso, 5, 2));
}

/**
 * JSON aman untuk disematkan di dalam <script type="application/json"> di HTML:
 * `<`, `>`, `&`, `'`, `"` di-escape (\u003C dsb.) sehingga tak bisa menutup tag script.
 */
function chart_json(array $data): string
{
    $json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    return is_string($json) ? $json : '{}';
}

/**
 * Spesifikasi grafik tren dari deret admin_trend_series(): sumbu kategori (label hari) +
 * dua deret rupiah — nilai booking dan pembayaran ter-rekonsiliasi.
 *
 * @param list<array<string, mixed>> $series
 * @return array{type: string, x: list<string>, series: list<array{name: string, data: list<int>}>, unit: string}
 */
function chart_trend_spec(array $series): array
{
    return [
        'type'   => 'trend',
        'x'      => array_map(static fn(array $r): string => chart_label_hari((string)$r['d']), $series),
        'series' => [
            ['name' => 'Nilai booking', 'data' => array_map(static fn(array $r): int => (int)$r['total'], $series)],
            ['name' => 'Pembayaran diterima', 'data' => array_map(static fn(array $r): int => (int)$r['paid'], $series)],
        ],
        'unit'   => 'IDR',
    ];
}

/**
 * Spesifikasi grafik donat status booking (dari admin_booking_status_counts()).
 * `key` dipakai charts.js untuk warna semantik dari variabel CSS tema.
 *
 * @param array<string, int> $counts
 * @return array{type: string, data: list<array{name: string, value: int, key: string}>, unit: string}
 */
function chart_status_spec(array $counts): array
{
    $labels = ['completed' => 'Selesai', 'confirmed' => 'Terkonfirmasi', 'pending_payment' => 'Menunggu bayar', 'draft' => 'Draf', 'cancelled' => 'Dibatalkan'];
    $data = [];
    foreach ($labels as $key => $label) {
        if (($counts[$key] ?? 0) > 0) {
            $data[] = ['name' => $label, 'value' => (int)$counts[$key], 'key' => $key];
        }
    }
    foreach ($counts as $status => $n) {
        if (!isset($labels[$status]) && $n > 0) { // status tak dikenal: tetap tampil, warna abu
            $data[] = ['name' => (string)$status, 'value' => (int)$n, 'key' => 'other'];
        }
    }

    return ['type' => 'donut', 'data' => $data, 'unit' => 'booking'];
}

/** Format rupiah ringkas utk teks/atribut fallback: "Rp 12,5 jt", "Rp 142 jt", "Rp 1,25 M". */
function chart_rp_ringkas(int|float $n): string
{
    $n = (float)$n;
    $fmt = static fn(float $v): string => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
    if ($n >= 1e9) {
        return 'Rp ' . $fmt($n / 1e9) . ' M';
    }
    if ($n >= 1e6) {
        return 'Rp ' . $fmt($n / 1e6) . ' jt';
    }
    if ($n >= 1e3) {
        return 'Rp ' . $fmt($n / 1e3) . ' rb';
    }

    return 'Rp ' . $fmt($n);
}
