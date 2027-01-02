<?php
/**
 * MHUTU — Uji keutuhan pustaka/aset di-vendor (CLI; juga dijalankan CI).
 *
 *   php tests/vendor-check.php        → keluar 0 bila semua berkas cocok
 *
 * Tiap folder vendor pun daftar SHA256SUMS.json: jalur berkas => {sha256, blob_sha1?};
 * kunci berawalan "_" (mis. _meta: asal-usul) dilewati. Yang diperiksa:
 *   (1) SHA-256 tiap berkas;
 *   (2) bila ada, hash blob Git (SHA-1 atas "blob <ukuran>\0<isi>") — hash yang tercatat di tree
 *       resmi tag upstream (PHPMailer), dihitung ulang di sini tanpa git;
 *   (3) tidak ada berkas asing di luar daftar (kecuali SHA256SUMS.json dan README.md milik MHUTU).
 * Vendor: PHPMailer + FPDF (app/lib, hash blob Git tree resmi tag), ECharts + DataTables + Tom Select
 * (assets/vendor, tarball npm: integrity sha512 + shasum) — asal tiap vendor tercatat di _meta SHA256SUMS.json.
 * Menjamin berkas yang dimuat halaman persis yang diperiksa.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { // tak boleh dijalankan lewat web (bila repo diterapkan utuh)
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);
$vendors = [ // dir vendor (relatif akar repo) => daftar berkas yang diizinkan tak terdaftar
    'app/lib/PHPMailer' => ['SHA256SUMS.json', 'README.md', '.htaccess'],
    'assets/vendor/echarts' => ['SHA256SUMS.json', 'README.md'],
    'assets/vendor/datatables' => ['SHA256SUMS.json', 'README.md'],
    'assets/vendor/tom-select' => ['SHA256SUMS.json', 'README.md'],
    'app/lib/fpdf' => ['SHA256SUMS.json', 'README.md', 'README-MHUTU.md'], // README.md = milik upstream
];
$bad = 0;
$total = 0;
foreach ($vendors as $rel => $allowed) {
    $dir = $root . '/' . $rel;
    $sums = is_file($dir . '/SHA256SUMS.json') ? json_decode((string)file_get_contents($dir . '/SHA256SUMS.json'), true) : null;
    if (!is_array($sums) || $sums === []) {
        echo 'GAGAL     ', $rel, ": SHA256SUMS.json hilang/rusak\n";
        $bad++;
        continue;
    }
    $listed = [];
    foreach ($sums as $path => $meta) {
        if (str_starts_with((string)$path, '_') || !is_array($meta)) {
            continue; // _meta = asal-usul, bukan berkas
        }
        $total++;
        $listed[$path] = true;
        $file = $dir . '/' . $path;
        if (!is_file($file)) {
            echo 'HILANG    ', $rel, '/', $path, "\n";
            $bad++;
            continue;
        }
        $content = (string)file_get_contents($file);
        $ok256 = hash_equals(strtolower((string)($meta['sha256'] ?? '')), hash('sha256', $content));
        $okBlob = !isset($meta['blob_sha1']) || hash_equals(strtolower((string)$meta['blob_sha1']), hash('sha1', 'blob ' . strlen($content) . "\0" . $content));
        if ($ok256 && $okBlob) {
            echo 'OK        ', $rel, '/', $path, isset($meta['blob_sha1']) ? ' (sha256 + blob git)' : '', "\n";
            continue;
        }
        echo 'BEDA      ', $rel, '/', $path, ' (sha256 ', $ok256 ? 'ok' : 'x', ', blob ', $okBlob ? 'ok' : 'x', ")\n";
        $bad++;
    }
    // berkas asing: ada di folder vendor tapi tak terdaftar (bukan dari rilis resmi)
    $extra = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $r = substr($f->getPathname(), strlen($dir) + 1);
        if (!isset($listed[$r]) && !in_array($r, $allowed, true)) {
            echo 'ASING     ', $rel, '/', $r, " (tak ada di SHA256SUMS.json)\n";
            $extra++;
        }
    }
    $bad += $extra;
}
echo $bad === 0 ? "OK: $total berkas vendor utuh (" . count($vendors) . " vendor; SHA-256 + hash blob Git bila ada)\n" : "GAGAL: $bad berkas beda/hilang/asing dari $total terdaftar\n";
exit($bad === 0 ? 0 : 1);
