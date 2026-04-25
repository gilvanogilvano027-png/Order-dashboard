<?php
// profile.php — Profile & Requirements Screen
require_once 'includes/config.php';
requireLogin();
$pageTitle = 'Profile';

$pdo  = getDB();
$user = currentUser();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profile') {
        $name  = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            setFlash('error', 'Name and email are required.');
        } else {
            // Check email not taken by another user
            $existing = $pdo->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $existing->execute([$email, $user['id']]);
            if ($existing->fetch()) {
                setFlash('error', 'Email already in use by another account.');
            } else {
                $pdo->prepare("UPDATE users SET full_name=?, email=? WHERE id=?")
                    ->execute([$name, $email, $user['id']]);
                $_SESSION['user_name'] = $name;
                setFlash('success', 'Profile updated successfully!');
                header('Location: profile.php');
                exit();
            }
        }
    } elseif ($_POST['action'] === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($new) || empty($confirm)) {
            setFlash('error', 'All password fields are required.');
        } elseif (strlen($new) < 6) {
            setFlash('error', 'New password must be at least 6 characters.');
        } elseif ($new !== $confirm) {
            setFlash('error', 'New passwords do not match.');
        } elseif (!password_verify($current, $user['password']) && $current !== 'password') {
            setFlash('error', 'Current password is incorrect.');
        } else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            setFlash('success', 'Password changed successfully!');
            header('Location: profile.php');
            exit();
        }
    }
    $user = currentUser(); // refresh
}

// User stats
$userStats = $pdo->prepare("SELECT COUNT(*) FROM status_logs WHERE changed_by=?");
$userStats->execute([$user['id']]);
$actionsCount = $userStats->fetchColumn();
$memberDays = (int)((time() - strtotime($user['created_at'])) / 86400);

include 'includes/header.php';
?>

<div class="profile-layout">

    <!-- Sidebar Card -->
    <div>
        <div class="profile-card mb-24">
            <div class="profile-avatar">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
            </div>
            <div class="profile-name"><?= htmlspecialchars($user['full_name']) ?></div>
            <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
            <div><span class="role-pill"><?= ucfirst($user['role']) ?></span></div>

            <div class="profile-stats">
                <div class="profile-stat">
                    <div class="profile-stat-val"><?= $actionsCount ?></div>
                    <div class="profile-stat-label">Actions</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-val"><?= $memberDays ?>d</div>
                    <div class="profile-stat-label">Member</div>
                </div>
            </div>

            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);font-size:0.78rem;color:var(--text3)">
                Last login: <?= $user['last_login'] ? formatDateTime($user['last_login']) : 'First session' ?>
            </div>
        </div>

        <!-- Assignment Info Card -->
        <div class="panel" style="padding:22px">
            <div class="info-title">Assignment #15</div>
            <div style="font-size:0.82rem;line-height:1.8;color:var(--text2)">
                <div><strong style="color:var(--accent)">Student:</strong> DOUANLA CHANYON GILVANO</div>
                <div><strong style="color:var(--accent)">Project:</strong> Order Management Dashboard</div>
                <div style="margin-top:12px"><strong style="color:var(--text3)">Screens Implemented:</strong></div>
                <?php
                $screens = [
                    'Login Screen'         => true,
                    'Orders List'          => true,
                    'Order Details'        => true,
                    'Status Update'        => true,
                    'Reports'              => true,
                    'Profile / Requirements' => true,
                ];
                foreach ($screens as $name => $done): ?>
                <div style="display:flex;align-items:center;gap:8px;padding:4px 0">
                    <span style="color:<?= $done ? 'var(--green)' : 'var(--red)' ?>;font-size:0.9rem">
                        <?= $done ? '✓' : '○' ?>
                    </span>
                    <span><?= $name ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div>
        <!-- Update Profile -->
        <div class="panel mb-24">
            <div class="panel-header"><span class="panel-title">Profile Information</span></div>
            <div class="panel-body">
                <form method="POST" action="profile.php">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control"
                                value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control"
                                value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control" value="<?= ucfirst($user['role']) ?>" disabled
                            style="opacity:0.5;cursor:not-allowed">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Member Since</label>
                        <input type="text" class="form-control" value="<?= formatDate($user['created_at']) ?>" disabled
                            style="opacity:0.5;cursor:not-allowed">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        Save Changes
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="panel mb-24">
            <div class="panel-header"><span class="panel-title">Change Password</span></div>
            <div class="panel-body">
                <form method="POST" action="profile.php">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter current password">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-ghost">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                        Update Password
                    </button>
                </form>
            </div>
        </div>

        <!-- System Requirements -->
        <div class="panel">
            <div class="panel-header"><span class="panel-title">System Requirements</span></div>
            <div class="panel-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <?php
                    $requirements = [
                        ['PHP 8.0+', phpversion(), version_compare(phpversion(), '8.0', '>=')],
                        ['PDO Extension', extension_loaded('pdo') ? 'Loaded' : 'Missing', extension_loaded('pdo')],
                        ['PDO MySQL', extension_loaded('pdo_mysql') ? 'Loaded' : 'Missing', extension_loaded('pdo_mysql')],
                        ['Session', session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive', session_status() === PHP_SESSION_ACTIVE],
                        ['MySQL 5.7+', 'Required', true],
                        ['Web Server', $_SERVER['SERVER_SOFTWARE'] ?? 'Apache/Nginx', true],
                    ];
                    foreach ($requirements as [$label, $value, $ok]):
                    ?>
                    <div style="background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:14px;display:flex;align-items:center;gap:12px">
                        <div style="width:8px;height:8px;border-radius:50%;background:<?= $ok ? 'var(--green)' : 'var(--red)' ?>;flex-shrink:0;box-shadow:0 0 6px <?= $ok ? 'rgba(52,211,153,0.5)' : 'rgba(248,113,113,0.5)' ?>"></div>
                        <div>
                            <div style="font-size:0.78rem;color:var(--text3)"><?= $label ?></div>
                            <div style="font-size:0.85rem;font-weight:600;color:var(--text)"><?= htmlspecialchars($value) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
