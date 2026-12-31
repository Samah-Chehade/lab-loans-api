<?php
// POST email, password, captcha_id, captcha_answer: logs in for 24 hours.

require_once __DIR__ . '/auth.php';
require_method('POST');

$data = input();
$email = valid_email($data);
check_captcha($data);

$password = is_string($data['password'] ?? null) ? $data['password'] : '';
$user = one('SELECT * FROM users WHERE email = ?', [$email]);

// The same message for both mistakes, so nobody can discover who has an account.
if (!$user || !password_verify($password, $user['password_hash'])) {
    fail('The email or password is wrong.', 401);
}

start_session($user);
