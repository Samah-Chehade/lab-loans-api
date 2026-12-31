<?php
// GET. ADMIN: every attendant with their items, hours and stock.

require_once __DIR__ . '/rules.php';
require_method('GET');
require_login('admin');

$attendants = run("SELECT id, full_name, email FROM users WHERE role = 'attendant' ORDER BY full_name")
    ->get_result()->fetch_all(MYSQLI_ASSOC);
foreach ($attendants as &$attendant) {
    $attendant['items'] = find_equipment('equipment.attendant_id = ?', [$attendant['id']]);
}
reply(['attendants' => $attendants]);
