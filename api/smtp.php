<?php
/**
 * Minimal SMTP Client (no dependencies)
 * Supports SSL (port 465) and STARTTLS (port 587) with AUTH LOGIN
 *
 * Usage:
 *   $smtp = new SimpleSMTP();
 *   $smtp->send([
 *       'host' => 'smtp.hostinger.com',
 *       'port' => 465,
 *       'user' => 'noreply@blockvyn.xyz',
 *       'pass' => 'your-password',
 *       'from_email' => 'noreply@blockvyn.xyz',
 *       'from_name' => 'Blockvyn',
 *       'to' => 'recipient@example.com',
 *       'subject' => 'Hello',
 *       'html' => '<p>Hi</p>',
 *       'plain' => 'Hi'
 *   ]);
 */
class SimpleSMTP {
    private $conn;
    private $debug = [];
    private $timeout = 30;

    public function send($opts) {
        $required = ['host', 'port', 'user', 'pass', 'from_email', 'to', 'subject'];
        foreach ($required as $key) {
            if (empty($opts[$key])) {
                throw new Exception("SMTP option '$key' is required");
            }
        }

        $host = $opts['host'];
        $port = (int)$opts['port'];
        $protocol = ($port === 465) ? 'ssl://' : '';
        $errno = 0;
        $errstr = '';

        // Connect
        $this->conn = @stream_socket_client(
            $protocol . $host . ':' . $port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ])
        );
        if (!$this->conn) {
            throw new Exception("SMTP connect failed: $errstr ($errno)");
        }
        stream_set_timeout($this->conn, $this->timeout);

        $this->expect(220, 'Greeting');

        // EHLO
        $domain = explode('@', $opts['from_email'])[1] ?? 'localhost';
        $this->send_cmd("EHLO $domain");
        $this->expect(250, 'EHLO');

        // STARTTLS if port 587
        if ($port === 587) {
            $this->send_cmd("STARTTLS");
            $this->expect(220, 'STARTTLS');
            stream_socket_enable_crypto(
                $this->conn,
                true,
                STREAM_CRYPTO_METHOD_TLS_CLIENT
                | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT
                | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
            );
            $this->send_cmd("EHLO $domain");
            $this->expect(250, 'EHLO after STARTTLS');
        }

        // AUTH LOGIN
        $this->send_cmd("AUTH LOGIN");
        $this->expect(334, 'AUTH LOGIN');
        $this->send_cmd(base64_encode($opts['user']));
        $this->expect(334, 'Username');
        $this->send_cmd(base64_encode($opts['pass']));
        $this->expect(235, 'Password authentication');

        // MAIL FROM
        $this->send_cmd("MAIL FROM:<{$opts['from_email']}>");
        $this->expect(250, 'MAIL FROM');

        // RCPT TO
        $this->send_cmd("RCPT TO:<{$opts['to']}>");
        $this->expect([250, 251], 'RCPT TO');

        // DATA
        $this->send_cmd("DATA");
        $this->expect(354, 'DATA');

        // Build message
        $fromName = $opts['from_name'] ?? '';
        $fromHeader = $fromName ? "\"$fromName\" <{$opts['from_email']}>" : "<{$opts['from_email']}>";
        $boundary = md5(uniqid((string)mt_rand(), true));

        $headers = [
            "From: $fromHeader",
            "To: <{$opts['to']}>",
            "Subject: " . $this->encodeHeader($opts['subject']),
            "Date: " . date('r'),
            "Message-ID: <" . md5(uniqid()) . "@$domain>",
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"$boundary\"",
            "X-Mailer: Blockvyn/1.0"
        ];

        $body = '';
        if (!empty($opts['plain'])) {
            $body .= "--$boundary\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $body .= $this->dotStuff($opts['plain']) . "\r\n\r\n";
        }
        if (!empty($opts['html'])) {
            $body .= "--$boundary\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $body .= $this->dotStuff($opts['html']) . "\r\n\r\n";
        }
        $body .= "--$boundary--\r\n";

        $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        $message .= "\r\n.\r\n";

        fwrite($this->conn, $message);
        $this->expect(250, 'Message accepted');

        $this->send_cmd("QUIT");
        @fclose($this->conn);
        return true;
    }

    private function send_cmd($cmd) {
        $this->debug[] = "> $cmd";
        fwrite($this->conn, $cmd . "\r\n");
    }

    private function read_response() {
        $response = '';
        while (!feof($this->conn)) {
            $line = fgets($this->conn, 515);
            if ($line === false) break;
            $response .= $line;
            if (strlen($line) >= 4 && substr($line, 3, 1) === ' ') break;
        }
        $this->debug[] = "< " . trim($response);
        return $response;
    }

    private function expect($expectedCode, $context = '') {
        $response = $this->read_response();
        if ($response === '') {
            throw new Exception("SMTP $context: empty response");
        }
        $code = (int)substr($response, 0, 3);
        $expected = is_array($expectedCode) ? $expectedCode : [$expectedCode];
        if (!in_array($code, $expected, true)) {
            throw new Exception("SMTP $context failed (code $code): " . trim($response));
        }
        return $response;
    }

    private function dotStuff($text) {
        return preg_replace('/^\./m', '..', $text);
    }

    private function encodeHeader($value) {
        if (preg_match('/[^\x20-\x7e]/', $value)) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }

    public function getDebugLog() {
        return $this->debug;
    }
}
