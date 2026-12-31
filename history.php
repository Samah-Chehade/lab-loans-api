<?php
// GET, with optional from, to, category_id and lab_id. ADMIN: all loans, newest first.

require_once __DIR__ . '/rules.php';
require_method('GET');
require_login('admin');

$where = ['1 = 1'];
$values = [];
if (read_time(text($_GET, 'from'), '00:00')) {
    $where[] = 'loans.start_at >= ?';
    $values[] = text($_GET, 'from');
}
if (read_time(text($_GET, 'to'), '00:00')) {
    $where[] = 'loans.start_at < ? + INTERVAL 1 DAY';
    $values[] = text($_GET, 'to');
}
if ($category = number($_GET, 'category_id')) {
    $where[] = 'equipment.category_id = ?';
    $values[] = $category;
}
if ($lab = number($_GET, 'lab_id')) {
    $where[] = 'bays.lab_id = ?';
    $values[] = $lab;
}
reply(['loans' => find_loans(implode(' AND ', $where), $values, 'loans.start_at DESC LIMIT 500')]);
