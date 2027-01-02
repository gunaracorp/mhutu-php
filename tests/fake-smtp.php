<?php
/**
 * MHUTU — SMTP TIRUAN untuk uji end-to-end email (v3.5.0).
 *
 *   php tests/fake-smtp.php [port] [berkas-keluaran]     (CLI; berjalan sampai dihentikan)
 *
 * Melayani satu klien pada satu waktu, tanpa TLS dan tanpa auth. Setiap pesan yang diterima
 * ditambahkan ke berkas JSON: [{mail_from, rcpt_to[], data, at}]. HANYA untuk uji lokal/CI —
 * tidak pernah menerima koneksi dari luar 127.0.0.1.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { // tak boleh dijalankan lewat web (bila repo diterapkan utuh)
    http_response_code(403);
    exit('CLI only');
}

$port = (int)($argv[1] ?? '2525');
$outFile = (string)($argv[2] ?? sys_get_temp_dir() . '/fake-smtp.json');
$server = @stream_socket_server('tcp://127.0.0.1:' . $port, $errno, $errstr);
if ($server === false) {
    fwrite(STDERR, "fake-smtp: tak bisa mendengarkan 127.0.0.1:$port — $errstr\n");
    exit(1);
}
$messages = [];
$save = static function () use (&$messages, $outFile): void {
    file_put_contents($outFile, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
};
$save();
echo "fake-smtp siap di 127.0.0.1:$port → $outFile\n";

while ($conn = @stream_socket_accept($server, 300)) {
    stream_set_timeout($conn, 5);
    fwrite($conn, "220 mhutu-fake-smtp ESMTP ready (UJI SAJA)\r\n");
    $mailFrom = null;
    $rcpt = [];
    while (($line = fgets($conn)) !== false) {
        $line = rtrim($line, "\r\n");
        $verb = strtoupper((string)(strtok($line, ' ') ?: $line));
        switch ($verb) {
            case 'EHLO':
                fwrite($conn, "250-mhutu-fake-smtp\r\n250-8BITMIME\r\n250 SIZE 10485760\r\n");
                break;
            case 'HELO':
                fwrite($conn, "250 mhutu-fake-smtp\r\n");
                break;
            case 'STARTTLS':
                fwrite($conn, "454 TLS tidak tersedia (uji tanpa TLS)\r\n");
                break;
            case 'AUTH':
                fwrite($conn, "535 5.7.8 Autentikasi ditolak oleh tiruan\r\n");
                break;
            case 'MAIL':
                $mailFrom = $line;
                fwrite($conn, "250 OK\r\n");
                break;
            case 'RCPT':
                $rcpt[] = $line;
                fwrite($conn, "250 OK\r\n");
                break;
            case 'DATA':
                fwrite($conn, "354 Akhiri data dengan <CR><LF>.<CR><LF>\r\n");
                $buf = '';
                while (($l = fgets($conn)) !== false) {
                    if ($l === ".\r\n") {
                        break;
                    }
                    $buf .= $l;
                }
                $messages[] = ['mail_from' => $mailFrom, 'rcpt_to' => $rcpt, 'data' => $buf, 'at' => date('c')];
                $save();
                fwrite($conn, "250 OK: masuk antrean tiruan\r\n");
                break;
            case 'QUIT':
                fwrite($conn, "221 Sampai jumpa\r\n");
                break 2;
            default:
                fwrite($conn, "250 OK\r\n");
        }
    }
    fclose($conn);
}
