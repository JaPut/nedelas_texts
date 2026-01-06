<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Very small SMTP client (no external libs).
 * Supports:
 * - SSL (SMTPS) via tls://host:465 when SMTP_ENCRYPTION='ssl'
 * - STARTTLS via host:587 when SMTP_ENCRYPTION='starttls'
 */
function send_mail(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool {
  return send_mail_advanced($to, $subject, $htmlBody, []);
}

/**
 * Send email with optional attachments.
 * $attachments: [ ['filename'=>'x.sql','mime'=>'application/sql','content'=>(string bytes)], ... ]
 */
function send_mail_advanced(string $to, string $subject, string $htmlBody, array $attachments = []): bool {
  $to = trim($to);
  if ($to === '') return false;

  $boundary = '=_mix_' . bin2hex(random_bytes(8));

  if (!empty($attachments)) {
    $headers = [
      'Date: ' . gmdate('D, d M Y H:i:s') . ' GMT',
      'From: ' . mb_encode_mimeheader(SMTP_FROM_NAME, 'UTF-8') . ' <' . SMTP_FROM_EMAIL . '>',
      'Reply-To: ' . SMTP_FROM_EMAIL,
      'MIME-Version: 1.0',
      'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
    ];

    $parts = [];
    $parts[] =
      "--{$boundary}\r\n" .
      "Content-Type: text/html; charset=UTF-8\r\n" .
      "Content-Transfer-Encoding: base64\r\n\r\n" .
      chunk_split(base64_encode($htmlBody), 76, "\r\n") . "\r\n";

    foreach ($attachments as $att) {
      $filename = $att['filename'] ?? 'attachment.bin';
      $mime = $att['mime'] ?? 'application/octet-stream';
      $content = $att['content'] ?? '';
      $b64 = chunk_split(base64_encode($content), 76, "\r\n");

      $parts[] =
        "--{$boundary}\r\n" .
        "Content-Type: {$mime}; name=\"" . addslashes($filename) . "\"\r\n" .
        "Content-Disposition: attachment; filename=\"" . addslashes($filename) . "\"\r\n" .
        "Content-Transfer-Encoding: base64\r\n\r\n" .
        $b64 . "\r\n";
    }

    $parts[] = "--{$boundary}--\r\n";

    $message = implode("\r\n", $headers) . "\r\n"
             . 'To: <' . $to . ">\r\n"
             . 'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8') . "\r\n\r\n"
             . implode('', $parts);

  } else {
    $headers = [
      'Date: ' . gmdate('D, d M Y H:i:s') . ' GMT',
      'From: ' . mb_encode_mimeheader(SMTP_FROM_NAME, 'UTF-8') . ' <' . SMTP_FROM_EMAIL . '>',
      'Reply-To: ' . SMTP_FROM_EMAIL,
      'MIME-Version: 1.0',
      'Content-Type: text/html; charset=UTF-8',
      'Content-Transfer-Encoding: base64',
    ];

    $body = chunk_split(base64_encode($htmlBody), 76, "\r\n");

    $message = implode("\r\n", $headers) . "\r\n"
             . 'To: <' . $to . ">\r\n"
             . 'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8') . "\r\n\r\n"
             . $body . "\r\n";
  }

// Connect
  $host = SMTP_HOST;
  $port = (int)SMTP_PORT;
  $timeout = 15;

  $transport = ($port === 465 && SMTP_ENCRYPTION === 'ssl') ? 'ssl://' : '';
  $fp = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
  if (!$fp) return false;

  stream_set_timeout($fp, $timeout);

  $read = function() use ($fp): string {
    $data = '';
    while (!feof($fp)) {
      $line = fgets($fp, 515);
      if ($line === false) break;
      $data .= $line;
      // last line begins with code + space
      if (preg_match('/^\d{3} /', $line)) break;
    }
    return $data;
  };

  $send = function(string $cmd) use ($fp): void {
    fwrite($fp, $cmd . "\r\n");
  };

  $expect = function(string $resp, array $codes) : void {
    foreach ($codes as $c) {
      if (preg_match('/^' . preg_quote((string)$c, '/') . '/', trim($resp))) return;
    }
    throw new RuntimeException('SMTP unexpected response: ' . trim($resp));
  };

  try {
    $banner = $read(); $expect($banner, [220]);

    $send('EHLO ' . gethostname());
    $ehlo = $read(); $expect($ehlo, [250]);

    if (SMTP_ENCRYPTION === 'starttls') {
      $send('STARTTLS');
      $r = $read(); $expect($r, [220]);
      if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        throw new RuntimeException('STARTTLS failed');
      }
      $send('EHLO ' . gethostname());
      $ehlo2 = $read(); $expect($ehlo2, [250]);
    }

    // AUTH LOGIN
    $send('AUTH LOGIN');
    $r1 = $read(); $expect($r1, [334]);
    $send(base64_encode(SMTP_USER));
    $r2 = $read(); $expect($r2, [334]);
    $send(base64_encode(SMTP_PASS));
    $r3 = $read(); $expect($r3, [235]);

    $send('MAIL FROM:<' . SMTP_FROM_EMAIL . '>');
    $r4 = $read(); $expect($r4, [250]);

    $send('RCPT TO:<' . $to . '>');
    $r5 = $read(); $expect($r5, [250, 251]);

    $send('DATA');
    $r6 = $read(); $expect($r6, [354]);

    // Dot-stuffing not needed for base64 body, but safe anyway:
    $safeMessage = preg_replace("/\r\n\./", "\r\n..", $message);
    fwrite($fp, $safeMessage);
    $send('.');
    $r7 = $read(); $expect($r7, [250]);

    $send('QUIT');
    fclose($fp);
    return true;
  } catch (Throwable $e) {
    try { $send('QUIT'); } catch (Throwable $ignore) {}
    try { fclose($fp); } catch (Throwable $ignore) {}
    return false;
  }

}

