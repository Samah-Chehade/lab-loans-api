<?php
// GET: a new CAPTCHA picture. The answer is never sent to the app.

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/captcha_image.php';
require_method('GET');

$letters = array_keys(CAPTCHA_SHAPES);
$answer = '';
for ($i = 0; $i < 5; $i++) {
    $answer .= $letters[random_int(0, count($letters) - 1)];
}

$id = bin2hex(random_bytes(16));
run('DELETE FROM captchas WHERE expires_at < NOW()');
run('INSERT INTO captchas (id, answer_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 5 MINUTE)',
    [$id, password_hash($answer, PASSWORD_DEFAULT)]);

reply(['captcha_id' => $id, 'image_png_base64' => base64_encode(captcha_png($answer))]);
