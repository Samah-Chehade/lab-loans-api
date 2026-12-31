<?php
// POST with the X-Session-Token header: ends the login now.

require_once __DIR__ . '/auth.php';
require_method('POST');

run('DELETE FROM sessions WHERE token_hash = ?', [hash('sha256', session_token())]);
reply(['message' => 'Logged out.']);
