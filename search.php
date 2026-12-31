<?php
// GET date, start, end, and optionally category_id and lab_id.
// STUDENT: only the items that can really be borrowed at that time.

require_once __DIR__ . '/rules.php';
require_method('GET');
$student = require_login('student');

[$start, $end] = wanted_time($_GET);
if (student_is_busy($student['id'], $start, $end)) {
    fail('You already have a loan at this time. Please choose another time.', 409);
}

$where = ['1 = 1'];
$values = [];
if ($category = number($_GET, 'category_id')) {
    $where[] = 'equipment.category_id = ?';
    $values[] = $category;
}
if ($lab = number($_GET, 'lab_id')) {
    $where[] = 'bays.lab_id = ?';
    $values[] = $lab;
}

$found = [];
foreach (find_equipment(implode(' AND ', $where), $values) as $item) {
    $item['units_left'] = units_left($item['id'], $item['total_units'], $start, $end);
    if ($item['units_left'] > 0 && is_open($item['id'], $start, $end)) {
        $found[] = $item;
    }
}
reply(['items' => $found]);
