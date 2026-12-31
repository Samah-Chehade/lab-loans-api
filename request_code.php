<?php
// POST email, captcha_id, captcha_answer: emails a 6-digit code.
// This proves the email address really exists and belongs to the person.

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';
require_method('POST');

$data = input();
$email = valid_email($data);
check_captcha($data);

if (!mail_is_ready()) {
    fail('Email sending is not set up yet.', 503);
}
if (one('SELECT id FROM users WHERE email = ?', [$email])) {
    fail('This email already has an account. Please log in.', 409);
}
// A code lasts 10 minutes, so more than 9 minutes left means it was just sent.
if (one('SELECT id FROM email_verifications WHERE email = ? AND expires_at > NOW() + INTERVAL 9 MINUTE', [$email])) {
    fail('A code was just sent. Please wait one minute before asking again.', 429);
}

$code = (string) random_int(100000, 999999);
run('DELETE FROM email_verifications WHERE email = ? OR expires_at < NOW()', [$email]);
run('INSERT INTO email_verifications (email, code_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 10 MINUTE)',
    [$email, password_hash($code, PASSWORD_DEFAULT)]);

if (!send_code($email, $code)) {
    run('DELETE FROM email_verifications WHERE email = ?', [$email]);
    fail('The email could not be sent. Check the address and try again.', 502);
}

reply(['message' => 'We sent a code to your email.']);
