<?php
require_once __DIR__ . '/../../config/auth.php';
Auth::requireRole('instructor');
header('Location: ' . BASE_URL . '/app/instructor/dashboard.php');
exit;
