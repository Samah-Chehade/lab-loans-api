<?php
// POST name, specs, category_id, bay_id, total_units, windows, and id when editing.
// ATTENDANT: add or change an item. A change that would break a loan is refused.

require_once __DIR__ . '/rules.php';
require_method('POST');
$attendant = require_login('attendant');

$data = input();
$id = number($data, 'id');
$name = text($data, 'name');
$specs = text($data, 'specs');
$categoryId = number($data, 'category_id');
$bayId = number($data, 'bay_id');
$units = number($data, 'total_units');
$windows = read_windows($data['windows'] ?? null);

if ($name === '' || mb_strlen($name) > 100 || $specs === '' || mb_strlen($specs) > 2000) {
    fail('Please enter a name and the specifications.');
}
if ($units < 1 || $units > 1000) {
    fail('The number of units must be at least 1.');
}
if (!one('SELECT id FROM categories WHERE id = ?', [$categoryId])) {
    fail('Please choose a category.');
}

db()->begin_transaction();

// The bay must have room for this item and everything else in it.
$bay = one('SELECT capacity FROM bays WHERE id = ? FOR UPDATE', [$bayId]);
if (!$bay) {
    fail('Please choose a lab and bay.');
}

if ($id) {
    if (!one('SELECT id FROM equipment WHERE id = ? AND attendant_id = ? FOR UPDATE', [$id, $attendant['id']])) {
        fail('This item was not found.', 404);
    }
    check_loans_still_fit($id, $units, $windows);
}

$others = (int) one('SELECT COALESCE(SUM(total_units), 0) AS n FROM equipment WHERE bay_id = ? AND id <> ?', [$bayId, $id])['n'];
if ($others + $units > $bay['capacity']) {
    $room = max(0, $bay['capacity'] - $others);
    fail("This bay has room for $room units only.", 409);
}

if ($id) {
    run('UPDATE equipment SET name = ?, specs = ?, category_id = ?, bay_id = ?, total_units = ? WHERE id = ?',
        [$name, $specs, $categoryId, $bayId, $units, $id]);
    run('DELETE FROM availability_windows WHERE equipment_id = ?', [$id]);
} else {
    $id = run('INSERT INTO equipment (name, specs, category_id, bay_id, attendant_id, total_units) VALUES (?, ?, ?, ?, ?, ?)',
        [$name, $specs, $categoryId, $bayId, $attendant['id'], $units])->insert_id;
}
foreach ($windows as $w) {
    run('INSERT INTO availability_windows (equipment_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)',
        [$id, $w['day'], $w['start'], $w['end']]);
}
db()->commit();

reply(['message' => 'Saved.', 'item' => find_equipment('equipment.id = ?', [$id])[0]]);


// Check the weekly hours: real times, and no overlap on the same day.
function read_windows(mixed $list): array
{
    if (!is_array($list) || !$list || count($list) > 50) {
        fail('Please add at least one day and time.');
    }
    $windows = [];
    foreach ($list as $w) {
        $w = is_array($w) ? $w : [];
        $new = ['day' => number($w, 'day'), 'start' => text($w, 'start'), 'end' => text($w, 'end')];
        if ($new['day'] < 1 || $new['day'] > 7 || !read_time('2027-01-01', $new['start'])
            || !read_time('2027-01-01', $new['end']) || $new['end'] <= $new['start']) {
            fail('Please check the days and times. The end must be after the start.');
        }
        foreach ($windows as $old) {
            if ($old['day'] === $new['day'] && $old['start'] < $new['end'] && $old['end'] > $new['start']) {
                fail('Two time windows overlap on the same day.', 409);
            }
        }
        $windows[] = $new;
    }
    return $windows;
}

// Every loan that is not finished must still fit the new stock and hours.
function check_loans_still_fit(int $id, int $units, array $windows): void
{
    $loans = run("SELECT start_at, end_at, status FROM loans WHERE equipment_id = ?
                  AND (status = 'active' OR (status = 'upcoming' AND end_at > NOW()))", [$id])
        ->get_result()->fetch_all(MYSQLI_ASSOC);

    $needed = most_at_once($loans);
    if ($units < $needed) {
        fail("Students have booked $needed units at the same time, so you need at least $needed.", 409);
    }
    foreach ($loans as $loan) {
        $day = (int) date('N', strtotime($loan['start_at']));
        $start = substr($loan['start_at'], 11, 5);
        $end = substr($loan['end_at'], 11, 5);
        $fits = array_filter($windows, fn($w) => $w['day'] === $day && $w['start'] <= $start && $w['end'] >= $end);
        if (!$fits) {
            fail('There is a loan on ' . date('j M', strtotime($loan['start_at'])) . ", $start to $end. The new hours must include it.", 409);
        }
    }
}
