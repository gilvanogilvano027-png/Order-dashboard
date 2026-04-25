<?php
// orders.php — Orders List
require_once 'includes/config.php';
requireLogin();
$pageTitle = 'Orders';

$pdo = getDB();

// Filters
$search     = trim($_GET['search'] ?? '');
$statusF    = $_GET['status'] ?? '';
$paymentF   = $_GET['payment'] ?? '';
$page       = max(1, intval($_GET['page'] ?? 1));
$perPage    = 10;
$offset     = ($page - 1) * $perPage;

$where  = ["1=1"];
$params = [];

if ($search) {
    $where[]  = "(o.order_number LIKE ? OR c.name LIKE ? OR c.email LIKE ?)";
    $like     = "%$search%";
    $params   = array_merge($params, [$like, $like, $like]);
}
if ($statusF) {
    $where[]  = "o.status = ?";
    $params[] = $statusF;
}
if ($paymentF) {
    $where[]  = "o.payment_status = ?";
    $params[] = $paymentF;
}

$whereSQL = implode(' AND ', $where);

// Count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN customers c ON o.customer_id=c.id WHERE $whereSQL");
$countStmt->execute($params);
$total     = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// Data
$stmt = $pdo->prepare("
    SELECT o.*, c.name AS customer_name, c.email AS customer_email
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE $whereSQL
    ORDER BY o.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <span class="panel-title">All Orders
            <span style="font-size:0.78rem;font-weight:400;color:var(--text3);margin-left:8px"><?= $total ?> total</span>
        </span>
        <div class="filter-bar">
            <!-- Search -->
            <div class="search-input-wrap" style="min-width:240px">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                </svg>
                <input
                    type="text"
                    id="tableSearch"
                    class="form-control search-input"
                    placeholder="Search orders…"
                    value="<?= htmlspecialchars($search) ?>"
                    onchange="applySearch(this.value)"
                    style="height:38px;font-size:0.83rem"
                >
            </div>

            <!-- Status filter -->
            <select class="form-control" style="width:140px;height:38px;font-size:0.83rem" onchange="applyFilter('status',this.value)">
                <option value="">All Status</option>
                <?php foreach(['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusF===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>

            <!-- Payment filter -->
            <select class="form-control" style="width:130px;height:38px;font-size:0.83rem" onchange="applyFilter('payment',this.value)">
                <option value="">All Payment</option>
                <?php foreach(['unpaid','paid','refunded'] as $p): ?>
                <option value="<?= $p ?>" <?= $paymentF===$p?'selected':'' ?>><?= ucfirst($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="table-wrap">
        <table id="mainTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Order No.</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="8" style="text-align:center;padding:48px;color:var(--text3)">
                        No orders found matching your filters.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($orders as $i => $order):
                    $badge = statusBadge($order['status']);
                    $pay   = paymentBadge($order['payment_status']);
                ?>
                <tr onclick="window.location='order_detail.php?id=<?= $order['id'] ?>'">
                    <td class="text-muted"><?= $offset + $i + 1 ?></td>
                    <td class="text-accent fw-600"><?= htmlspecialchars($order['order_number']) ?></td>
                    <td>
                        <div class="fw-600" style="color:var(--text)"><?= htmlspecialchars($order['customer_name']) ?></div>
                        <div class="text-muted mt-4"><?= htmlspecialchars($order['customer_email']) ?></div>
                    </td>
                    <td class="fw-700"><?= formatCurrency($order['total_amount']) ?></td>
                    <td><span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                    <td><span class="badge <?= $pay['class'] ?>"><?= $pay['label'] ?></span></td>
                    <td class="text-muted"><?= formatDate($order['created_at']) ?></td>
                    <td onclick="event.stopPropagation()">
                        <div class="d-flex gap-12">
                            <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-ghost btn-sm">View</a>
                            <a href="status_update.php?id=<?= $order['id'] ?>" class="btn btn-primary btn-sm">Update</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-btn">‹</a>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"
           class="page-btn <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-btn">›</a>
        <?php endif; ?>

        <span class="page-info">Page <?= $page ?> of <?= $totalPages ?></span>
    </div>
    <?php endif; ?>
</div>

<script>
function applyFilter(key, value) {
    const url = new URL(window.location);
    if (value) url.searchParams.set(key, value);
    else url.searchParams.delete(key);
    url.searchParams.delete('page');
    window.location = url;
}
function applySearch(value) {
    const url = new URL(window.location);
    if (value) url.searchParams.set('search', value);
    else url.searchParams.delete('search');
    url.searchParams.delete('page');
    window.location = url;
}
// Also allow Enter to search
document.getElementById('tableSearch').addEventListener('keydown', e => {
    if (e.key === 'Enter') applySearch(e.target.value);
});
</script>

<?php include 'includes/footer.php'; ?>
