<?php
// reports.php — Reports Screen
require_once 'includes/config.php';
requireLogin();
$pageTitle = 'Reports';

$pdo = getDB();

// Period filter
$period = $_GET['period'] ?? '30';

// Revenue by month
$revenueByMonth = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') AS label, SUM(total_amount) AS val
    FROM orders WHERE payment_status='paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY created_at
")->fetchAll();

// Orders by status
$byStatus = $pdo->query("SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status")->fetchAll();
$totalOrders = array_sum(array_column($byStatus, 'cnt'));

// Top customers
$topCustomers = $pdo->query("
    SELECT c.name, COUNT(o.id) AS orders, SUM(o.total_amount) AS spent
    FROM orders o JOIN customers c ON o.customer_id=c.id
    GROUP BY c.id ORDER BY spent DESC LIMIT 5
")->fetchAll();

// Recent period stats
$periodStats = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) AS delivered,
        SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) AS cancelled,
        SUM(CASE WHEN payment_status='paid' THEN total_amount ELSE 0 END) AS revenue
    FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
");
$periodStats->execute([$period]);
$stats = $periodStats->fetch();

// Max revenue for bar scaling
$maxRev = max(array_column($revenueByMonth, 'val') ?: [1]);

include 'includes/header.php';
?>

<!-- Period Selector -->
<div class="d-flex gap-12 mb-24" style="justify-content:space-between;flex-wrap:wrap">
    <div class="d-flex gap-12">
        <?php foreach (['7'=>'7 Days','30'=>'30 Days','90'=>'90 Days','365'=>'1 Year'] as $val=>$lbl): ?>
        <a href="?period=<?= $val ?>"
           class="btn <?= $period==$val ? 'btn-primary' : 'btn-ghost' ?> btn-sm"><?= $lbl ?></a>
        <?php endforeach; ?>
    </div>
    <span class="text-muted" style="align-self:center">Showing data for last <?= $period ?> days</span>
</div>

<!-- KPI Strip -->
<div class="stats-grid" style="margin-bottom:28px">
    <div class="stat-card accent">
        <div class="stat-label">Total Orders</div>
        <div class="stat-value"><?= $stats['total'] ?></div>
        <div class="stat-change">Last <?= $period ?> days</div>
    </div>
    <div class="stat-card green">
        <div class="stat-label">Revenue</div>
        <div class="stat-value"><?= '$' . number_format(($stats['revenue']??0)/1000,1) ?>k</div>
        <div class="stat-change">Paid orders</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-label">Delivered</div>
        <div class="stat-value"><?= $stats['delivered'] ?></div>
        <div class="stat-change">Fulfillment rate: <?= $stats['total'] > 0 ? round($stats['delivered']/$stats['total']*100) : 0 ?>%</div>
    </div>
    <div class="stat-card red">
        <div class="stat-label">Cancelled</div>
        <div class="stat-value"><?= $stats['cancelled'] ?></div>
        <div class="stat-change">Cancel rate: <?= $stats['total'] > 0 ? round($stats['cancelled']/$stats['total']*100) : 0 ?>%</div>
    </div>
</div>

<!-- Charts Grid -->
<div class="reports-grid mb-24">

    <!-- Revenue Bar Chart -->
    <div class="chart-box">
        <div class="chart-title">Monthly Revenue</div>
        <?php if (empty($revenueByMonth)): ?>
        <p class="text-muted" style="text-align:center;padding:30px">No data available.</p>
        <?php else: ?>
        <div class="bar-chart">
            <?php
            $barColors = ['#6c8fff','#a78bfa','#34d399','#fbbf24','#fb923c','#f87171'];
            foreach ($revenueByMonth as $i => $row):
                $pct = round(($row['val'] / $maxRev) * 100);
            ?>
            <div class="bar-item">
                <span class="bar-label" style="font-size:0.72rem"><?= $row['label'] ?></span>
                <div class="bar-track">
                    <div class="bar-fill" data-pct="<?= $pct ?>"
                         style="background:<?= $barColors[$i % count($barColors)] ?>"></div>
                </div>
                <span class="bar-val"><?= '$' . number_format($row['val']/1000,1) ?>k</span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Status Donut -->
    <div class="chart-box">
        <div class="chart-title">Orders by Status</div>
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
                foreach ($byStatus as $row):
                    $color = $statusColors[$row['status']] ?? '#999';
                    $pct   = $totalOrders > 0 ? round($row['cnt']/$totalOrders*100) : 0;
                ?>
                <div class="legend-item">
                    <div class="legend-dot" style="background:<?= $color ?>"></div>
                    <span><?= ucfirst($row['status']) ?>
                        <strong style="color:var(--text)"><?= $row['cnt'] ?></strong>
                        <span class="text-muted">(<?= $pct ?>%)</span>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Top Customers Table -->
<div class="panel">
    <div class="panel-header">
        <span class="panel-title">Top Customers</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Customer</th>
                    <th>Total Orders</th>
                    <th>Total Spent</th>
                    <th>Avg Order Value</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topCustomers as $i => $c): ?>
                <tr style="cursor:default">
                    <td>
                        <span style="width:28px;height:28px;border-radius:50%;background:<?= ['linear-gradient(135deg,#fbbf24,#f59e0b)','linear-gradient(135deg,#9ca3af,#6b7280)','linear-gradient(135deg,#b87333,#92521a)'][$i] ?? 'var(--surface2)' ?>;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:700;color:#fff">
                            #<?= $i+1 ?>
                        </span>
                    </td>
                    <td class="fw-600" style="color:var(--text)"><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= $c['orders'] ?> orders</td>
                    <td class="fw-600 text-accent"><?= formatCurrency($c['spent']) ?></td>
                    <td class="text-muted"><?= formatCurrency($c['spent'] / $c['orders']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
window.donutData = [
    <?php foreach ($byStatus as $row):
        $color = $statusColors[$row['status']] ?? '#999';
    ?>
    { value: <?= $row['cnt'] ?>, color: '<?= $color ?>' },
    <?php endforeach; ?>
];
</script>

<?php include 'includes/footer.php'; ?>
