<?php
// POST equipment_id, date, start, end. STUDENT: book one unit.

require_once __DIR__ . '/rules.php';
require_method('POST');
$student = require_login('student');

$data = input();
$equipmentId = number($data, 'equipment_id');
[$start, $end] = wanted_time($data);

// FOR UPDATE makes other requests for the same student or item wait their turn,
// so two students can never both get the last unit.
db()->begin_transaction();
one('SELECT id FROM users WHERE id = ? FOR UPDATE', [$student['id']]);
$item = one('SELECT id, total_units FROM equipment WHERE id = ? FOR UPDATE', [$equipmentId]);

if (!$item) {
    fail('This item does not exist.', 404);
}
if (!is_open($equipmentId, $start, $end)) {
    fail('This item cannot be borrowed at this time.', 409);
}
if (student_is_busy($student['id'], $start, $end)) {
    fail('You already have a loan at this time.', 409);
}
if (units_left($equipmentId, $item['total_units'], $start, $end) < 1) {
    fail('No units are left at this time.', 409);
}

$loanId = run('INSERT INTO loans (equipment_id, student_id, start_at, end_at) VALUES (?, ?, ?, ?)',
    [$equipmentId, $student['id'], $start, $end])->insert_id;
db()->commit();

reply(['message' => 'Your loan is booked.', 'loan' => find_loans('loans.id = ?', [$loanId])[0]]);
