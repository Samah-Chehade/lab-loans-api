<?php
// Sends the verification code by email, from a Gmail account.
// MAIL_FROM and GMAIL_APP_PASSWORD are set in the Wasmer dashboard, never in this code.

require_once __DIR__ . '/common.php';

function mail_is_ready(): bool
{
    return getenv('MAIL_FROM') && getenv('GMAIL_APP_PASSWORD');
}

function send_code(string $email, string $code): bool
{
    try {
        gmail_send(
            $email,
            'Your Lab Loans code',
            "Your Lab Loans verification code is $code.\r\n"
                . "It works for 10 minutes.\r\n\r\n"
                . "If you did not ask for this code, you can ignore this email."
        );
        return true;
    } catch (RuntimeException $e) {
        error_log('Email problem: ' . $e->getMessage());
        return false;
    }
}

// Talk to Gmail's mail server over an encrypted connection.
function gmail_send(string $to, string $subject, string $body): void
{
    $from = trim(getenv('MAIL_FROM'));
    $password = str_replace(' ', '', getenv('GMAIL_APP_PASSWORD'));   // Google shows it with spaces

    $server = getenv('SMTP_SERVER') ?: 'ssl://smtp.gmail.com:465';
    $smtp = @stream_socket_client($server, $errorNumber, $errorText, 15);
    if (!$smtp) {
        throw new RuntimeException("cannot connect to the mail server ($errorNumber $errorText)");
    }
    stream_set_timeout($smtp, 15);

    smtp_expect($smtp, 220);
    smtp_say($smtp, 'EHLO lab-loans', 250);
    smtp_say($smtp, 'AUTH LOGIN', 334);
    smtp_say($smtp, base64_encode($from), 334);
    smtp_say($smtp, base64_encode($password), 235);
    smtp_say($smtp, "MAIL FROM:<$from>", 250);
    smtp_say($smtp, "RCPT TO:<$to>", 250);
    smtp_say($smtp, 'DATA', 354);
    smtp_say($smtp, implode("\r\n", [
        "From: Lab Loans <$from>",
        "To: <$to>",
        "Subject: $subject",
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@lab-loans>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        '',
        $body,
        '.',
    ]), 250);
    fwrite($smtp, "QUIT\r\n");
    fclose($smtp);
}

function smtp_say($smtp, string $line, int $expected): void
{
    fwrite($smtp, $line . "\r\n");
    smtp_expect($smtp, $expected);
}

// Read the server's answer. A dash after the number means more lines follow.
function smtp_expect($smtp, int $expected): void
{
    do {
        $line = fgets($smtp, 1024);
        if ($line === false) {
            throw new RuntimeException('the mail server stopped answering');
        }
    } while (($line[3] ?? ' ') === '-');

    if ((int) $line !== $expected) {
        throw new RuntimeException('the mail server answered: ' . trim($line));
    }
}
