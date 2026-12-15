<?php
/**
 * SEAIT NSTP - Quizzes & Timed Quiz Attempts API (Instructor & Student)
 */

require_once __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');

$user = Auth::requireApiRole(['admin', 'instructor', 'student']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

Auth::requireCsrf();
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$role = $user['role'];
$action = $_POST['action'] ?? '';

if (in_array($role, ['instructor', 'admin'], true)) {
    $allowedBlocks = ($role === 'instructor')
        ? Auth::instructorBlockIds($uid)
        : array_map('intval', $pdo->query("SELECT id FROM blocks")->fetchAll(PDO::FETCH_COLUMN));

    if ($action === 'create_quiz') {
        $targetBlocks = [];
        if (!empty($_POST['block_ids']) && is_array($_POST['block_ids'])) {
            foreach ($_POST['block_ids'] as $bid) {
                if ($bid === 'all') {
                    $targetBlocks = $allowedBlocks;
                    break;
                }
                $bInt = (int)$bid;
                if (in_array($bInt, $allowedBlocks, true)) {
                    $targetBlocks[] = $bInt;
                }
            }
        } elseif (!empty($_POST['block_id'])) {
            if ($_POST['block_id'] === 'all') {
                $targetBlocks = $allowedBlocks;
            } else {
                $bInt = (int)$_POST['block_id'];
                if (in_array($bInt, $allowedBlocks, true)) {
                    $targetBlocks[] = $bInt;
                }
            }
        }
        $targetBlocks = array_values(array_unique($targetBlocks));

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $timeLimit = max(1, (int)($_POST['time_limit'] ?? 15));
        $dueDate = trim($_POST['due_date'] ?? '');
        $allowRetake = !empty($_POST['allow_retake']) ? 1 : 0;
        $questionsRaw = $_POST['questions_json'] ?? '[]';
        $questions = json_decode($questionsRaw, true);

        if (empty($targetBlocks) || $title === '' || $dueDate === '') {
            echo json_encode(['success' => false, 'message' => 'Title, at least one block, and due date are required.']);
            exit;
        }
        if (!is_array($questions) || empty($questions)) {
            echo json_encode(['success' => false, 'message' => 'Please add at least one question to the quiz.']);
            exit;
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO quizzes (block_id, title, description, time_limit, due_date, allow_retake, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, 'active', ?)
        ");
        $qIns = $pdo->prepare("
            INSERT INTO quiz_questions (quiz_id, question_type, question_text, options_json, correct_answer, points, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $qCountInserted = 0;
        foreach ($targetBlocks as $blockId) {
            $stmt->execute([$blockId, $title, $description ?: null, $timeLimit, $dueDate, $allowRetake, $uid]);
            $quizId = (int)$pdo->lastInsertId();

            $order = 1;
            foreach ($questions as $q) {
                $qType = in_array($q['type'] ?? '', ['multiple_choice', 'true_false', 'identification'], true) ? $q['type'] : 'multiple_choice';
                $qText = trim($q['text'] ?? '');
                $qAns = trim($q['correct_answer'] ?? '');
                $qPts = max(1, (int)($q['points'] ?? 2));
                $optsJson = null;
                if ($qType === 'multiple_choice') {
                    $opts = is_array($q['options'] ?? null) ? array_values(array_filter(array_map('trim', $q['options']))) : ['Option A', 'Option B'];
                    $optsJson = json_encode($opts);
                } elseif ($qType === 'true_false') {
                    $optsJson = json_encode(['True', 'False']);
                }
                if ($qText !== '' && $qAns !== '') {
                    $qIns->execute([$quizId, $qType, $qText, $optsJson, $qAns, $qPts, $order++]);
                }
            }
            $qCountInserted = $order - 1;
        }
        $pdo->commit();

        $bCount = count($targetBlocks);
        Database::logAudit($uid, 'Create Quiz', "Created quiz '{$title}' for {$bCount} block(s) with {$qCountInserted} questions");
        echo json_encode([
            'success' => true,
            'message' => "Quiz '{$title}' published to {$bCount} block(s) successfully!"
        ]);
        exit;
    }

    if ($action === 'toggle_retake') {
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        $allow = (int)($_POST['allow_retake'] ?? 0) === 1 ? 1 : 0;
        $pdo->prepare("UPDATE quizzes SET allow_retake = ? WHERE id = ?")->execute([$allow, $quizId]);
        echo json_encode(['success' => true, 'message' => $allow ? 'Retakes enabled for this quiz.' : 'Retakes disabled (single attempt only).']);
        exit;
    }

    if ($action === 'delete_quiz') {
        $quizId = (int)($_POST['quiz_id'] ?? ($_POST['id'] ?? 0));
        $chk = $pdo->prepare("SELECT * FROM quizzes WHERE id = ? LIMIT 1");
        $chk->execute([$quizId]);
        $qz = $chk->fetch();
        if (!$qz) {
            echo json_encode(['success' => false, 'message' => 'Quiz not found.']);
            exit;
        }
        if ($role === 'instructor' && (int)$qz['created_by'] !== $uid && !in_array((int)$qz['block_id'], $allowedBlocks, true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized quiz deletion.']);
            exit;
        }
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM quiz_attempts WHERE quiz_id = ?")->execute([$quizId]);
        $pdo->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?")->execute([$quizId]);
        $pdo->prepare("DELETE FROM requirements WHERE requirement_type = 'quiz' AND linked_id = ?")->execute([$quizId]);
        $pdo->prepare("DELETE FROM quizzes WHERE id = ?")->execute([$quizId]);
        $pdo->commit();

        Database::logAudit($uid, 'Delete Quiz', "Deleted quiz #{$quizId} ('{$qz['title']}')");
        echo json_encode(['success' => true, 'message' => 'Quiz deleted successfully.']);
        exit;
    }
}

if ($role === 'student' && $action === 'submit_attempt') {
    $quizId = (int)($_POST['quiz_id'] ?? 0);
    $answersRaw = $_POST['answers_json'] ?? '{}';
    $answers = json_decode($answersRaw, true);
    if (!is_array($answers)) $answers = [];

    $qStmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ? AND block_id = ? LIMIT 1");
    $qStmt->execute([$quizId, (int)$user['block_id']]);
    $quiz = $qStmt->fetch();

    if (!$quiz) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found for your block.']);
        exit;
    }

    // Check existing attempt if allow_retake == 0
    $attStmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?");
    $attStmt->execute([$quizId, $uid]);
    $prevAttempts = (int)$attStmt->fetchColumn();
    if ($prevAttempts > 0 && (int)$quiz['allow_retake'] === 0) {
        echo json_encode(['success' => false, 'message' => 'You have already completed this quiz and retakes are not enabled.']);
        exit;
    }

    $questionsStmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY sort_order ASC, id ASC");
    $questionsStmt->execute([$quizId]);
    $questions = $questionsStmt->fetchAll();

    $score = 0;
    $totalPoints = 0;
    foreach ($questions as $q) {
        $pts = (int)$q['points'];
        $totalPoints += $pts;
        $qid = (string)$q['id'];
        $studentAns = isset($answers[$qid]) ? trim((string)$answers[$qid]) : '';
        $correctAns = trim((string)$q['correct_answer']);
        if ($studentAns !== '' && strcasecmp($studentAns, $correctAns) === 0) {
            $score += $pts;
        }
    }

    $ins = $pdo->prepare("
        INSERT INTO quiz_attempts (quiz_id, student_id, answers_json, score, total_points, taken_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $ins->execute([$quizId, $uid, json_encode($answers), $score, $totalPoints]);

    echo json_encode([
        'success' => true,
        'score' => $score,
        'total_points' => $totalPoints,
        'percentage' => $totalPoints > 0 ? round(($score / $totalPoints) * 100, 1) : 100,
        'message' => "Quiz submitted! Your score: {$score} / {$totalPoints}"
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
