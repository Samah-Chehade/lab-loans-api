<?php
// The booking rules: opening hours, student overlaps and stock limits.

require_once __DIR__ . '/auth.php';

// Two time windows overlap when each one starts before the other one ends.
// A late item that was not returned keeps its unit busy for the next day.
const OVERLAPS = "loans.status IN ('upcoming', 'active') AND loans.start_at < ?
    AND (loans.end_at > ? OR (loans.status = 'active' AND loans.end_at <= NOW() AND ? < NOW() + INTERVAL 1 DAY))";

// Read a number sent by the app.
function number(array $data, string $name): int
{
    $value = $data[$name] ?? null;
    return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : 0;
}

// Read date, start and end, and return them as two full date-times.
function wanted_time(array $data): array
{
    $date = text($data, 'date');
    $start = read_time($date, text($data, 'start'));
    $end = read_time($date, text($data, 'end'));
    if (!$start || !$end) {
        fail('Please choose a date, a pickup time and a return time.');
    }
    if ($end <= $start) {
        fail('The return time must be after the pickup time.');
    }
    if ($start < date('Y-m-d H:i')) {
        fail('Please choose a time in the future.');
    }
    return [$start, $end];
}

function read_time(string $date, string $time): ?string
{
    $value = DateTime::createFromFormat('!Y-m-d H:i', "$date $time");
    return $value && $value->format('Y-m-d H:i') === "$date $time" ? "$date $time" : null;
}

// Rule 1: is the item open for loans during this whole time?
function is_open(int $equipmentId, string $start, string $end): bool
{
    return one('SELECT id FROM availability_windows
                WHERE equipment_id = ? AND day_of_week = WEEKDAY(?) + 1
                  AND start_time <= TIME(?) AND end_time >= TIME(?)',
        [$equipmentId, $start, $start, $end]) !== null;
}

// Rule 2: does the student already have a loan at this time?
function student_is_busy(int $studentId, string $start, string $end): bool
{
    return one('SELECT id FROM loans WHERE student_id = ? AND ' . OVERLAPS . ' LIMIT 1',
        [$studentId, $end, $start, $start]) !== null;
}

// Rule 3: how many units are free during this time?
function units_left(int $equipmentId, int $totalUnits, string $start, string $end): int
{
    $loans = run('SELECT start_at, end_at, status FROM loans WHERE equipment_id = ? AND ' . OVERLAPS,
        [$equipmentId, $end, $start, $start])->get_result()->fetch_all(MYSQLI_ASSOC);
    return max(0, $totalUnits - most_at_once($loans));
}

// The largest number of these loans that are out at the same moment.
// 10:00-11:00 and 11:00-12:00 follow each other, so one unit is enough for both.
function most_at_once(array $loans): int
{
    $now = date('Y-m-d H:i:s');
    foreach ($loans as &$loan) {
        if ($loan['status'] === 'active' && $loan['end_at'] <= $now) {
            $loan['end_at'] = '9999-12-31 00:00:00';          // late: still not returned
        }
    }
    unset($loan);

    $most = 0;
    foreach ($loans as $moment) {
        $out = 0;
        foreach ($loans as $loan) {
            if ($loan['start_at'] <= $moment['start_at'] && $loan['end_at'] > $moment['start_at']) {
                $out++;
            }
        }
        $most = max($most, $out);
    }
    return $most;
}

// Find equipment with its category, lab, bay and weekly hours.
function find_equipment(string $where = '1 = 1', array $values = []): array
{
    $items = run("SELECT equipment.*, categories.name AS category, labs.name AS lab,
                         bays.name AS bay, bays.lab_id, users.full_name AS attendant
                  FROM equipment
                  JOIN categories ON categories.id = equipment.category_id
                  JOIN bays ON bays.id = equipment.bay_id
                  JOIN labs ON labs.id = bays.lab_id
                  JOIN users ON users.id = equipment.attendant_id
                  WHERE $where ORDER BY equipment.name", $values)
        ->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($items as &$item) {
        $item['windows'] = run("SELECT day_of_week AS day, TIME_FORMAT(start_time, '%H:%i') AS start,
                                       TIME_FORMAT(end_time, '%H:%i') AS end
                                FROM availability_windows WHERE equipment_id = ?
                                ORDER BY day_of_week, start_time", [$item['id']])
            ->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    return $items;
}

// Find loans with the names the app shows. "missed" = never picked up.
function find_loans(string $where, array $values, string $order = 'loans.start_at'): array
{
    return run("SELECT loans.id, loans.equipment_id, loans.start_at, loans.end_at, loans.returned_at,
                       IF(loans.status = 'upcoming' AND loans.end_at <= NOW(), 'missed', loans.status) AS status,
                       equipment.name AS equipment, equipment.image_name,
                       categories.name AS category, labs.name AS lab, bays.name AS bay,
                       users.full_name AS student
                FROM loans
                JOIN equipment ON equipment.id = loans.equipment_id
                JOIN categories ON categories.id = equipment.category_id
                JOIN bays ON bays.id = equipment.bay_id
                JOIN labs ON labs.id = bays.lab_id
                JOIN users ON users.id = loans.student_id
                WHERE $where ORDER BY $order", $values)
        ->get_result()->fetch_all(MYSQLI_ASSOC);
}
