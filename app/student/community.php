<?php
/**
 * SEAIT NSTP – Student Community Activities, Attendance & Released Documents (§4.2)
 * Displays upcoming and past community activities for the student's block,
 * the student's own time-in/time-out attendance and credited service hours,
 * and documents marked visible to students.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/compliance_helper.php';

$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT ca.*, b.block_name, u.full_name AS instructor_name,
           a.status AS my_att_status, a.time_in AS my_time_in, a.time_out AS my_time_out,
           (SELECT COALESCE(SUM(sh.hours), 0) FROM service_hours sh WHERE sh.student_id = ? AND sh.community_activity_id = ca.id) AS my_credited_hours
    FROM community_activities ca
    LEFT JOIN blocks b ON ca.block_id = b.id
    LEFT JOIN users u ON ca.created_by = u.id
    LEFT JOIN attendance a ON a.activity_id = ca.id AND a.student_id = ?
    WHERE ca.is_archived = 0
      AND (ca.block_id IS NULL OR ca.block_id = ?)
    ORDER BY ca.activity_date DESC, ca.time_start DESC
");
$stmt->execute([$uid, $uid, $blockId]);
$activities = $stmt->fetchAll();

// Released documents visible to students
$docsByActivity = [];
if (!empty($activities)) {
    $actIds = array_map(fn($a) => (int)$a['id'], $activities);
    $inAct = implode(',', array_fill(0, count($actIds), '?'));
    $dStmt = $pdo->prepare("SELECT * FROM activity_documents WHERE activity_id IN ($inAct) AND visible_to_students = 1 ORDER BY created_at DESC");
    $dStmt->execute($actIds);
    foreach ($dStmt->fetchAll() as $d) {
        $docsByActivity[(int)$d['activity_id']][] = $d;
    }
}

$pageTitle = 'Community Activities';
$activeTab = 'community';
$activeSubTab = 'community';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/app/student/qr_code.php" class="btn btn-primary">
        <i class="fa-solid fa-qrcode"></i> Show My QR ID
    </a>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-people-carry-box" style="color:var(--primary);margin-right:8px;"></i>NSTP Community Activities &amp; Field Records</h2>
                <span class="card-subtitle-text">Present your 2&times;2 Student QR ID to your instructor during Check-In and Check-Out</span>
            </div>
            <span class="badge badge-cyan"><?= count($activities) ?> Activity(s)</span>
        </div>

        <div style="padding:16px;" class="mobile-list-grid">
            <?php if (empty($activities)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fa-solid fa-calendar-xmark"></i></div>
                    <h3>No Community Activities Scheduled Yet</h3>
                    <p style="color:var(--text-muted);font-size:.86rem;">Upcoming outreach programs, drills, and seminars for your block will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($activities as $act): ?>
                    <?php
                        $aid = (int)$act['id'];
                        $docs = $docsByActivity[$aid] ?? [];
                        $mySt = $act['my_att_status'] ?: ($act['status'] === 'completed' ? 'Absent' : 'Not Checked In');
                        $myBadge = 'badge-cwts';
                        if ($mySt === 'Present') $myBadge = 'badge-present';
                        elseif ($mySt === 'Late') $myBadge = 'badge-late';
                        elseif ($mySt === 'Absent') $myBadge = 'badge-absent';

                        $commCertPayload = [
                            'type' => 'community_activity',
                            'activity_id' => $aid,
                            'activity_title' => $act['title'],
                            'activity_type' => $act['activity_type'],
                            'activity_type_label' => ComplianceHelper::activityTypeLabel($act['activity_type']),
                            'activity_date' => date('F d, Y', strtotime($act['activity_date'])),
                            'venue' => $act['venue'],
                            'service_hours' => (float)($act['my_credited_hours'] > 0 ? $act['my_credited_hours'] : $act['service_hours']),
                            'student_name' => $user['full_name'],
                            'student_id_number' => $user['student_id_number'] ?: $user['username'],
                            'block_name' => $user['block_name'] ?: ($act['block_name'] ?: 'NSTP Block'),
                            'instructor_name' => $act['instructor_name'] ?: 'Assigned NSTP Instructor'
                        ];
                    ?>
                    <div class="mobile-list-card filterable-card" style="cursor:default;flex-direction:column;align-items:stretch;gap:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                            <div style="flex:1;min-width:200px;">
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px;">
                                    <span class="badge badge-purple"><?= htmlspecialchars(ComplianceHelper::activityTypeLabel($act['activity_type'])) ?></span>
                                    <span class="badge badge-cyan"><?= strtoupper(htmlspecialchars($act['status'])) ?></span>
                                    <span class="badge badge-active"><?= (float)$act['service_hours'] ?> Service Hrs</span>
                                </div>
                                <strong style="font-size:.98rem;color:var(--text-main);overflow-wrap:anywhere;"><?= htmlspecialchars($act['title']) ?></strong>
                                <?php if (!empty($act['description'])): ?>
                                    <p style="font-size:.82rem;color:var(--text-muted);margin:4px 0 0;line-height:1.45;overflow-wrap:anywhere;">
                                        <?= nl2br(htmlspecialchars($act['description'])) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <span class="badge <?= $myBadge ?>"><?= htmlspecialchars($mySt) ?></span>
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;padding:10px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);font-size:.78rem;">
                            <div>
                                <span style="color:var(--text-muted);">Date &amp; Time:</span>
                                <div style="font-weight:700;"><?= date('M d, Y', strtotime($act['activity_date'])) ?> &bull; <?= date('h:i A', strtotime($act['time_start'])) ?></div>
                            </div>
                            <div>
                                <span style="color:var(--text-muted);">Venue:</span>
                                <div style="font-weight:700;color:var(--accent-emerald);"><?= htmlspecialchars($act['venue']) ?></div>
                            </div>
                            <div>
                                <span style="color:var(--text-muted);">My Time-In / Out:</span>
                                <div style="font-weight:700;">
                                    <?= !empty($act['my_time_in']) ? date('h:i A', strtotime($act['my_time_in'])) : '—' ?>
                                    /
                                    <?= !empty($act['my_time_out']) ? date('h:i A', strtotime($act['my_time_out'])) : '—' ?>
                                </div>
                            </div>
                            <div>
                                <span style="color:var(--text-muted);">Hours Credited:</span>
                                <div style="font-weight:800;color:var(--accent-cyan);"><?= round((float)$act['my_credited_hours'], 1) ?> / <?= (float)$act['service_hours'] ?> hrs</div>
                            </div>
                        </div>

                        <div style="display:flex;flex-wrap:wrap;gap:8px;padding-top:4px;">
                            <button type="button" class="btn btn-primary btn-sm" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode($commCertPayload), ENT_QUOTES) ?>)'>
                                <i class="fa-solid fa-certificate"></i> View Activity Certificate
                            </button>
                            <?php if (!empty($docs)): ?>
                                <?php foreach ($docs as $d): ?>
                                    <?php
                                        $docExt = strtolower(pathinfo($d['file_name'], PATHINFO_EXTENSION));
                                        $docPreviewPayload = [
                                            'type' => 'uploaded_file',
                                            'title' => $d['title'],
                                            'file_name' => $d['file_name'],
                                            'file_ext' => $docExt,
                                            'file_url' => BASE_URL . '/' . ltrim($d['file_path'], '/'),
                                            'download_url' => BASE_URL . '/api/community.php?action=download_doc&id=' . (int)$d['id']
                                        ];
                                    ?>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode($docPreviewPayload), ENT_QUOTES) ?>)'>
                                        <i class="fa-solid fa-eye"></i> View <?= htmlspecialchars($d['title']) ?>
                                    </button>
                                    <a href="<?= BASE_URL ?>/api/community.php?action=download_doc&id=<?= (int)$d['id'] ?>" class="btn btn-secondary btn-sm" style="text-decoration:none;">
                                        <i class="fa-solid fa-download"></i> Download
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
