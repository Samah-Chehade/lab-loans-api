<?php
// GET. ATTENDANT: the items I manage.

require_once __DIR__ . '/rules.php';
require_method('GET');
$attendant = require_login('attendant');

reply(['items' => find_equipment('equipment.attendant_id = ?', [$attendant['id']])]);
