<?php
// GET. ATTENDANT: checked-out and upcoming loans for the items I manage.

require_once __DIR__ . '/rules.php';
require_method('GET');
$attendant = require_login('attendant');

$mine = 'equipment.attendant_id = ? AND ';
reply([
    'active' => find_loans($mine . "loans.status = 'active'", [$attendant['id']], 'loans.end_at'),
    'upcoming' => find_loans($mine . "loans.status = 'upcoming' AND loans.end_at > NOW()", [$attendant['id']]),
]);
