<?php
// GET. ADMIN: the 5 most active students and the 5 most requested items.
// Cancelled loans are not counted.

require_once __DIR__ . '/auth.php';
require_method('GET');
require_login('admin');

$top = fn(string $table, string $name, string $column) => run(
    "SELECT $table.$name AS name, COUNT(*) AS loans
     FROM loans JOIN $table ON $table.id = loans.$column
     WHERE loans.status <> 'cancelled'
     GROUP BY $table.id, $table.$name ORDER BY loans DESC, name LIMIT 5"
)->get_result()->fetch_all(MYSQLI_ASSOC);

reply([
    'top_borrowers' => $top('users', 'full_name', 'student_id'),
    'top_items' => $top('equipment', 'name', 'equipment_id'),
]);
