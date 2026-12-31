<?php
// Sends the verification code by email, using the Brevo service.
// BREVO_API_KEY and MAIL_FROM are set in the Wasmer dashboard, never in this code.

require_once __DIR__ . '/common.php';

function mail_is_ready(): bool
{
    return getenv('BREVO_API_KEY') && getenv('MAIL_FROM');
}

function send_code(string $email, string $code): bool
{
    $request = curl_init(getenv('BREVO_API_URL') ?: 'https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'api-key: ' . getenv('BREVO_API_KEY'),
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'sender' => ['name' => 'Lab Loans', 'email' => getenv('MAIL_FROM')],
            'to' => [['email' => $email]],
            'subject' => 'Your Lab Loans code',
            'textContent' => "Your Lab Loans verification code is $code.\n"
                . "It works for 10 minutes.\n\n"
                . "If you did not ask for this code, you can ignore this email.",
        ]),
    ]);
    $answer = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);

    if ($status !== 201) {
        error_log("Email service answered $status: " . ($answer ?: curl_error($request)));
        return false;
    }
    return true;
}
