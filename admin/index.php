<?php
require_once __DIR__ . '/../config/auth.php';
Auth::requireRole('admin');
header('Location: ' . BASE_URL . '/admin/dashboard.php');
exit;
