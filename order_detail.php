<?php
// order_detail.php — Order Details
require_once 'includes/config.php';
requireLogin();

$id  = intval($_GET['id'] ?? 0);
$pdo = getDB();

$order = $pdo->prepare("
    SELECT o.*, c.name AS customer_name, c.email AS customer_email,
           c.phone AS customer_phone, c.address AS customer_address
    FROM orders o JOIN customers c ON o.customer_id=c.id
    WHERE o.id = ?
");
$order->execute([$id]);
$order = $order->fetch();

if (!$order) {
    setFlash('error', 'Order not found.');
    header('Location: orders.php');
    exit();
}

$pageTitle = $order['order_number'];

// Order items
$items = $pdo->prepare("
    SELECT oi.*, p.name AS product_name, p.category
    FROM order_items oi JOIN products p ON oi.product_id=p.id
    WHERE oi.order_id=?
");
$items->execute([$id]);
$items = $items->fetchAll();

// Status logs
$logs = $pdo->prepare("
    SELECT sl.*, u.full_name AS changed_by_name
    FROM status_logs sl JOIN users u ON sl.changed_by=u.id
    WHERE sl.order_id=?
    ORDER BY sl.changed_at DESC
");
$logs->execute([$id]);
$logs = $logs->fetchAll();

$badge = statusBadge($order['status']);
$pay   = paymentBadge($order['payment_status']);

$statusOrder = ['pending','processing','shipped','delivered'];
$currentIdx  = array_search($order['status'], $statusOrder);

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<div class="d-flex gap-12 mb-24" style="font-size:0.82rem;color:var(--text3)">
    <a href="orders.php" style="color:var(--accent);text-decoration:none">Orders</a>
    <span>›</span>
    <span style="color:var(--text)"><?= htmlspecialchars($order['order_number']) ?></span>
</div>

<!-- Header row -->
<div class="d-flex mb-24" style="justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div class="d-flex gap-12">
        <h2 style="font-family:var(--font-display);font-size:1.5rem;font-weight:800">
            <?= htmlspecialchars($order['order_number']) ?>
        </h2>
        <span class="badge <?= $badge['class'] ?>" style="align-self:center"><?= $badge['label'] ?></span>
        <span class="badge <?= $pay['class'] ?>" style="align-self:center"><?= $pay['label'] ?></span>
    </div>
    <div class="d-flex gap-12">
        <a href="status_update.php?id=<?= $id ?>" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/>
                <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
            </svg>
            Update Status
        </a>
        <a href="orders.php" class="btn btn-ghost">← Back</a>
    </div>
</div>

<!-- Progress Tracker (only if not cancelled) -->
<?php if ($order['status'] !== 'cancelled'): ?>
<div class="panel mb-24" style="padding:24px">
    <div class="info-title" style="margin-bottom:20px">Order Progress</div>
    <div style="display:flex;align-items:center;gap:0;position:relative">
        <?php foreach ($statusOrder as $si => $s):
            $done   = $si <= $currentIdx;
            $active = $si === $currentIdx;
            $label  = ucfirst($s);
            $icons  = ['⊙','⚙','📦','✓'];
        ?>
        <div style="flex:1;display:flex;flex-direction:column;align-items:center;position:relative">
            <?php if ($si < count($statusOrder)-1): ?>
            <div style="position:absolute;top:15px;left:50%;width:100%;height:2px;
                background:<?= $si < $currentIdx ? 'var(--accent)' : 'var(--border)' ?>; z-index:0;
                transition:background 0.4s"></div>
            <?php endif; ?>
            <div style="width:30px;height:30px;border-radius:50%;z-index:1;display:flex;align-items:center;justify-content:center;
                font-size:0.75rem;font-weight:700;
                background:<?= $done ? 'var(--accent)' : 'var(--surface)' ?>;
                border:2px solid <?= $done ? 'var(--accent)' : 'var(--border2)' ?>;
                color:<?= $done ? '#fff' : 'var(--text3)' ?>;
                box-shadow:<?= $active ? '0 0 12px var(--accent-glow)' : 'none' ?>;
                transition:all 0.3s">
                <?= $done ? '✓' : ($si+1) ?>
            </div>
            <span style="font-size:0.72rem;margin-top:8px;font-weight:<?= $active?'700':'500'?>;
                color:<?= $active ? 'var(--accent)' : ($done ? 'var(--text2)' : 'var(--text3)') ?>">
                <?= $label ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Main grid -->
<div class="detail-grid">
    <!-- Left column -->
    <div>
        <!-- Order Items -->
        <div class="panel mb-24">
            <div class="panel-header">
                <span class="panel-title">Order Items</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Unit Price</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr style="cursor:default">
                            <td class="fw-600" style="color:var(--text)"><?= htmlspecialchars($item['product_name']) ?></td>
                            <td><span class="badge badge-processing" style="font-size:0.7rem"><?= htmlspecialchars($item['category']) ?></span></td>
                            <td><?= $item['quantity'] ?></td>
                            <td><?= formatCurrency($item['unit_price']) ?></td>
                            <td class="text-right fw-600"><?= formatCurrency($item['quantity'] * $item['unit_price']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr style="cursor:default;background:var(--bg3)">
                            <td colspan="4" class="text-right fw-700" style="color:var(--text)">Total</td>
                            <td class="text-right fw-700" style="color:var(--accent);font-size:1rem">
                                <?= formatCurrency($order['total_amount']) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Notes -->
        <?php if ($order['notes']): ?>
        <div class="panel mb-24" style="padding:20px 24px">
            <div class="info-title">Notes</div>
            <p style="font-size:0.88rem;color:var(--text2);line-height:1.6">
                <?= nl2br(htmlspecialchars($order['notes'])) ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Status History -->
        <div class="panel">
            <div class="panel-header"><span class="panel-title">Status History</span></div>
            <div class="panel-body">
                <?php if (empty($logs)): ?>
                <p class="text-muted">No status changes recorded yet.</p>
                <?php else: ?>
                <div class="timeline">
                    <?php foreach ($logs as $log):
                        $lb = statusBadge($log['new_status']);
                    ?>
                    <div class="timeline-item">
                        <div class="timeline-dot done"></div>
                        <div class="timeline-text">
                            Status changed to <span class="badge <?= $lb['class'] ?>" style="font-size:0.7rem"><?= $lb['label'] ?></span>
                            <?php if ($log['old_status']): ?>
                            <span class="text-muted"> from <?= ucfirst($log['old_status']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="timeline-meta">
                            <?= htmlspecialchars($log['changed_by_name']) ?> · <?= formatDateTime($log['changed_at']) ?>
                            <?php if ($log['note']): ?>
                            — <?= htmlspecialchars($log['note']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right column -->
    <div>
        <!-- Customer Info -->
        <div class="panel mb-24" style="padding:22px">
            <div class="info-title">Customer</div>
            <div style="text-align:center;margin-bottom:18px">
                <div style="width:52px;height:52px;background:linear-gradient(135deg,var(--accent),#a78bfa);
                    border-radius:50%;margin:0 auto 10px;display:flex;align-items:center;justify-content:center;
                    font-family:var(--font-display);font-weight:700;font-size:1.1rem;color:#fff">
                    <?= strtoupper(substr($order['customer_name'], 0, 1)) ?>
                </div>
                <div class="fw-700" style="color:var(--text);font-size:0.95rem"><?= htmlspecialchars($order['customer_name']) ?></div>
                <div class="text-muted mt-4"><?= htmlspecialchars($order['customer_email']) ?></div>
            </div>
            <?php if ($order['customer_phone']): ?>
            <div class="info-row">
                <span class="info-key">Phone</span>
                <span class="info-val"><?= htmlspecialchars($order['customer_phone']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($order['customer_address']): ?>
            <div style="padding:10px 0;border-top:1px solid var(--border);margin-top:8px">
                <div class="info-key" style="margin-bottom:6px">Address</div>
                <div class="info-val" style="font-size:0.82rem;line-height:1.5;color:var(--text2)">
                    <?= nl2br(htmlspecialchars($order['customer_address'])) ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Order Info -->
        <div class="panel" style="padding:22px">
            <div class="info-title">Order Details</div>
            <div class="info-row">
                <span class="info-key">Order No.</span>
                <span class="info-val text-accent"><?= htmlspecialchars($order['order_number']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Created</span>
                <span class="info-val"><?= formatDate($order['created_at']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Last Update</span>
                <span class="info-val"><?= formatDate($order['updated_at']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Status</span>
                <span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Payment</span>
                <span class="badge <?= $pay['class'] ?>"><?= $pay['label'] ?></span>
            </div>
            <div class="info-row" style="border-top:1px solid var(--border);margin-top:8px;padding-top:14px">
                <span class="info-key fw-700" style="color:var(--text)">Total Amount</span>
                <span class="info-val" style="font-size:1.1rem;font-family:var(--font-display);font-weight:800;color:var(--accent)">
                    <?= formatCurrency($order['total_amount']) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
