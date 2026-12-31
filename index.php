<?php
// Opening the API address shows whether PHP and the database work.

require_once __DIR__ . '/common.php';

reply([
    'api' => 'working',
    'database' => 'connected',
    'tables' => run('SHOW TABLES')->get_result()->num_rows,
    'email' => getenv('BREVO_API_KEY') && getenv('MAIL_FROM') ? 'ready' : 'not set up',
]);
