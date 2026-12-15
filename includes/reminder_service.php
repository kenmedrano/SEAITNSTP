<?php
/**
 * SEAIT NSTP - Automatic Community Activity Reminder Service (§4.3)
 * Generates automatic 'reminder' notifications when a scheduled community activity
 * is within 24 hours (and again within 1 hour), with a duplicate guard on
 * (community_activity_id, reminder_window).
 * Invoked lazily on dashboard load and via cron/send_reminders.php.
 */

require_once __DIR__ . '/../config/db.php';

class ReminderService {
    public static function dispatchUpcomingReminders(?PDO $pdo = null): int {
        $pdo = $pdo ?: Database::getConnection();
        $createdCount = 0;

        try {
            $stmt = $pdo->query("
                SELECT ca.*, b.block_name, u.full_name AS creator_name, u.role AS creator_role
                FROM community_activities ca
                LEFT JOIN blocks b ON ca.block_id = b.id
                LEFT JOIN users u ON ca.created_by = u.id
                WHERE ca.status IN ('scheduled', 'ongoing')
                  AND ca.is_archived = 0
                  AND ca.activity_date >= CURDATE()
                  AND ca.activity_date <= DATE_ADD(CURDATE(), INTERVAL 2 DAY)
            ");
            $activities = $stmt->fetchAll();

            $nowTs = time();
            $chkStmt = $pdo->prepare("
                SELECT COUNT(*) FROM notifications
                WHERE community_activity_id = ? AND reminder_window = ?
            ");
            $insStmt = $pdo->prepare("
                INSERT INTO notifications
                    (title, message, type, target_role, target_block_id, sender_name, sender_role, is_pinned, allow_comments, community_activity_id, reminder_window)
                VALUES (?, ?, 'reminder', ?, ?, ?, ?, 0, 1, ?, ?)
            ");

            foreach ($activities as $act) {
                $startTs = strtotime($act['activity_date'] . ' ' . $act['time_start']);
                if (!$startTs) {
                    continue;
                }
                $diffMinutes = ($startTs - $nowTs) / 60;

                $window = null;
                $windowLabel = '';
                if ($diffMinutes > 0 && $diffMinutes <= 60) {
                    $window = '1h';
                    $windowLabel = 'Starting Within 1 Hour';
                } elseif ($diffMinutes > 60 && $diffMinutes <= 1440) {
                    $window = '24h';
                    $windowLabel = 'Scheduled Within 24 Hours';
                }

                if ($window === null) {
                    continue;
                }

                $actId = (int)$act['id'];
                $chkStmt->execute([$actId, $window]);
                if ((int)$chkStmt->fetchColumn() > 0) {
                    continue;
                }

                $blockId = !empty($act['block_id']) ? (int)$act['block_id'] : null;
                $targetRole = $blockId ? 'specific_block' : 'all';
                $blockTag = $act['block_name'] ? "[{$act['block_name']}] " : '';
                $dateFormatted = date('M d, Y', strtotime($act['activity_date']));
                $timeFormatted = date('h:i A', strtotime($act['time_start'])) . ' - ' . date('h:i A', strtotime($act['time_end']));

                $title = "Upcoming Activity Reminder ({$windowLabel}): {$act['title']}";
                $message = "{$blockTag}Your NSTP community activity \"{$act['title']}\" is scheduled on {$dateFormatted} ({$timeFormatted}) at {$act['venue']}. Please bring your official SEAIT Student QR ID for attendance check-in and check-out.";
                $senderName = $act['creator_name'] ?: 'NSTP Automated Reminder';
                $senderRole = $act['creator_role'] ?: 'instructor';

                $insStmt->execute([
                    $title,
                    $message,
                    $targetRole,
                    $blockId,
                    $senderName,
                    $senderRole,
                    $actId,
                    $window
                ]);
                $createdCount++;
            }
        } catch (Exception $e) {
            // Silent fail so dashboard load is never interrupted
        }

        return $createdCount;
    }
}
