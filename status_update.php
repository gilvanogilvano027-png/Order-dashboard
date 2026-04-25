<?php
// status_update.php — Status Update Screen
require_once 'includes/config.php';
requireLogin();

$id  = intval($_GET['id'] ?? 0);
$pdo = getDB();

// Fetch order
$stmt = $pdo->prepare("
    SELECT o.*, c.name AS customer_name
    FROM orders o JOIN customers c ON o.customer_id=c.id
    WHERE o.id=?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Order not found.');
    header('Location: orders.php');
    exit();
}

$pageTitle = 'Update Order';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus  = $_POST['status'] ?? '';
    $newPayment = $_POST['payment_status'] ?? '';
    $note       = trim($_POST['note'] ?? '');

    $validStatus  = ['pending','processing','shipped','delivered','cancelled'];
    $validPayment = ['unpaid','paid','refunded'];

    if (!in_array($newStatus, $validStatus) || !in_array($newPayment, $validPayment)) {
        setFlash('error', 'Invalid status value.');
    } else {
        $oldStatus = $order['status'];

        // Update order
        $pdo->prepare("UPDATE orders SET status=?, payment_status=?, updated_at=NOW() WHERE id=?")
            ->execute([$newStatus, $newPayment, $id]);

        // Log status change if it changed
        if ($oldStatus !== $newStatus) {
            $pdo->prepare("
                INSERT INTO status_logs (order_id, old_status, new_status, changed_by, note, changed_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ")->execute([$id, $oldStatus, $newStatus, $_SESSION['user_id'], $note ?: null]);
        }

        setFlash('success', 'Order status updated successfully!');
        header('Location: order_detail.php?id=' . $id);
        exit();
    }
}

$badge = statusBadge($order['status']);

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<div class="d-flex gap-12 mb-24" style="font-size:0.82rem;color:var(--text3)">
    <a href="orders.php" style="color:var(--accent)">Orders</a>
    <span>›</span>
    <a href="order_detail.php?id=<?= $id ?>" style="color:var(--accent)"><?= htmlspecialchars($order['order_number']) ?></a>
    <span>›</span>
    <span style="color:var(--text)">Update Status</span>
</div>

<div style="max-width:680px">

    <!-- Order Summary Card -->
    <div class="panel mb-24" style="padding:22px">
        <div style="display:flex;align-items:center;gap:20px">
            <div style="width:50px;height:50px;background:rgba(108,143,255,0.1);border:1px solid rgba(108,143,255,0.2);
                border-radius:12px;display:flex;align-items:center;justify-content:center">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.8">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                    <rect x="9" y="3" width="6" height="4" rx="1.5"/>
                </svg>
            </div>
            <div>
                <div class="fw-700" style="font-size:1.05rem;font-family:var(--font-display)"><?= htmlspecialchars($order['order_number']) ?></div>
                <div class="text-muted mt-4"><?= htmlspecialchars($order['customer_name']) ?> · <?= formatCurrency($order['total_amount']) ?></div>
            </div>
            <div style="margin-left:auto">
                <span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
            </div>
        </div>
    </div>

    <!-- Update Form -->
    <div class="panel">
        <div class="panel-header"><span class="panel-title">Update Order Status</span></div>
        <div class="panel-body">
            <form method="POST" action="status_update.php?id=<?= $id ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Order Status</label>
                        <select name="status" class="form-control" id="statusSelect" onchange="updatePreview(this.value)">
                            <?php foreach(['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $order['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Payment Status</label>
                        <select name="payment_status" class="form-control">
                            <?php foreach(['unpaid','paid','refunded'] as $p): ?>
                            <option value="<?= $p ?>" <?= $order['payment_status']===$p?'selected':'' ?>><?= ucfirst($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Note <span class="text-muted">(optional)</span></label>
                    <textarea name="note" class="form-control" placeholder="Add a note about this status change…" rows="3"></textarea>
                </div>

                <!-- Status Preview -->
                <div id="statusPreview" style="background:var(--bg3);border:1px solid var(--border2);border-radius:10px;padding:16px;margin-bottom:20px">
                    <div style="font-size:0.78rem;color:var(--text3);margin-bottom:8px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">
                        Preview
                    </div>
                    <div style="display:flex;align-items:center;gap:12px">
                        <span class="text-muted">Current:</span>
                        <span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--text3)" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                        <span class="text-muted">New:</span>
                        <span id="previewBadge" class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                    </div>
                </div>

                <div class="d-flex gap-12">
                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        Save Changes
                    </button>
                    <a href="order_detail.php?id=<?= $id ?>" class="btn btn-ghost">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="mt-24" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
        <?php
        $nextMap = [
            'pending'    => ['processing', 'btn-primary', 'Start Processing'],
            'processing' => ['shipped',    'btn-primary', 'Mark as Shipped'],
            'shipped'    => ['delivered',  'btn-primary', 'Mark as Delivered'],
        ];
        $cancelable = in_array($order['status'], ['pending','processing']);
        ?>
        <?php if (isset($nextMap[$order['status']])): ?>
        <?php [$nextS, $cls, $lbl] = $nextMap[$order['status']]; ?>
        <a href="status_update.php?id=<?= $id ?>&quick=<?= $nextS ?>"
           class="btn <?= $cls ?>"
           onclick="return confirm('Move order to <?= ucfirst($nextS) ?>?')"
           style="justify-content:center">
            ⚡ <?= $lbl ?>
        </a>
        <?php endif; ?>
        <?php if ($cancelable): ?>
        <a href="status_update.php?id=<?= $id ?>&quick=cancelled"
           class="btn btn-danger"
           onclick="return confirm('Are you sure you want to cancel this order?')"
           style="justify-content:center">
            ✕ Cancel Order
        </a>
        <?php endif; ?>
    </div>
</div>

<script>
const statusInfo = {
    pending:    { class: 'badge-pending',    label: 'Pending' },
    processing: { class: 'badge-processing', label: 'Processing' },
    shipped:    { class: 'badge-shipped',    label: 'Shipped' },
    delivered:  { class: 'badge-delivered',  label: 'Delivered' },
    cancelled:  { class: 'badge-cancelled',  label: 'Cancelled' },
};
function updatePreview(val) {
    const info = statusInfo[val];
    const badge = document.getElementById('previewBadge');
    if (badge && info) {
        badge.className = 'badge ' + info.class;
        badge.textContent = info.label;
        badge.style.animation = 'slideDown 0.2s ease';
        setTimeout(() => badge.style.animation = '', 300);
    }
}
</script>

<?php
// Handle quick action (GET shortcut)
if (isset($_GET['quick'])) {
    $quickStatus = $_GET['quick'];
    $validStatus = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($quickStatus, $validStatus)) {
        $oldStatus = $order['status'];
        $pdo->prepare("UPDATE orders SET status=?, updated_at=NOW() WHERE id=?")
            ->execute([$quickStatus, $id]);
        if ($oldStatus !== $quickStatus) {
            $pdo->prepare("INSERT INTO status_logs (order_id, old_status, new_status, changed_by, note, changed_at) VALUES (?,?,?,?,?,NOW())")
                ->execute([$id, $oldStatus, $quickStatus, $_SESSION['user_id'], 'Quick status update']);
        }
        setFlash('success', 'Order moved to ' . ucfirst($quickStatus) . '!');
        header('Location: order_detail.php?id=' . $id);
        exit();
    }
}
?>

<?php include 'includes/footer.php'; ?>
