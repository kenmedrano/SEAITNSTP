<?php
/**
 * SEAIT NSTP - Compliance, Service Hours & CSV Export Helper (§4.5)
 * Centralizes compliance status calculation (Complete / In Progress / Incomplete),
 * automatic requirement verification, service-hour aggregation, at-risk detection,
 * and formula-safe UTF-8 BOM CSV exports.
 */

require_once __DIR__ . '/../config/db.php';

class ComplianceHelper {
    private static ?array $cachedSettings = null;

    public static function getSettings(PDO $pdo): array {
        if (self::$cachedSettings !== null) {
            return self::$cachedSettings;
        }
        $defaults = [
            'required_service_hours' => 54.0,
            'absence_alert_threshold' => 3
        ];
        try {
            $rows = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
            foreach ($rows as $r) {
                if ($r['setting_key'] === 'required_service_hours') {
                    $defaults['required_service_hours'] = max(1.0, (float)$r['setting_value']);
                } elseif ($r['setting_key'] === 'absence_alert_threshold') {
                    $defaults['absence_alert_threshold'] = max(1, (int)$r['setting_value']);
                }
            }
        } catch (Exception $e) {
            // Fallback to defaults if table is being initialized
        }
        self::$cachedSettings = $defaults;
        return $defaults;
    }

    /**
     * Automatically mark linked graded activities, quizzes, and community-activity
     * attendance as completed in student_requirements.
     */
    public static function syncAutoRequirements(PDO $pdo, ?int $blockId = null, ?int $studentId = null): void {
        try {
            // 1. Linked graded activities (submitted or graded)
            $sqlAct = "
                INSERT INTO student_requirements (requirement_id, student_id, status, completed_at)
                SELECT r.id, sub.student_id, 'completed', sub.submitted_at
                FROM requirements r
                JOIN activity_submissions sub ON sub.activity_id = r.linked_id
                WHERE r.requirement_type = 'activity' AND r.linked_id IS NOT NULL
            ";
            $paramsAct = [];
            if ($blockId !== null && $blockId > 0) {
                $sqlAct .= " AND (r.block_id IS NULL OR r.block_id = ?)";
                $paramsAct[] = $blockId;
            }
            if ($studentId !== null && $studentId > 0) {
                $sqlAct .= " AND sub.student_id = ?";
                $paramsAct[] = $studentId;
            }
            $sqlAct .= " ON DUPLICATE KEY UPDATE status = 'completed', completed_at = COALESCE(student_requirements.completed_at, VALUES(completed_at))";
            $pdo->prepare($sqlAct)->execute($paramsAct);

            // 2. Linked quizzes (any quiz attempt)
            $sqlQuiz = "
                INSERT INTO student_requirements (requirement_id, student_id, status, completed_at)
                SELECT r.id, qa.student_id, 'completed', MAX(qa.taken_at)
                FROM requirements r
                JOIN quiz_attempts qa ON qa.quiz_id = r.linked_id
                WHERE r.requirement_type = 'quiz' AND r.linked_id IS NOT NULL
            ";
            $paramsQuiz = [];
            if ($blockId !== null && $blockId > 0) {
                $sqlQuiz .= " AND (r.block_id IS NULL OR r.block_id = ?)";
                $paramsQuiz[] = $blockId;
            }
            if ($studentId !== null && $studentId > 0) {
                $sqlQuiz .= " AND qa.student_id = ?";
                $paramsQuiz[] = $studentId;
            }
            $sqlQuiz .= " GROUP BY r.id, qa.student_id ON DUPLICATE KEY UPDATE status = 'completed', completed_at = COALESCE(student_requirements.completed_at, VALUES(completed_at))";
            $pdo->prepare($sqlQuiz)->execute($paramsQuiz);

            // 3. Linked community activities (attendance Present / Late / Excused)
            $sqlComm = "
                INSERT INTO student_requirements (requirement_id, student_id, status, completed_at)
                SELECT r.id, a.student_id, 'completed', COALESCE(a.time_out, a.time_in, a.created_at)
                FROM requirements r
                JOIN attendance a ON a.activity_id = r.linked_id AND a.status IN ('Present', 'Late', 'Excused')
                WHERE r.requirement_type = 'community_activity' AND r.linked_id IS NOT NULL
            ";
            $paramsComm = [];
            if ($blockId !== null && $blockId > 0) {
                $sqlComm .= " AND (r.block_id IS NULL OR r.block_id = ?)";
                $paramsComm[] = $blockId;
            }
            if ($studentId !== null && $studentId > 0) {
                $sqlComm .= " AND a.student_id = ?";
                $paramsComm[] = $studentId;
            }
            $sqlComm .= " ON DUPLICATE KEY UPDATE status = 'completed', completed_at = COALESCE(student_requirements.completed_at, VALUES(completed_at))";
            $pdo->prepare($sqlComm)->execute($paramsComm);
        } catch (Exception $e) {
            // Ignore during initial schema setup
        }
    }

    /**
     * Compute compliance summary for a single student.
     */
    public static function getStudentSummary(PDO $pdo, int $studentId, ?int $blockId = null, ?array $settings = null): array {
        $settings = $settings ?: self::getSettings($pdo);
        $reqHours = (float)$settings['required_service_hours'];
        $absThreshold = (int)$settings['absence_alert_threshold'];

        if ($blockId === null) {
            $bStmt = $pdo->prepare("SELECT block_id FROM users WHERE id = ? LIMIT 1");
            $bStmt->execute([$studentId]);
            $blockId = (int)$bStmt->fetchColumn();
        }

        // Service hours
        $shStmt = $pdo->prepare("SELECT COALESCE(SUM(hours), 0) FROM service_hours WHERE student_id = ?");
        $shStmt->execute([$studentId]);
        $serviceHours = round((float)$shStmt->fetchColumn(), 2);

        // Requirements for this block
        $reqStmt = $pdo->prepare("
            SELECT r.id, r.due_date, COALESCE(sr.status, 'pending') AS stu_status
            FROM requirements r
            LEFT JOIN student_requirements sr ON sr.requirement_id = r.id AND sr.student_id = ?
            WHERE r.block_id IS NULL OR r.block_id = ?
        ");
        $reqStmt->execute([$studentId, $blockId]);
        $reqs = $reqStmt->fetchAll();

        $reqTotal = count($reqs);
        $reqCompleted = 0;
        $reqOverdue = 0;
        $today = date('Y-m-d');
        foreach ($reqs as $r) {
            if ($r['stu_status'] === 'completed') {
                $reqCompleted++;
            } elseif (!empty($r['due_date']) && $r['due_date'] < $today) {
                $reqOverdue++;
            }
        }

        // Attendance counts
        $attStmt = $pdo->prepare("
            SELECT status, COUNT(*) AS cnt
            FROM attendance
            WHERE student_id = ?
            GROUP BY status
        ");
        $attStmt->execute([$studentId]);
        $attCounts = ['Present' => 0, 'Late' => 0, 'Excused' => 0, 'Absent' => 0];
        foreach ($attStmt->fetchAll() as $ar) {
            if (isset($attCounts[$ar['status']])) {
                $attCounts[$ar['status']] = (int)$ar['cnt'];
            }
        }
        $totalSessions = array_sum($attCounts);
        $credited = $attCounts['Present'] + $attCounts['Late'] + $attCounts['Excused'];
        $attendancePct = $totalSessions > 0 ? round(($credited / $totalSessions) * 100, 1) : 100.0;
        $absences = $attCounts['Absent'];

        // Three-state compliance status:
        // Complete: service hours >= required AND all requirements completed
        // Incomplete: no progress yet, OR reached absence threshold with unmet requirements
        // In Progress: at least one hour or one completed requirement, but not complete
        $allReqsMet = ($reqTotal === 0) ? true : ($reqCompleted >= $reqTotal);
        $hasUnmetReqs = ($reqCompleted < $reqTotal) || ($serviceHours < $reqHours);

        if ($serviceHours >= $reqHours && $allReqsMet) {
            $complianceStatus = 'Complete';
        } elseif (($serviceHours <= 0 && $reqCompleted === 0) || ($absences >= $absThreshold && $hasUnmetReqs)) {
            $complianceStatus = 'Incomplete';
        } else {
            $complianceStatus = 'In Progress';
        }

        $riskReasons = [];
        if ($absences >= $absThreshold) {
            $riskReasons[] = "{$absences} Absences (≥{$absThreshold})";
        }
        if ($reqOverdue > 0) {
            $riskReasons[] = "{$reqOverdue} Overdue Req.";
        }
        $isAtRisk = !empty($riskReasons);

        return [
            'student_id' => $studentId,
            'block_id' => $blockId,
            'service_hours' => $serviceHours,
            'required_hours' => $reqHours,
            'hours_pct' => $reqHours > 0 ? min(100, round(($serviceHours / $reqHours) * 100, 1)) : 100,
            'req_total' => $reqTotal,
            'req_completed' => $reqCompleted,
            'req_overdue' => $reqOverdue,
            'absences' => $absences,
            'present_count' => $attCounts['Present'],
            'late_count' => $attCounts['Late'],
            'excused_count' => $attCounts['Excused'],
            'total_sessions' => $totalSessions,
            'attendance_pct' => $attendancePct,
            'compliance_status' => $complianceStatus,
            'is_at_risk' => $isAtRisk,
            'risk_reasons' => $riskReasons
        ];
    }

    public static function badgeHtml(string $status): string {
        if ($status === 'Complete') {
            return '<span class="badge badge-present"><i class="fa-solid fa-circle-check"></i> Complete</span>';
        } elseif ($status === 'In Progress') {
            return '<span class="badge badge-late"><i class="fa-solid fa-spinner"></i> In Progress</span>';
        }
        return '<span class="badge badge-absent"><i class="fa-solid fa-circle-exclamation"></i> Incomplete</span>';
    }

    public static function activityTypeLabel(string $type): string {
        $map = [
            'class_session' => 'Class Session',
            'outreach_program' => 'Outreach Program',
            'literacy_activity' => 'Literacy Activity',
            'drill' => 'Drill',
            'seminar' => 'Seminar',
            'community_engagement' => 'Community Engagement',
            'other' => 'Other Activity'
        ];
        return $map[$type] ?? ucwords(str_replace('_', ' ', $type));
    }

    /**
     * Prevent CSV formula injection by prefixing cells starting with =, +, -, @ with a single quote.
     */
    public static function escapeCsvCell($val): string {
        $str = (string)($val ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Stream an Excel-compatible UTF-8 with BOM CSV download.
     */
    public static function outputCsv(string $filename, array $headers, array $rows): void {
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }
        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Microsoft Excel compatibility
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map([self::class, 'escapeCsvCell'], $headers));
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'escapeCsvCell'], $row));
        }
        fclose($out);
        exit;
    }
}
