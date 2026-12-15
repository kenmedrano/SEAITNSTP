<?php
/**
 * SEAIT NSTP - Scheduled Reminder Runner for Windows Task Scheduler (§4.3)
 * Usage (CLI): C:\xampp\php\php.exe c:\xampp\htdocs\seait_nstp_act_app\cron\send_reminders.php
 */

require_once __DIR__ . '/../includes/reminder_service.php';

$pdo = Database::getConnection();
$sent = ReminderService::dispatchUpcomingReminders($pdo);

if (php_sapi_name() === 'cli') {
    echo '[' . date('Y-m-d H:i:s') . "] SEAIT NSTP Reminder Service: {$sent} reminder(s) generated.\n";
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'reminders_created' => $sent,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
