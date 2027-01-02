<?php
/**
 * MHUTU — Uji keutuhan pustaka di-vendor (CLI; juga dijalankan CI).
 *
 *   php tests/vendor-check.php        → keluar 0 bila semua berkas cocok
 *
 * Tiap berkas di app/lib/PHPMailer dicek terhadap SHA256SUMS.json: (1) SHA-256, dan
 * (2) hash blob Git (SHA-1 atas "blob <ukuran>\0<isi>") — hash yang tercatat di tree resmi
 * tag upstream, dihitung ulang di sini tanpa git. Menjamin berkas yang dimuat persis yang diperiksa.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { // tak boleh dijalankan lewat web (bila repo diterapkan utuh)
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);
$dir = $root . '/app/lib/PHPMailer';
$sums = json_decode((string)file_get_contents($dir . '/SHA256SUMS.json'), true);
if (!is_array($sums) || $sums === []) {
    fwrite(STDERR, "SHA256SUMS.json hilang/rusak\n");
    exit(1);
}
$bad = 0;
foreach ($sums as $path => $meta) {
    $file = $dir . '/' . $path;
    if (!is_file($file)) {
        echo "HILANG     $path\n";
        $bad++;
        continue;
    }
    $content = (string)file_get_contents($file);
    $sha256 = hash('sha256', $content);
    $blob = hash('sha1', 'blob ' . strlen($content) . "\0" . $content);
    $ok256 = hash_equals(strtolower((string)$meta['sha256']), $sha256);
    $okBlob = hash_equals(strtolower((string)$meta['blob_sha1']), $blob);
    if ($ok256 && $okBlob) {
        echo 'OK        ', $path, "\n";
        continue;
    }
    echo 'BEDA      ', $path, ' (sha256 ', $ok256 ? 'ok' : 'x', ', blob ', $okBlob ? 'ok' : 'x', ")\n";
    $bad++;
}
// tak ada berkas lain di src/ yang tak tercatat (berkas asing = bukan dari rilis resmi)
$extra = 0;
foreach (glob($dir . '/src/*.php') ?: [] as $f) {
    $rel = substr($f, strlen($dir) + 1);
    if (!isset($sums[$rel])) {
        echo 'ASING     ', $rel, " (tak ada di SHA256SUMS.json)\n";
        $extra++;
    }
}
$total = count($sums);
echo $bad === 0 && $extra === 0 ? "OK: $total berkas vendor utuh (SHA-256 + hash blob Git)\n" : "GAGAL: $bad beda/hilang, $extra asing dari $total berkas\n";
exit($bad === 0 && $extra === 0 ? 0 : 1);
