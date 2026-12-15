<?php
/**
 * SEAIT NSTP - Authentication, Role Guard & CSRF Security
 * South East Asian Institute of Technology, Inc. (Tupi, South Cotabato)
 */

require_once __DIR__ . '/db.php';

class Auth {
    public static function check(): bool {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    public static function user(): ?array {
        if (!self::check()) {
            return null;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT u.*,
                   c.code AS course_code,
                   c.name AS course_name,
                   b.block_name,
                   b.block_number,
                   b.component AS block_component,
                   b.schedule AS block_schedule,
                   b.room AS block_room,
                   b.instructor_id AS block_instructor_id
            FROM users u
            LEFT JOIN courses c ON u.course_id = c.id
            LEFT JOIN blocks b ON u.block_id = b.id
            WHERE u.id = ?
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] === 'inactive') {
            self::logout();
            return null;
        }

        return $user;
    }

    public static function dashboardUrlForRole(string $role): string {
        if ($role === 'admin') {
            return BASE_URL . '/admin/dashboard.php';
        } elseif ($role === 'instructor') {
            return BASE_URL . '/app/instructor/dashboard.php';
        }
        return BASE_URL . '/app/student/dashboard.php';
    }

    public static function requireLogin(): void {
        if (!self::check()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
    }

    public static function requireRole($allowedRoles): array {
        self::requireLogin();
        $user = self::user();
        if (!$user) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }

        if (!is_array($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }

        if (!in_array($user['role'], $allowedRoles, true)) {
            // Strict role isolation: redirect to the user's own portal
            header('Location: ' . self::dashboardUrlForRole($user['role']));
            exit;
        }

        return $user;
    }

    public static function requireApiRole($allowedRoles): array {
        if (!self::check()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Authentication required.']);
            exit;
        }
        $user = self::user();
        if (!is_array($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }
        if (!$user || !in_array($user['role'], $allowedRoles, true)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Access denied for your role.']);
            exit;
        }
        return $user;
    }

    public static function login(string $identifier, string $password): array {
        $lockoutTime = 300; // 5 minutes
        $maxAttempts = 5;
        $currentTime = time();
        $failedAttempts = $_SESSION['failed_login_attempts'] ?? 0;
        $lastAttempt = $_SESSION['last_failed_login_time'] ?? 0;

        if ($failedAttempts >= $maxAttempts && ($currentTime - $lastAttempt) < $lockoutTime) {
            $remaining = (int)ceil(($lockoutTime - ($currentTime - $lastAttempt)) / 60);
            return [
                'success' => false,
                'message' => "Account temporarily locked after 5 failed attempts. Please wait {$remaining} minute(s)."
            ];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE username = ? OR student_id_number = ?
            LIMIT 1
        ");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string)$user['password_hash'])) {
            if ($user['status'] === 'inactive') {
                return [
                    'success' => false,
                    'message' => 'Your account is currently inactive. Please contact the NSTP Office.'
                ];
            }

            unset($_SESSION['failed_login_attempts'], $_SESSION['last_failed_login_time']);

            if (!headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            Database::logAudit((int)$user['id'], 'User Login', "Signed in as {$user['username']} ({$user['role']})");

            return [
                'success' => true,
                'role' => $user['role'],
                'redirect' => self::dashboardUrlForRole($user['role'])
            ];
        }

        $_SESSION['failed_login_attempts'] = $failedAttempts + 1;
        $_SESSION['last_failed_login_time'] = $currentTime;
        $attemptsLeft = max(0, $maxAttempts - $_SESSION['failed_login_attempts']);

        $msg = 'Invalid username/Student ID or password.';
        if ($attemptsLeft > 0 && $attemptsLeft <= 2) {
            $msg .= " ({$attemptsLeft} attempt(s) remaining before 5-minute lockout)";
        } elseif ($attemptsLeft === 0) {
            $msg = 'Too many failed login attempts. Locked out for 5 minutes.';
        }

        return ['success' => false, 'message' => $msg];
    }

    public static function getCsrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool {
        return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function requireCsrf(): void {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!self::verifyCsrfToken($token)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid or expired security token (CSRF). Please refresh the page.']);
            exit;
        }
    }

    public static function logout(): void {
        if (isset($_SESSION['user_id'])) {
            Database::logAudit((int)$_SESSION['user_id'], 'User Logout', 'Signed out of portal');
        }
        $_SESSION = [];
        if (session_id() !== '' || isset($_COOKIE[session_name()])) {
            @session_destroy();
        }
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    public static function instructorBlockIds(int $instructorId): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT DISTINCT id FROM blocks WHERE instructor_id = ?
            UNION
            SELECT DISTINCT block_id AS id FROM instructor_blocks WHERE instructor_id = ?
        ");
        $stmt->execute([$instructorId, $instructorId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
