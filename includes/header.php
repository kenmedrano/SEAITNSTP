<?php
/**
 * SEAIT NSTP - Shared HTML Head & Layout Wrapper
 */

require_once __DIR__ . '/../config/auth.php';

if (!isset($pageTitle)) $pageTitle = 'Dashboard';
if (!isset($activeTab)) $activeTab = 'dashboard';
if (!isset($activeSubTab)) $activeSubTab = '';

$currentUser = Auth::user();
$isPwaApp = in_array($currentUser['role'] ?? '', ['instructor', 'student'], true);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="theme-color" content="#150205">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SEAIT NSTP">
    <title><?= htmlspecialchars($pageTitle) ?> | SEAIT NSTP</title>

    <link rel="manifest" href="<?= BASE_URL ?>/app/manifest.json">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/seait_logo.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/images/seait_logo.png">

    <!-- Google Fonts: Poppins & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6.5.1 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Shared Master Stylesheet -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= file_exists(__DIR__ . '/../assets/css/style.css') ? filemtime(__DIR__ . '/../assets/css/style.css') : time() ?>">

    <script>
        window.SEAIT_BASE_URL = <?= json_encode(BASE_URL) ?>;
        window.SEAIT_CSRF_TOKEN = <?= json_encode(Auth::getCsrfToken()) ?>;
        (function() {
            try {
                var savedTheme = localStorage.getItem('seait_theme') || localStorage.getItem('seait_act_theme') || 'dark';
                document.documentElement.setAttribute('data-theme', savedTheme === 'light' ? 'light' : 'dark');
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>
<body class="<?= $isPwaApp ? 'pwa-portal' : 'admin-portal' ?>">
<div class="app-layout">
    <div class="mobile-sidebar-backdrop" id="mobileBackdrop"></div>
