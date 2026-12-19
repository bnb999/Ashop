<?php
/**
 * Envoi d'e-mails via SMTP (Gmail, Brevo, Outlook...) sans bibliothèque externe.
 * Ports : 587 = STARTTLS (secure 'tls'), 465 = SSL direct (secure 'ssl').
 */

$GLOBALS['smtp_last_error'] = '';

function smtp_expect($sock, $cmd, $expect, $label = null)
{
    if ($cmd !== null) {
        fwrite($sock, $cmd . "\r\n");
    }
    $resp = '';
    while (($line = fgets($sock, 1024)) !== false) {
        $resp .= $line;
        // Réponse finale = 4e caractère espace ; "250-" signifie qu'il y en a encore.
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($resp, 0, 3);
    if (!in_array($code, (array) $expect, true)) {
        $shown = $label ?? $cmd ?? 'DATA';
        throw new RuntimeException("SMTP « $shown » : " . trim($resp));
    }
    return $resp;
}

/**
 * @param array  $smtp  ['host','port','secure','user','pass']
 * @param string $from  adresse expéditeur (pour Gmail : la même que 'user')
 */
function smtp_send_mail(array $smtp, $from, $fromName, $to, $subject, $text)
{
    $host = $smtp['host'];
    $port = (int) ($smtp['port'] ?? 587);
    $secure = $smtp['secure'] ?? 'tls';
    $user = $smtp['user'] ?? '';
    $pass = $smtp['pass'] ?? '';
    $ehlo = 'localhost';

    $ctx = stream_context_create(['ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'peer_name' => $host,
        'SNI_enabled' => true,
    ]]);
    $scheme = $secure === 'ssl' ? 'ssl' : 'tcp';
    $sock = @stream_socket_client("$scheme://$host:$port", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$sock) {
        $GLOBALS['smtp_last_error'] = "connexion impossible à $host:$port ($errstr)";
        return false;
    }
    stream_set_timeout($sock, 15);

    try {
        smtp_expect($sock, null, 220);
        smtp_expect($sock, "EHLO $ehlo", 250);

        if ($secure === 'tls') {
            smtp_expect($sock, 'STARTTLS', 220);
            if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('négociation TLS impossible (vérifiez openssl.cafile dans php.ini)');
            }
            smtp_expect($sock, "EHLO $ehlo", 250);
        }

        if ($user !== '') {
            smtp_expect($sock, 'AUTH LOGIN', 334);
            smtp_expect($sock, base64_encode($user), 334, 'identifiant (masqué)');
            smtp_expect($sock, base64_encode($pass), 235, 'mot de passe (masqué)');
        }

        smtp_expect($sock, "MAIL FROM:<$from>", 250);
        smtp_expect($sock, "RCPT TO:<$to>", [250, 251]);
        smtp_expect($sock, 'DATA', 354);

        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $body = chunk_split(base64_encode(str_replace("\n", "\r\n", $text)));
        fwrite($sock, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
        smtp_expect($sock, null, 250);
        fwrite($sock, "QUIT\r\n");
    } catch (RuntimeException $e) {
        $GLOBALS['smtp_last_error'] = $e->getMessage();
        fclose($sock);
        return false;
    }
    fclose($sock);
    return true;
}
