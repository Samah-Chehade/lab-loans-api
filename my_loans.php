<?php
// GET. STUDENT: my upcoming, active and finished loans.

require_once __DIR__ . '/rules.php';
require_method('GET');
$student = require_login('student');

$lists = ['upcoming' => [], 'active' => [], 'finished' => []];
foreach (find_loans('loans.student_id = ?', [$student['id']]) as $loan) {
    $lists[isset($lists[$loan['status']]) ? $loan['status'] : 'finished'][] = $loan;
}
$lists['finished'] = array_reverse($lists['finished']);       // newest first
reply($lists);
