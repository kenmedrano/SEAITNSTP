<?php
/**
 * SEAIT NSTP - Block Expansion & 40-Students-Per-Block Distribution Script
 * Ensures 13 active NSTP blocks exist and distributes 520 students into exactly 40 per block.
 */

require_once __DIR__ . '/../config/db.php';

$pdo = Database::getConnection();
$pdo->beginTransaction();

try {
    // 1. Ensure all 13 blocks exist
    $targetBlocks = [
        [1,  1, '01', 'BSIT-01',   'CWTS', 2, 'Sat 07:30 AM - 10:30 AM', 'IT Lab 101'],
        [2,  1, '02', 'BSIT-02',   'CWTS', 2, 'Sat 10:30 AM - 01:30 PM', 'IT Lab 102'],
        [3,  2, '01', 'BSCRIM-01', 'ROTC', 3, 'Sun 07:00 AM - 10:00 AM', 'SEAIT Grandstand / Field'],
        [4,  3, '01', 'BSED-01',   'LTS',  2, 'Sat 01:30 PM - 04:30 PM', 'Ed Bldg Rm 201'],
        [5,  4, '01', 'BSBA-01',   'CWTS', 3, 'Sat 10:30 AM - 01:30 PM', 'BA Hall Rm 104'],
        [6,  5, '01', 'BSA-01',    'CWTS', 3, 'Sun 10:00 AM - 01:00 PM', 'Agri Demo Farm'],
        [7,  1, '03', 'BSIT-03',   'CWTS', 2, 'Sun 07:30 AM - 10:30 AM', 'IT Lab 103'],
        [8,  1, '04', 'BSIT-04',   'CWTS', 2, 'Sun 01:30 PM - 04:30 PM', 'IT Lab 104'],
        [9,  1, '05', 'BSIT-05',   'CWTS', 3, 'Sat 07:30 AM - 10:30 AM', 'IT Lab 105'],
        [10, 2, '02', 'BSCRIM-02', 'ROTC', 3, 'Sun 01:00 PM - 04:00 PM', 'SEAIT Tactical Grounds'],
        [11, 3, '02', 'BSED-02',   'LTS',  2, 'Sun 10:30 AM - 01:30 PM', 'Ed Bldg Rm 202'],
        [12, 4, '02', 'BSBA-02',   'CWTS', 3, 'Sun 04:00 PM - 07:00 PM', 'BA Hall Rm 105'],
        [13, 5, '02', 'BSA-02',    'CWTS', 2, 'Sat 04:30 PM - 07:30 PM', 'Agri Extension Hall'],
    ];

    $upsertBlock = $pdo->prepare("
        INSERT INTO blocks (id, course_id, block_number, block_name, component, instructor_id, schedule, room, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ON DUPLICATE KEY UPDATE
            course_id = VALUES(course_id),
            block_number = VALUES(block_number),
            block_name = VALUES(block_name),
            component = VALUES(component),
            instructor_id = VALUES(instructor_id),
            schedule = VALUES(schedule),
            room = VALUES(room),
            status = 'active'
    ");

    $upsertInstBlock = $pdo->prepare("
        INSERT IGNORE INTO instructor_blocks (instructor_id, block_id)
        VALUES (?, ?)
    ");

    $blocksById = [];
    foreach ($targetBlocks as $b) {
        $upsertBlock->execute($b);
        $upsertInstBlock->execute([$b[5], $b[0]]);
        $blocksById[$b[0]] = [
            'id' => $b[0],
            'course_id' => $b[1],
            'block_name' => $b[3],
            'component' => $b[4],
            'instructor_id' => $b[5],
        ];
    }

    // 2. Check total students; if fewer than 520 (13 * 40), add remaining students so 13 * 40 = 520
    $totalDesired = count($targetBlocks) * 40; // 520
    $currentCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

    if ($currentCount < $totalDesired) {
        $needed = $totalDesired - $currentCount;
        $pwHash = '$2y$10$BSHTkJvv4.Cl7.B6UDq27u1AsTRqExRFEAtPCx4KHB2HWdluhaE.S'; // password123
        $firstNames = ['Adrian', 'Bea', 'Carlos', 'Diana', 'Enzo', 'Fiona', 'Gabriel', 'Hannah', 'Ivan', 'Jasmine', 'Kevin', 'Lara'];
        $lastNames  = ['Magsaysay', 'Quirino', 'Osmena', 'Laurel', 'Roxas', 'Macapagal', 'Garcia', 'Aguinaldo', 'Bonifacio', 'Mabini', 'Luna', 'Silang'];

        $maxIdNumRow = $pdo->query("SELECT MAX(CAST(SUBSTRING_INDEX(student_id_number, '-', -1) AS UNSIGNED)) FROM users WHERE role = 'student' AND student_id_number LIKE '2023-%'")->fetchColumn();
        $nextSeq = max(1511, ((int)$maxIdNumRow) + 1);

        $insUser = $pdo->prepare("
            INSERT INTO users (role, full_name, username, password_hash, student_id_number, course_id, component, year_level, block_id, email, phone, status, must_change_password)
            VALUES ('student', ?, ?, ?, ?, 1, 'CWTS', '1st Year', 1, ?, ?, 'active', 1)
        ");
        $insProf = $pdo->prepare("
            INSERT INTO student_profiles (user_id, student_id_number, course_id, block_id, component, year_level, registered_by)
            VALUES (?, ?, 1, 1, 'CWTS', '1st Year', 2)
        ");

        for ($i = 0; $i < $needed; $i++) {
            $seq = $nextSeq + $i;
            $fn = $firstNames[$i % count($firstNames)];
            $ln = $lastNames[$i % count($lastNames)];
            $fullName = "$fn $ln";
            $uname = strtolower($fn . '.' . $ln . $seq);
            $sid = sprintf('2023-%05d', $seq);
            $email = $uname . '@seait.edu.ph';
            $phone = sprintf('0918-555-%04d', $seq % 10000);

            $insUser->execute([$fullName, $uname, $pwHash, $sid, $email, $phone]);
            $newUid = (int)$pdo->lastInsertId();
            $insProf->execute([$newUid, $sid]);
        }
    }

    // 3. Distribute all 520 students so each of the 13 blocks has exactly 40 students
    // Keep seed students #4..#7 in Block 1, #8..#10 in Block 2, #11..#13 in Block 3
    $pinned = [
        4 => 1, 5 => 1, 6 => 1, 7 => 1,
        8 => 2, 9 => 2, 10 => 2,
        11 => 3, 12 => 3, 13 => 3,
    ];

    $blockQuotas = array_fill_keys(array_keys($blocksById), 40);
    $updUser = $pdo->prepare("UPDATE users SET block_id = ?, course_id = ?, component = ? WHERE id = ?");
    $updProf = $pdo->prepare("
        INSERT INTO student_profiles (user_id, student_id_number, course_id, block_id, component, year_level, registered_by)
        VALUES (?, ?, ?, ?, ?, '1st Year', 2)
        ON DUPLICATE KEY UPDATE
            course_id = VALUES(course_id),
            block_id = VALUES(block_id),
            component = VALUES(component)
    ");

    $allStudents = $pdo->query("SELECT id, student_id_number FROM users WHERE role = 'student' ORDER BY id ASC")->fetchAll();

    // First assign pinned seed students
    $unassignedStudents = [];
    foreach ($allStudents as $stu) {
        $uid = (int)$stu['id'];
        $sid = $stu['student_id_number'] ?: sprintf('2023-%05d', $uid);
        if (isset($pinned[$uid])) {
            $bId = $pinned[$uid];
            $bMeta = $blocksById[$bId];
            $updUser->execute([$bId, $bMeta['course_id'], $bMeta['component'], $uid]);
            $updProf->execute([$uid, $sid, $bMeta['course_id'], $bId, $bMeta['component']]);
            $blockQuotas[$bId]--;
        } else {
            $unassignedStudents[] = $stu;
        }
    }

    // Now fill each block up to 40 students
    $stuIdx = 0;
    $totalUnassigned = count($unassignedStudents);
    foreach ($blocksById as $bId => $bMeta) {
        $slots = $blockQuotas[$bId];
        for ($s = 0; $s < $slots && $stuIdx < $totalUnassigned; $s++, $stuIdx++) {
            $stu = $unassignedStudents[$stuIdx];
            $uid = (int)$stu['id'];
            $sid = $stu['student_id_number'] ?: sprintf('2023-%05d', $uid);
            $updUser->execute([$bId, $bMeta['course_id'], $bMeta['component'], $uid]);
            $updProf->execute([$uid, $sid, $bMeta['course_id'], $bId, $bMeta['component']]);
        }
    }

    $pdo->commit();
    echo "Successfully distributed students across " . count($targetBlocks) . " blocks (40 per block).\n";
    foreach ($pdo->query("SELECT b.id, b.block_name, b.component, (SELECT COUNT(*) FROM users u WHERE u.block_id = b.id AND u.role = 'student') AS cnt FROM blocks b ORDER BY b.id ASC") as $r) {
        echo sprintf(" - Block #%02d %-10s (%-4s): %d students\n", $r['id'], $r['block_name'], $r['component'], $r['cnt']);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}
