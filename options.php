<?php
// GET: the categories, labs and bays for the lists in the app.

require_once __DIR__ . '/auth.php';
require_method('GET');
require_login();

$all = fn(string $sql) => run($sql)->get_result()->fetch_all(MYSQLI_ASSOC);

reply([
    // Shown in this order. A new category goes to the end.
    'categories' => $all("SELECT id, name FROM categories
                          ORDER BY FIELD(name, 'Fabrication', 'Electronics', 'Media', 'Robotics') DESC, name"),
    'labs' => $all('SELECT id, name FROM labs ORDER BY name'),
    'bays' => $all('SELECT bays.id, bays.lab_id, labs.name AS lab, bays.name, bays.capacity
                    FROM bays JOIN labs ON labs.id = bays.lab_id ORDER BY labs.name, bays.name'),
]);
