<?php
/**
 * SEAIT NSTP - Unified Portal Login Page
 * South East Asian Institute of Technology, Inc. (Tupi, South Cotabato)
 */

require_once __DIR__ . '/config/auth.php';

$errorMessage = '';
$rememberedIdentifier = $_COOKIE['seait_remember_user'] ?? '';

if (Auth::check()) {
    $user = Auth::user();
    if ($user) {
        header('Location: ' . Auth::dashboardUrlForRole($user['role']));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = $_POST['csrf_token'] ?? '';
    if (!Auth::verifyCsrfToken($submittedCsrf)) {
        $errorMessage = 'Security verification failed or session expired. Please refresh and try again.';
    } else {
        $identifier = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $rememberMe = isset($_POST['remember_me']);

        if ($identifier === '' || $password === '') {
            $errorMessage = 'Please enter your Username/Student ID and Password.';
        } else {
            $result = Auth::login($identifier, $password);
            if ($result['success']) {
                if ($rememberMe) {
                    setcookie('seait_remember_user', $identifier, time() + (86400 * 30), '/');
                } else {
                    setcookie('seait_remember_user', '', time() - 3600, '/');
                }
                header('Location: ' . $result['redirect']);
                exit;
            } else {
                $errorMessage = $result['message'];
                $rememberedIdentifier = $identifier;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="theme-color" content="#150205">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Sign In | SEAIT ACT – NSTP Portal</title>
    <link rel="manifest" href="<?= BASE_URL ?>/app/manifest.json">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/seait_logo.png">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= file_exists(__DIR__ . '/assets/css/style.css') ? filemtime(__DIR__ . '/assets/css/style.css') : time() ?>">

    <script>
        (function() {
            try {
                var savedTheme = localStorage.getItem('seait_theme') || localStorage.getItem('seait_act_theme') || 'dark';
                document.documentElement.setAttribute('data-theme', savedTheme === 'light' ? 'light' : 'dark');
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body.login-body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #070204;
            background-image:
                url('<?= BASE_URL ?>/assets/images/crimson_bg.jpg'),
                linear-gradient(135deg, rgba(107,0,0,0.45) 0%, transparent 55%),
                linear-gradient(225deg, rgba(51,0,0,0.65) 10%, transparent 60%),
                linear-gradient(180deg, #070204 0%, #140307 100%);
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: #F8FAFC;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }
        .ambient-glow-left {
            position: fixed;
            top: 25%;
            left: 6%;
            width: 550px;
            height: 550px;
            background: radial-gradient(circle, rgba(225,29,72,.30) 0%, rgba(225,29,72,.08) 45%, transparent 70%);
            filter: blur(50px);
            pointer-events: none;
            z-index: 0;
        }
        .ambient-glow-right {
            position: fixed;
            top: 20%;
            right: 10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(225,29,72,.20) 0%, rgba(225,29,72,.05) 45%, transparent 70%);
            filter: blur(60px);
            pointer-events: none;
            z-index: 0;
        }
        .login-page-wrapper {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-layout-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1220px;
            width: 100%;
            gap: 70px;
            padding: 40px 24px;
            margin: auto;
        }
        .brand-hero-col {
            flex: 1;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
        }
        .brand-circle-logo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: radial-gradient(circle at 35% 30%, #f43f5e 0%, #be123c 45%, #881337 75%, #4c0519 100%);
            border: 2px solid rgba(255,255,255,.22);
            padding: 3px;
            box-shadow: 0 0 20px rgba(225,29,72,.55), inset 0 2px 4px rgba(255,255,255,.35);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .brand-circle-logo:hover {
            transform: scale(1.04);
            box-shadow: 0 0 40px rgba(225,29,72,.80), inset 0 2px 6px rgba(255,255,255,.45);
        }
        .brand-circle-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,.5));
        }
        .official-badge-pill {
            display: inline-flex;
            align-items: center;
            padding: 6px 18px;
            background: rgba(185,28,28,.22);
            border: 1px solid rgba(239,68,68,.42);
            border-radius: 9999px;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: 1.2px;
            color: #fca5a5;
            text-transform: uppercase;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            margin-bottom: 16px;
        }
        .brand-hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3.5rem;
            font-weight: 900;
            color: #ffffff;
            line-height: 1.08;
            margin-bottom: 12px;
        }
        .act-word-wrap {
            position: relative;
            display: inline-block;
        }
        .act-underline-bar {
            position: absolute;
            left: 0;
            right: 0;
            bottom: -6px;
            height: 4px;
            background: #ef4444;
            box-shadow: 0 0 12px rgba(239,68,68,.9);
            border-radius: 2px;
        }
        .brand-hero-subtitle {
            font-size: 1.05rem;
            color: #cbd5e1;
            font-weight: 500;
            margin-top: 8px;
        }
        .inst-title-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 22px;
        }
        .inst-accent-bar {
            width: 3px;
            height: 16px;
            background: #ef4444;
            border-radius: 2px;
            flex-shrink: 0;
            box-shadow: 0 0 8px rgba(239,68,68,.75);
        }
        .inst-text {
            font-size: .82rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .8px;
            color: #ffffff;
        }
        .features-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 30px;
        }
        .feature-item-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(22,6,10,.75);
            border: 1px solid rgba(239,68,68,.28);
            border-radius: 9999px;
            padding: 8px 16px;
            font-size: .8rem;
            font-weight: 600;
            color: #f8fafc;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .feature-item-pill:hover {
            transform: translateY(-2px);
            border-color: rgba(239,68,68,.65);
        }
        .login-card-col {
            width: 100%;
            max-width: 440px;
            flex-shrink: 0;
        }
        .auth-glass-card {
            position: relative;
            width: 100%;
            background: rgba(18,6,9,.78);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(239,68,68,.22);
            border-top: 2px solid rgba(239,68,68,.85);
            border-radius: 24px;
            padding: 38px 34px;
            box-shadow: 0 25px 60px rgba(0,0,0,.85), 0 0 35px rgba(220,38,38,.16);
            overflow: hidden;
        }
        .auth-glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 15%;
            right: 15%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #ef4444, #f43f5e, transparent);
        }
        .card-heading-title {
            font-size: 1.65rem;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 4px;
        }
        .card-heading-sub {
            font-size: .86rem;
            color: #94a3b8;
            margin-bottom: 24px;
        }
        .auth-error-alert {
            background: rgba(239,68,68,.15);
            border: 1px solid rgba(239,68,68,.35);
            color: #fca5a5;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: .84rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }
        .auth-form-group {
            margin-bottom: 16px;
        }
        .auth-input-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: .82rem;
            font-weight: 600;
            color: #e2e8f0;
            margin-bottom: 8px;
        }
        .auth-input-wrap {
            position: relative;
            width: 100%;
        }
        .auth-text-input {
            width: 100%;
            height: 46px;
            background: rgba(8,2,4,.65);
            border: 1px solid rgba(255,255,255,.10);
            border-radius: 12px;
            color: #fff;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: .88rem;
            padding: 0 16px;
            outline: none;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .auth-text-input.has-toggle {
            padding-right: 44px;
        }
        .auth-text-input:focus {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239,68,68,.25);
        }
        .password-eye-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 32px;
            padding: 0;
            border: none;
            background: transparent;
            color: #94a3b8;
            cursor: pointer;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .password-eye-btn:hover {
            color: #ffffff;
            background: rgba(255,255,255,.06);
        }
        .auth-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 6px 0 22px;
            font-size: .82rem;
        }
        .remember-checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #94a3b8;
            cursor: pointer;
            user-select: none;
        }
        .remember-checkbox-label input[type="checkbox"] {
            accent-color: #ef4444;
            width: 16px;
            height: 16px;
            cursor: pointer;
        }
        .forgot-password-link {
            color: #ef4444;
            text-decoration: none;
            font-weight: 600;
        }
        .forgot-password-link:hover {
            text-decoration: underline;
        }
        .forgot-note-box {
            display: none;
            background: rgba(239,68,68,.12);
            border: 1px solid rgba(239,68,68,.32);
            color: #fecaca;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: .78rem;
            margin-bottom: 16px;
            line-height: 1.45;
        }
        .forgot-note-box.show {
            display: block;
        }
        .auth-submit-btn {
            width: 100%;
            height: 48px;
            background: linear-gradient(135deg, #ef4444, #dc2626 50%, #b91c1c);
            border: 1px solid rgba(239,68,68,.5);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: .92rem;
            font-weight: 700;
            color: #ffffff;
            box-shadow: 0 8px 25px rgba(220,38,38,.45);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform .2s cubic-bezier(.16,1,.3,1), box-shadow .2s ease;
        }
        .auth-submit-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 28px rgba(220,38,38,.6);
        }
        .install-app-divider {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 18px 0 12px;
            color: #64748b;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .8px;
        }
        .install-app-divider::before,
        .install-app-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255,255,255,.1);
        }
        .install-app-btn {
            width: 100%;
            min-height: 44px;
            padding: 10px 14px;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(16, 185, 129, 0.42);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: .82rem;
            font-weight: 700;
            color: #6ee7b7;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            transition: all .2s ease;
        }
        .install-app-btn:hover {
            background: rgba(16, 185, 129, 0.24);
            border-color: rgba(16, 185, 129, 0.7);
            color: #ffffff;
            transform: translateY(-1px);
        }
        .pwa-guide-step {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            text-align: left;
        }
        .pwa-guide-step-icon {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        @media (max-width: 1024px) {
            .login-layout-container {
                flex-direction: column;
                gap: 28px;
                padding: 28px 18px;
                text-align: center;
            }
            .brand-hero-col {
                align-items: center;
                text-align: center;
                max-width: 100%;
            }
            .brand-hero-title {
                font-size: clamp(2.1rem, 6vw, 2.8rem);
            }
            .inst-title-row,
            .features-pill-row {
                justify-content: center;
            }
        }
        @media (max-width: 768px) {
            .login-page-wrapper {
                min-height: 100dvh;
                align-items: flex-start;
                padding-top: env(safe-area-inset-top, 12px);
                padding-bottom: env(safe-area-inset-bottom, 16px);
            }
            .login-layout-container {
                gap: 20px;
                padding: 20px 16px 28px;
            }
            .brand-circle-logo {
                width: 74px;
                height: 74px;
                margin-bottom: 12px;
            }
            .official-badge-pill {
                margin-bottom: 8px;
                padding: 4px 14px;
                font-size: .66rem;
            }
            .brand-hero-subtitle {
                font-size: .88rem;
                margin-top: 4px;
            }
            .inst-title-row {
                margin-top: 12px;
            }
            .inst-text {
                font-size: .72rem;
            }
            .features-pill-row {
                margin-top: 14px;
                gap: 6px;
            }
            .feature-item-pill {
                padding: 6px 12px;
                font-size: .72rem;
            }
            .auth-text-input {
                font-size: 16px;
            }
        }
        @media (max-width: 480px) {
            .brand-hero-title {
                font-size: 2rem;
            }
            .auth-glass-card {
                padding: 24px 18px;
                border-radius: 20px;
            }
            .card-heading-title {
                font-size: 1.4rem;
            }
        }
    </style>
</head>
<body class="login-body">
    <div class="ambient-glow-left"></div>
    <div class="ambient-glow-right"></div>

    <div class="login-page-wrapper">
        <div class="login-layout-container">
            <!-- Left Column: Brand Hero -->
            <div class="brand-hero-col">
                <div class="brand-circle-logo">
                    <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="SEAIT Seal">
                </div>

                <div class="official-badge-pill">OFFICIAL NSTP PORTAL</div>

                <h1 class="brand-hero-title">
                    SEAIT <span class="act-word-wrap">ACT<span class="act-underline-bar"></span></span>
                </h1>

                <p class="brand-hero-subtitle">Academic &amp; Community Training System – NSTP</p>

                <div class="inst-title-row">
                    <span class="inst-accent-bar"></span>
                    <span class="inst-text">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC. (TUPI)</span>
                </div>

                <div class="features-pill-row">
                    <div class="feature-item-pill">
                        <span>📍 QR Check-in</span>
                    </div>
                    <div class="feature-item-pill">
                        <span>📋 Student Records</span>
                    </div>
                    <div class="feature-item-pill">
                        <span>🎓 Block Management</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Glass Login Card -->
            <div class="login-card-col">
                <div class="auth-glass-card">
                    <h2 class="card-heading-title">Welcome back</h2>
                    <p class="card-heading-sub">Sign in to continue to your portal</p>

                    <?php if ($errorMessage !== ''): ?>
                        <div class="auth-error-alert" role="alert">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span><?= htmlspecialchars($errorMessage) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="forgot-note-box" id="forgotNoteBox">
                        <i class="fa-solid fa-circle-info" style="margin-right: 6px; color: #ef4444;"></i>
                        <strong>Password Reset Notice:</strong> Please contact the <strong>NSTP Office</strong> or your assigned NSTP Instructor with your official SEAIT Student ID to reset your password.
                    </div>

                    <form method="POST" action="<?= BASE_URL ?>/login.php" autocomplete="on">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">

                        <div class="auth-form-group">
                            <label class="auth-input-label" for="username">
                                <i class="fa-solid fa-user" style="color: #38bdf8;"></i>
                                <span>Username or Student ID</span>
                            </label>
                            <div class="auth-input-wrap">
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    class="auth-text-input"
                                    placeholder="e.g. admin, prof.reyes, or 2023-04337"
                                    value="<?= htmlspecialchars($rememberedIdentifier) ?>"
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="auth-form-group">
                            <label class="auth-input-label" for="password">
                                <i class="fa-solid fa-lock" style="color: #f59e0b;"></i>
                                <span>Password</span>
                            </label>
                            <div class="auth-input-wrap">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="auth-text-input has-toggle"
                                    placeholder="Enter your password"
                                    required
                                >
                                <button type="button" class="password-eye-btn" id="togglePwdBtn" title="Show/Hide Password" aria-label="Show or hide password">
                                    <i class="fa-solid fa-eye" id="togglePwdIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="auth-options-row">
                            <label class="remember-checkbox-label">
                                <input type="checkbox" name="remember_me" <?= $rememberedIdentifier !== '' ? 'checked' : '' ?>>
                                <span>Remember me</span>
                            </label>
                            <a href="javascript:void(0)" class="forgot-password-link" id="forgotPwdLink">Forgot password?</a>
                        </div>

                        <button type="submit" class="auth-submit-btn">
                            <span>Sign In to Portal &rarr;</span>
                        </button>

                        <div class="install-app-divider">Mobile App (Instructor &amp; Student)</div>
                        <button type="button" class="install-app-btn" id="loginInstallAppBtn" onclick="handleInstallMobileApp()">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                            <span id="loginInstallAppBtnText">Download / Install Mobile App</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php $hasApkFile = file_exists(__DIR__ . '/downloads/SEAIT-NSTP.apk'); ?>
    <!-- Install Mobile App Modal -->
    <div class="modal-backdrop" id="installMobileAppModal">
        <div class="modal-card" style="max-width:460px;">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fa-solid fa-mobile-screen-button" style="color:#10B981;margin-right:8px;"></i>Install SEAIT NSTP Mobile App</h3>
                <button type="button" class="modal-close-btn" onclick="document.getElementById('installMobileAppModal').classList.remove('show')">&times;</button>
            </div>
            <div class="modal-body" style="gap:12px;">
                <div style="display:flex;align-items:center;gap:12px;padding:12px;border-radius:14px;background:rgba(220,38,38,.12);border:1px solid rgba(239,68,68,.28);">
                    <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="SEAIT" style="width:46px;height:46px;border-radius:50%;object-fit:contain;">
                    <div style="text-align:left;">
                        <div style="font-weight:800;font-size:.92rem;color:#fff;">SEAIT ACT – NSTP App</div>
                        <div style="font-size:.74rem;color:#cbd5e1;">Works full-screen on Android &amp; iPhone with QR Attendance &amp; Student ID Pass</div>
                    </div>
                </div>

                <button type="button" class="btn btn-primary" id="modalNativeInstallBtn" style="display:none;width:100%;justify-content:center;" onclick="triggerDeferredPwaPrompt()">
                    <i class="fa-solid fa-download"></i> Install App Now (1-Tap)
                </button>

                <?php if ($hasApkFile): ?>
                    <a href="<?= BASE_URL ?>/downloads/SEAIT-NSTP.apk" download="SEAIT-NSTP.apk" class="btn btn-primary" style="width:100%;justify-content:center;background:linear-gradient(135deg,#10b981,#059669);border-color:#10b981;">
                        <i class="fa-brands fa-android"></i> Download Android APK (SEAIT-NSTP.apk)
                    </a>
                <?php endif; ?>

                <div class="pwa-guide-step">
                    <div class="pwa-guide-step-icon tile-emerald"><i class="fa-brands fa-android"></i></div>
                    <div>
                        <strong style="font-size:.82rem;color:#fff;display:block;margin-bottom:2px;">Android (Chrome / Edge / Samsung)</strong>
                        <span style="font-size:.74rem;color:#cbd5e1;line-height:1.4;display:block;">
                            Tap the browser menu <strong>(&#8942;)</strong> at the top-right corner, then tap <strong>"Install app"</strong> or <strong>"Add to Home screen"</strong>.
                        </span>
                    </div>
                </div>

                <div class="pwa-guide-step">
                    <div class="pwa-guide-step-icon tile-cyan"><i class="fa-brands fa-apple"></i></div>
                    <div>
                        <strong style="font-size:.82rem;color:#fff;display:block;margin-bottom:2px;">iPhone / iPad (Safari)</strong>
                        <span style="font-size:.74rem;color:#cbd5e1;line-height:1.4;display:block;">
                            Tap the <strong>Share</strong> button <i class="fa-solid fa-arrow-up-from-bracket"></i> at the bottom of Safari, then select <strong>"Add to Home Screen"</strong>.
                        </span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" style="grid-column:1/-1;" onclick="document.getElementById('installMobileAppModal').classList.remove('show')">Got It</button>
            </div>
        </div>
    </div>

    <script>
        var deferredLoginPwaPrompt = null;

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js').catch(function() {
                navigator.serviceWorker.register('<?= BASE_URL ?>/app/sw.js').catch(function() {});
            });
        }

        window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            deferredLoginPwaPrompt = e;
            var nativeBtn = document.getElementById('modalNativeInstallBtn');
            if (nativeBtn) nativeBtn.style.display = 'inline-flex';
            var btnText = document.getElementById('loginInstallAppBtnText');
            if (btnText) btnText.textContent = 'Install Mobile App (1-Tap)';
        });

        async function handleInstallMobileApp() {
            if (deferredLoginPwaPrompt) {
                deferredLoginPwaPrompt.prompt();
                var choice = await deferredLoginPwaPrompt.userChoice;
                if (choice && choice.outcome === 'accepted') {
                    deferredLoginPwaPrompt = null;
                    return;
                }
            }
            document.getElementById('installMobileAppModal')?.classList.add('show');
        }

        async function triggerDeferredPwaPrompt() {
            if (!deferredLoginPwaPrompt) return;
            deferredLoginPwaPrompt.prompt();
            await deferredLoginPwaPrompt.userChoice;
            deferredLoginPwaPrompt = null;
            document.getElementById('installMobileAppModal')?.classList.remove('show');
        }

        document.getElementById('installMobileAppModal')?.addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('show');
        });

        document.getElementById('togglePwdBtn')?.addEventListener('click', function() {
            var input = document.getElementById('password');
            var icon = document.getElementById('togglePwdIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-solid fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fa-solid fa-eye';
            }
        });

        document.getElementById('forgotPwdLink')?.addEventListener('click', function() {
            var note = document.getElementById('forgotNoteBox');
            note.classList.toggle('show');
        });
    </script>
</body>
</html>
