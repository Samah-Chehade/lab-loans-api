<?php
// POST full_name, email, code, password: creates a STUDENT account.
// Attendants and admins are added in the database, so nobody can sign up as one.

require_once __DIR__ . '/auth.php';
require_method('POST');

$data = input();
$email = valid_email($data);
$name = text($data, 'full_name');
$password = is_string($data['password'] ?? null) ? $data['password'] : '';

if ($name === '' || mb_strlen($name) > 100) {
    fail('Please enter your full name.');
}
if (strlen($password) < 8 || strlen($password) > 72) {
    fail('The password must be 8 to 72 characters.');
}

// Count this try first, so quick repeated guesses cannot pass the limit of 5.
$counted = run('UPDATE email_verifications SET attempts = attempts + 1
                WHERE email = ? AND expires_at > NOW() AND attempts < 5', [$email])->affected_rows;
$row = one('SELECT id, code_hash FROM email_verifications WHERE email = ?', [$email]);
if ($counted !== 1 || !$row) {
    fail('This code has expired. Please ask for a new one.');
}
if (!password_verify(text($data, 'code'), $row['code_hash'])) {
    fail('The code is wrong. Please check your email.');
}

try {
    $userId = run('INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
        [$name, $email, password_hash($password, PASSWORD_DEFAULT)])->insert_id;
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {                 // 1062 = this email is already saved
        fail('This email already has an account. Please log in.', 409);
    }
    throw $e;
}
run('DELETE FROM email_verifications WHERE email = ?', [$email]);

start_session(one('SELECT * FROM users WHERE id = ?', [$userId]));
