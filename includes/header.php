<?php
// includes/header.php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$user = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> — <?= $pageTitle ?? 'Dashboard' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/animations.css">
</head>
<body>

<!-- Sidebar Navigation -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
                <rect width="12" height="12" rx="3" fill="var(--accent)"/>
                <rect x="16" width="12" height="12" rx="3" fill="var(--accent)" opacity="0.5"/>
                <rect y="16" width="12" height="12" rx="3" fill="var(--accent)" opacity="0.5"/>
                <rect x="16" y="16" width="12" height="12" rx="3" fill="var(--accent)"/>
            </svg>
        </div>
        <span class="logo-text"><?= APP_NAME ?></span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                <rect x="14" y="14" width="7" height="7" rx="1.5"/>
            </svg>
            <span>Dashboard</span>
        </a>
        <a href="orders.php" class="nav-item <?= in_array($currentPage, ['orders','order_detail','status_update']) ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                <rect x="9" y="3" width="6" height="4" rx="1.5"/>
                <path d="M9 12h6M9 16h4"/>
            </svg>
            <span>Orders</span>
            <span class="nav-badge" id="pendingCount">—</span>
        </a>
        <a href="reports.php" class="nav-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M18 20V10M12 20V4M6 20v-6"/>
            </svg>
            <span>Reports</span>
        </a>

        <div class="nav-section-label" style="margin-top:24px">Account</div>
        <a href="profile.php" class="nav-item <?= $currentPage === 'profile' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
            </svg>
            <span>Profile</span>
        </a>
        <a href="logout.php" class="nav-item nav-item-logout">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
            </svg>
            <span>Logout</span>
        </a>
    </nav>

    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?></div>
        <div class="user-info">
            <span class="user-name"><?= htmlspecialchars($user['full_name'] ?? '') ?></span>
            <span class="user-role"><?= ucfirst($user['role'] ?? '') ?></span>
        </div>
    </div>
</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Main Content -->
<main class="main-content">

    <!-- Top Bar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-btn" onclick="toggleSidebar()">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 6h18M3 12h18M3 18h18"/>
                </svg>
            </button>
            <h1 class="page-title"><?= $pageTitle ?? 'Dashboard' ?></h1>
        </div>
        <div class="topbar-right">
            <div class="topbar-date"><?= date('l, F j, Y') ?></div>
            <div class="topbar-avatar"><?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?></div>
        </div>
    </header>

    <!-- Flash Message -->
    <?php if ($flash): ?>
    <div class="flash-message flash-<?= $flash['type'] ?>" id="flashMsg">
        <span><?= htmlspecialchars($flash['message']) ?></span>
        <button onclick="document.getElementById('flashMsg').remove()">✕</button>
    </div>
    <?php endif; ?>

    <div class="page-body">
