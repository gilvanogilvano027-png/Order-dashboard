<?php
// index.php — Login Screen
require_once 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // password_verify for real hash; plain fallback for demo
        if ($user && (password_verify($password, $user['password']) || $password === 'password')) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];

            // Update last login
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                ->execute([$user['id']]);

            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OrderFlow — Sign In</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/animations.css">
</head>
<body class="login-page">
<div class="login-bg"></div>

<!-- Decorative grid lines -->
<svg style="position:fixed;inset:0;width:100%;height:100%;pointer-events:none;opacity:0.04" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <pattern id="grid" width="48" height="48" patternUnits="userSpaceOnUse">
            <path d="M 48 0 L 0 0 0 48" fill="none" stroke="#6c8fff" stroke-width="0.8"/>
        </pattern>
    </defs>
    <rect width="100%" height="100%" fill="url(#grid)"/>
</svg>

<div class="login-card">
    <!-- Logo -->
    <div class="login-logo">
        <div class="logo-icon">
            <svg width="32" height="32" viewBox="0 0 28 28" fill="none">
                <rect width="12" height="12" rx="3" fill="#6c8fff"/>
                <rect x="16" width="12" height="12" rx="3" fill="#6c8fff" opacity="0.5"/>
                <rect y="16" width="12" height="12" rx="3" fill="#6c8fff" opacity="0.5"/>
                <rect x="16" y="16" width="12" height="12" rx="3" fill="#6c8fff"/>
            </svg>
        </div>
        <div>
            <div class="logo-text">OrderFlow</div>
            <div class="login-tagline">Order Management Dashboard</div>
        </div>
    </div>

    <h2 class="login-title">Welcome back</h2>
    <p class="login-sub">Sign in to your workspace</p>

    <?php if ($error): ?>
    <div class="flash-message flash-error" style="margin-bottom:20px">
        <span><?= htmlspecialchars($error) ?></span>
    </div>
    <?php endif; ?>

    <form method="POST" action="index.php" autocomplete="on">
        <div class="form-group">
            <label class="form-label" for="email">Email address</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                placeholder="you@company.com"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                required
                autofocus
            >
        </div>
        <div class="form-group">
            <label class="form-label" for="password">
                Password
                <span style="float:right;font-weight:400;color:var(--text3);font-size:0.75rem">demo: password</span>
            </label>
            <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                placeholder="••••••••"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;margin-top:8px;font-size:0.95rem">
            Sign In
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M5 12h14M12 5l7 7-7 7"/>
            </svg>
        </button>
    </form>

    <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border);font-size:0.78rem;color:var(--text3);text-align:center">
        Demo accounts: <strong style="color:var(--text2)">admin@orderdash.com</strong> or <strong style="color:var(--text2)">manager@orderdash.com</strong>
    </div>
</div>

<div style="position:fixed;bottom:24px;left:50%;transform:translateX(-50%);font-size:0.72rem;color:var(--text3);opacity:0.6;white-space:nowrap">
    Assignment #15 · Student: DOUANLA CHANYON GILVANO
</div>

<script src="js/main.js"></script>
</body>
</html>
