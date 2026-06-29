<?php
require_once __DIR__ . '/../../app/includes/init.php';
header('Content-Type: application/json');

if (!isset($_GET['faculty_id'])) {
    echo json_encode([]);
    exit;
}

$facultyId = (int)$_GET['faculty_id'];

// Weekly rules
$rules = $pdo->prepare("
    SELECT day_of_week, start_time, end_time
    FROM faculty_availability_rules
    WHERE faculty_user_id = ? AND is_active = 1
    ORDER BY day_of_week, start_time
");
$rules->execute([$facultyId]);
$weekly = [];
$days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
while ($r = $rules->fetch()) {
    $weekly[] = [
        'day'   => $days[$r['day_of_week']],
        'start' => format_time_12h($r['start_time']),
        'end'   => format_time_12h($r['end_time'])
    ];
}

// Unavailability blocks
$unavail = $pdo->prepare("
    SELECT unavailable_date, start_time, end_time, reason
    FROM faculty_unavailability
    WHERE faculty_user_id = ? AND unavailable_date >= CURDATE()
    ORDER BY unavailable_date, start_time
");
$unavail->execute([$facultyId]);
$blocks = [];
while ($u = $unavail->fetch()) {
    $blocks[] = [
        'date'   => $u['unavailable_date'],
        'start'  => format_time_12h($u['start_time']),
        'end'    => format_time_12h($u['end_time']),
        'reason' => $u['reason'] ?? ''
    ];
}

echo json_encode([
    'slots'       => $weekly,
    'unavailable' => $blocks
]);