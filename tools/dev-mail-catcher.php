<?php
/**
 * tools/dev-mail-catcher.php
 *
 * Minimaler SMTP-Server NUR für die lokale Entwicklung (wie Mailpit, mit
 * Bordmitteln). Nimmt E-Mails auf 127.0.0.1:1025 an, zeigt eine kurze
 * Zusammenfassung und legt jede Nachricht als Datei in
 * %TEMP%/sv-mails/ ab. Danach mit STRG+C beenden.
 *
 * Wichtig: Keine Auth, keine TLS, nur für localhost. Niemals öffentlich
 * betreiben und niemals auf einem Server einsetzen.
 *
 * Usage (CLI): php tools/dev-mail-catcher.php [port]
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$port = (int) ($argv[1] ?? 1025);
$outDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'sv-mails';
if (!is_dir($outDir)) {
    mkdir($outDir, 0770, true);
}

$server = @stream_socket_server('tcp://127.0.0.1:' . $port, $errno, $errstr);
if (!$server) {
    fwrite(STDERR, "Kann Port $port nicht öffnen: $errstr\n");
    exit(1);
}
echo "Lokaler SMTP-Catcher auf 127.0.0.1:$port – Nachrichten landen in $outDir\n";

$counter = 0;
/* 86400 s statt 0: bei stream_socket_accept wartet 0 NICHT unendlich, sondern kehrt sofort zurück. */
while ($conn = @stream_socket_accept($server, 86400)) {
    $counter++;
    fwrite($conn, "220 sv-dev-catcher ESMTP ready\r\n");
    $dataMode = false;
    $buffer = '';
    $from = '';
    $to = '';
    while (($line = fgets($conn, 65536)) !== false) {
        $line = rtrim($line, "\r\n");
        if ($dataMode) {
            if ($line === '.') {
                $file = $outDir . DIRECTORY_SEPARATOR . date('His') . '-' . $counter . '.eml';
                file_put_contents($file, $buffer);
                echo "[Mail $counter] From: " . ($from ?: '?') . "  To: " . ($to ?: '?') . "  -> $file (" . strlen($buffer) . " bytes)\n";
                fwrite($conn, "250 OK queued as $counter\r\n");
                $dataMode = false;
                $buffer = '';
            } else {
                $buffer .= $line . "\r\n";
            }
            continue;
        }
        $cmd = strtoupper(substr($line, 0, 4));
        if ($cmd === 'EHLO' || $cmd === 'HELO') {
            fwrite($conn, "250-sv-dev-catcher\r\n250 SIZE 26214400\r\n");
        } elseif (strncasecmp($line, 'MAIL FROM', 9) === 0) {
            $from = $line;
            fwrite($conn, "250 OK\r\n");
        } elseif (strncasecmp($line, 'RCPT TO', 7) === 0) {
            $to = $line;
            fwrite($conn, "250 OK\r\n");
        } elseif ($cmd === 'DATA') {
            fwrite($conn, "354 End with <CRLF>.<CRLF>\r\n");
            $dataMode = true;
        } elseif ($cmd === 'QUIT') {
            fwrite($conn, "221 Bye\r\n");
            break;
        } elseif ($cmd === 'RSET') {
            $from = ''; $to = '';
            fwrite($conn, "250 OK\r\n");
        } elseif ($cmd === 'NOOP') {
            fwrite($conn, "250 OK\r\n");
        } else {
            fwrite($conn, "250 OK\r\n");
        }
    }
    fclose($conn);
}
