<?php
// CAPTCHA checking and login sessions.

require_once __DIR__ . '/common.php';

// Each CAPTCHA works once: it is deleted whether the answer is right or wrong.
function check_captcha(array $data): void
{
    $id = text($data, 'captcha_id');
    $row = one('SELECT answer_hash FROM captchas WHERE id = ? AND expires_at > NOW()', [$id]);
    $deleted = run('DELETE FROM captchas WHERE id = ?', [$id])->affected_rows;

    $answer = strtoupper(text($data, 'captcha_answer'));
    if (!$row || $deleted !== 1 || !password_verify($answer, $row['answer_hash'])) {
        fail('The CAPTCHA answer is wrong. Please try the new one.');
    }
}

// Create a login that lasts 24 hours.
function start_session(array $user): never
{
    run('DELETE FROM sessions WHERE expires_at < NOW()');

    $token = bin2hex(random_bytes(32));
    run('INSERT INTO sessions (token_hash, user_id, expires_at) VALUES (?, ?, NOW() + INTERVAL 24 HOUR)',
        [hash('sha256', $token), $user['id']]);

    reply([
        'token' => $token,                       // the phone keeps this
        'expires_at' => date('Y-m-d H:i:s', time() + 24 * 3600),
        'user' => public_user($user),
    ]);
}

// The parts of a user the app may see. Never the password hash.
function public_user(array $user): array
{
    return [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function session_token(): string
{
    return $_SERVER['HTTP_X_SESSION_TOKEN'] ?? '';
}

// Stop unless the user is logged in, and has the right role if one is given.
function require_login(?string $role = null): array
{
    $user = one(
        'SELECT users.* FROM sessions JOIN users ON users.id = sessions.user_id
         WHERE sessions.token_hash = ? AND sessions.expires_at > NOW()',
        [hash('sha256', session_token())]
    );
    if (!$user) {
        fail('Please log in again.', 401);
    }
    if ($role !== null && $user['role'] !== $role) {
        fail('Your account cannot open this page.', 403);
    }
    return $user;
}
