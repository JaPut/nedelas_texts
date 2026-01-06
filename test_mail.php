<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/mailer.php';

header('Content-Type: text/plain; charset=utf-8');

echo "OpenSSL loaded: " . (extension_loaded('openssl') ? "YES" : "NO") . PHP_EOL;
echo "SMTP: " . SMTP_HOST . ":" . SMTP_PORT . " enc=" . SMTP_ENCRYPTION . PHP_EOL;

// Ātrs socket tests (lai saprastu vai vispār var pieslēgties)
$target = (SMTP_PORT == 465 && SMTP_ENCRYPTION === 'ssl')
  ? "ssl://" . SMTP_HOST . ":" . SMTP_PORT
  : SMTP_HOST . ":" . SMTP_PORT;

echo "Socket test to: {$target}" . PHP_EOL;
$fp = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
if (!$fp) {
  echo "SOCKET FAIL: {$errno} {$errstr}" . PHP_EOL;
  exit;
}
fclose($fp);
echo "SOCKET OK" . PHP_EOL;

// Reāls e-pasta tests
$to = 'lazdu@lazdu.com'; // vari ielikt arī savu citu e-pastu testam
$ok = send_mail($to, 'TEST SMTP ' . date('Y-m-d H:i:s'), '<p>SMTP tests ✅</p>');

echo $ok ? "MAIL OK\n" : "MAIL FAIL\n";
