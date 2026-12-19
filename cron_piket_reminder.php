<?php
/**
 * Morning Cron Reminder for Piket Keliling officers.
 * Recommended cPanel Cron schedule (06:30 daily):
 * 30 6 * * * php /path/to/kmi/cron_piket_reminder.php >/dev/null 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/helpers/fcm_helper.php';

$db = \App\Core\Database::getInstance()->getConnection();

$yearRow = $db->query("SELECT id FROM academic_years WHERE is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$yearId = $yearRow ? (int)$yearRow['id'] : 1;

$daysIndo = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$dayName = $daysIndo[(int)date('w')] ?? '';
if ($dayName === '' || $dayName === 'Jumat') {
    exit(0);
}

$stmt = $db->prepare("
    SELECT user_id, session
    FROM piket_schedule
    WHERE type = 'keliling' AND day = ? AND academic_year_id = ?
    ORDER BY user_id ASC, session ASC
");
$stmt->execute([$dayName, $yearId]);

$byUser = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $uid = (int)$row['user_id'];
    $sess = (int)$row['session'];
    if ($uid > 0 && $sess > 0) {
        $byUser[$uid][] = $sess;
    }
}

$sessionHours = [
    1 => 'Sesi 1 (Jam 1-2)',
    2 => 'Sesi 2 (Jam 3-4)',
    3 => 'Sesi 3 (Jam 5-6)',
    4 => 'Sesi 4 (Jam 7)',
];

$sentUsers = 0;
foreach ($byUser as $uid => $sessions) {
    $labels = [];
    foreach (array_unique($sessions) as $s) {
        $labels[] = $sessionHours[$s] ?? "Sesi $s";
    }
    $sessText = implode(', ', $labels);
    fcm_send_to_user(
        $db,
        $uid,
        'Pengingat Piket Keliling',
        "Hari ini ($dayName, " . date('d M Y') . ") Anda bertugas Piket Keliling: $sessText.",
        'info'
    );
    $sentUsers++;
}

echo "Sent Piket Keliling reminders to $sentUsers officers for $dayName.\n";
