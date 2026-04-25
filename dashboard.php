<?php
// dashboard.php — Main Dashboard
require_once 'includes/config.php';
requireLogin();
$pageTitle = 'Dashboard';

$pdo = getDB();

// Stats
$totalOrders    = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders  = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$totalRevenue   = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE payment_status='paid'")->fetchColumn();
$deliveredCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='delivered'")->fetchColumn();
$cancelledCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='cancelled'")->fetchColumn();

// Recent orders (last 5)
$recentOrders = $pdo->query("
    SELECT o.*, c.name AS customer_name
    FROM orders o JOIN customers c ON o.customer_id = c.id
    ORDER BY o.created_at DESC LIMIT 5
")->fetchAll();

// Monthly revenue (last 6 months)
$monthlyRevenue = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%b') AS month,
           MONTH(created_at) AS m,
           SUM(total_amount) AS revenue
    FROM orders
    WHERE payment_status='paid'
      AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY m
")->fetchAll();

$maxRevenue = max(array_column($monthlyRevenue, 'revenue') ?: [1]);

// Status distribution
$statusDist = $pdo->query("
    SELECT status, COUNT(*) AS cnt
    FROM orders GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

include 'includes/header.php';
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card accent">
        <div class="stat-label">Total Orders</div>
        <div class="stat-value"><?= $totalOrders ?></div>
        <div class="stat-change">All time</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-label">Pending</div>
        <div class="stat-value"><?= $pendingOrders ?></div>
        <div class="stat-change">Awaiting action</div>
    </div>
    <div class="stat-card green">
        <div class="stat-label">Revenue</div>
        <div class="stat-value"><?= '$' . number_format(($totalRevenue ?? 0)/1000, 1) ?>k</div>
        <div class="stat-change">Paid orders</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-label">Delivered</div>
        <div class="stat-value"><?= $deliveredCount ?></div>
        <div class="stat-change">Successfully fulfilled</div>
    </div>
    <div class="stat-card red">
        <div class="stat-label">Cancelled</div>
        <div class="stat-value"><?= $cancelledCount ?></div>
        <div class="stat-change">Total cancelled</div>
    </div>
</div>

<!-- Recent Orders + Status Chart -->
<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:22px;margin-bottom:24px" class="responsive-grid">
    <!-- Recent Orders -->
    <div class="panel">
        <div class="panel-header">
            <span class="panel-title">Recent Orders</span>
            <a href="orders.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $order):
                        $badge = statusBadge($order['status']);
                    ?>
                    <tr onclick="window.location='order_detail.php?id=<?= $order['id'] ?>'">
                        <td class="text-accent fw-600"><?= htmlspecialchars($order['order_number']) ?></td>
                        <td><?= htmlspecialchars($order['customer_name']) ?></td>
                        <td class="fw-600"><?= formatCurrency($order['total_amount']) ?></td>
                        <td><span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                        <td class="text-muted"><?= formatDate($order['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Status Distribution -->
    <div class="chart-box" style="animation: slideUp 0.5s 0.15s ease both;">
        <div class="chart-title">Order Status</div>
        <div class="donut-wrap">
            <div id="donutChart"></div>
            <div class="donut-legend">
                <?php
                $statusColors = [
                    'pending'    => '#fbbf24',
                    'processing' => '#6c8fff',
                    'shipped'    => '#a78bfa',
                    'delivered'  => '#34d399',
                    'cancelled'  => '#f87171',
                ];
                foreach ($statusColors as $s => $color):
                    $cnt = $statusDist[$s] ?? 0;
                    if (!$cnt) continue;
                ?>
                <div class="legend-item">
                    <div class="legend-dot" style="background:<?= $color ?>"></div>
                    <span><?= ucfirst($s) ?> <strong style="color:var(--text)"><?= $cnt ?></strong></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Revenue Chart -->
<div class="chart-box" style="margin-bottom:24px;animation:slideUp 0.5s 0.25s ease both;">
    <div class="chart-title">Monthly Revenue</div>
    <div class="bar-chart">
        <?php foreach ($monthlyRevenue as $row):
            $pct = $maxRevenue > 0 ? round(($row['revenue'] / $maxRevenue) * 100) : 0;
            $colors = ['#6c8fff','#a78bfa','#34d399','#fbbf24','#fb923c','#f87171'];
            $idx = array_search($row, $monthlyRevenue);
            $color = $colors[$idx % count($colors)];
        ?>
        <div class="bar-item">
            <span class="bar-label"><?= $row['month'] ?></span>
            <div class="bar-track">
                <div class="bar-fill" data-pct="<?= $pct ?>" style="background:<?= $color ?>"></div>
            </div>
            <span class="bar-val"><?= '$' . number_format($row['revenue']/1000, 1) ?>k</span>
        </div>
        <?php endforeach; ?>
        <?php if (empty($monthlyRevenue)): ?>
        <p class="text-muted" style="text-align:center;padding:20px">No revenue data yet.</p>
        <?php endif; ?>
    </div>
</div>

<script>
window.donutData = [
    <?php foreach ($statusColors as $s => $color):
        $cnt = $statusDist[$s] ?? 0;
        if (!$cnt) continue;
    ?>
    { value: <?= $cnt ?>, color: '<?= $color ?>' },
    <?php endforeach; ?>
];
</script>

<style>
@media(max-width:900px){.responsive-grid{grid-template-columns:1fr !important;}}
</style>

<?php include 'includes/footer.php'; ?>
