<?php
// POST loan_id, action. Moves a loan to its next step:
//   cancel:   the student, before pickup
//   checkout: the attendant hands the item over
//   return:   the student or the attendant, when the item is back

require_once __DIR__ . '/rules.php';
require_method('POST');
$user = require_login();

$data = input();
$action = text($data, 'action');

db()->begin_transaction();
$loan = one('SELECT loans.*, equipment.attendant_id, equipment.total_units
             FROM loans JOIN equipment ON equipment.id = loans.equipment_id
             WHERE loans.id = ? FOR UPDATE', [number($data, 'loan_id')]);

$isStudent = $loan && $user['role'] === 'student' && $loan['student_id'] === $user['id'];
$isAttendant = $loan && $user['role'] === 'attendant' && $loan['attendant_id'] === $user['id'];
if (!$isStudent && !$isAttendant) {
    fail('This loan was not found.', 404);
}

if ($action === 'cancel' && $isStudent && $loan['status'] === 'upcoming') {
    run("UPDATE loans SET status = 'cancelled' WHERE id = ?", [$loan['id']]);
    $message = 'The loan is cancelled.';
} elseif ($action === 'checkout' && $isAttendant && $loan['status'] === 'upcoming') {
    $now = date('Y-m-d H:i:s');
    if ($now < $loan['start_at'] || $now >= $loan['end_at']) {
        fail('This item can only be handed over during its loan time.', 409);
    }
    $out = one("SELECT COUNT(*) AS n FROM loans WHERE equipment_id = ? AND status = 'active'", [$loan['equipment_id']])['n'];
    if ($out >= $loan['total_units']) {
        fail('All units are still out. Wait until one is returned.', 409);
    }
    run("UPDATE loans SET status = 'active' WHERE id = ?", [$loan['id']]);
    $message = 'The item is checked out.';
} elseif ($action === 'return' && $loan['status'] === 'active') {
    run("UPDATE loans SET status = 'returned', returned_at = NOW() WHERE id = ?", [$loan['id']]);
    $message = 'The item is returned.';
} else {
    fail('This cannot be done for this loan now.', 409);
}
db()->commit();

reply(['message' => $message, 'loan' => find_loans('loans.id = ?', [$loan['id']])[0]]);
