<?php
// includes/config.php
// Database Configuration — update credentials as needed
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'order_management');
define('APP_NAME', 'OrderFlow');
define('APP_VERSION', '1.0');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Connect to DB
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Auth helpers
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function currentUser() {
    if (!isLoggedIn()) return null;
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Flash messages
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Status helpers
function statusBadge($status) {
    $map = [
        'pending'    => ['label' => 'Pending',    'class' => 'badge-pending'],
        'processing' => ['label' => 'Processing', 'class' => 'badge-processing'],
        'shipped'    => ['label' => 'Shipped',    'class' => 'badge-shipped'],
        'delivered'  => ['label' => 'Delivered',  'class' => 'badge-delivered'],
        'cancelled'  => ['label' => 'Cancelled',  'class' => 'badge-cancelled'],
    ];
    return $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-default'];
}

function paymentBadge($status) {
    $map = [
        'unpaid'   => ['label' => 'Unpaid',   'class' => 'pay-unpaid'],
        'paid'     => ['label' => 'Paid',     'class' => 'pay-paid'],
        'refunded' => ['label' => 'Refunded', 'class' => 'pay-refunded'],
    ];
    return $map[$status] ?? ['label' => ucfirst($status), 'class' => ''];
}

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}
function formatDateTime($date) {
    return date('M d, Y H:i', strtotime($date));
}
