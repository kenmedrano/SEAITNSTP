<?php
require_once __DIR__ . '/../../config/auth.php';
Auth::requireRole('student');
header('Location: ' . BASE_URL . '/app/student/dashboard.php');
exit;
