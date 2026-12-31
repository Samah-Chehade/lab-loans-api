<?php
// Opening the API address shows whether PHP and the database work.

require_once __DIR__ . '/mail.php';

reply([
    'api' => 'working',
    'database' => 'connected',
    'tables' => run('SHOW TABLES')->get_result()->num_rows,
    'email' => mail_is_ready() ? 'ready' : 'not set up',
]);
