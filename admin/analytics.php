<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login_admin();

$db = db();

$totalViews = (int) $db->query('SELECT COALESCE(SUM(views), 0) FROM page_views')->fetchColumn();
$todayViews = (int) $db->query('SELECT COALESCE(SUM(views), 0) FROM page_views WHERE view_date = CURDATE()')->fetchColumn();
$weekViews  = (int) $db->query('SELECT COALESCE(SUM(views), 0) FROM page_views WHERE view_date >= CURDATE() - INTERVAL 6 DAY')->fetchColumn();

$stmt = $db->query(
    'SELECT view_date, SUM(views) AS views FROM page_views
     WHERE view_date >= CURDATE() - INTERVAL 29 DAY
     GROUP BY view_date ORDER BY view_date'
);
$byDate = [];
foreach ($stmt->fetchAll() as $r) {
    $byDate[$r['view_date']] = (int) $r['views'];
}

$labels = [];
$data = [];
for ($i = 29; $i >= 0; $i--) {
    $date = (new DateTime('-' . $i . ' days'))->format('Y-m-d');
    $labels[] = date('M j', strtotime($date));
    $data[] = $byDate[$date] ?? 0;
}

$stmt = $db->query(
    'SELECT path, SUM(views) AS views FROM page_views
     WHERE view_date >= CURDATE() - INTERVAL 29 DAY
     GROUP BY path ORDER BY views DESC, path LIMIT 10'
);
$topPaths = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Admin</title>
<script>
        (function () {
            var stored = null;
            try { stored = localStorage.getItem("portfolio-theme"); } catch (e) {}
            var theme = stored === "light" || stored === "dark"
                ? stored
                : (window.matchMedia && window.matchMedia("(prefers-color-scheme: light)").matches ? "light" : "dark");
            document.documentElement.setAttribute("data-theme", theme);
        })();
    </script>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20260813v">
</head>
<body>
<?php $active = 'analytics'; $adminRoot = ''; $financeRoot = '../finance/'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1>Analytics</h1>
        </header>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-value"><?= e(number_format($totalViews)) ?></span>
                <span class="stat-label">Total views</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= e(number_format($todayViews)) ?></span>
                <span class="stat-label">Views today</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= e(number_format($weekViews)) ?></span>
                <span class="stat-label">Views this week</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= e(number_format(array_sum($data))) ?></span>
                <span class="stat-label">Last 30 days</span>
            </div>
        </div>

        <div class="grid-2">
            <section class="card">
                <div class="card-head">
                    <h2>Views — last 30 days</h2>
                </div>
                <?php if (array_sum($data) > 0): ?>
                    <div class="chart-box">
                        <canvas id="viewsChart"></canvas>
                    </div>
                <?php else: ?>
                    <p class="empty">No visits tracked yet. Load the site a few times and come back.</p>
                <?php endif; ?>
            </section>
            <section class="card">
                <div class="card-head">
                    <h2>Top pages</h2>
                </div>
                <?php if (!$topPaths): ?>
                    <p class="empty">No page data yet.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Page</th>
                                    <th class="num">Views</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topPaths as $p): ?>
                                    <tr>
                                        <td class="mono"><?= e($p['path']) ?></td>
                                        <td class="num"><?= e(number_format((int) $p['views'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
<script src="../assets/js/admin.js?v=20260813v"></script>
<script src="../assets/js/chart.umd.min.js?v=20260813v"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined' || !document.getElementById('viewsChart')) { return; }
        var dark = document.documentElement.getAttribute('data-theme') === 'dark';
        var tick = dark ? '#8B93A1' : '#626978';
        var grid = dark ? 'rgba(255,255,255,0.08)' : 'rgba(22,24,29,0.08)';
        var mono = "'JetBrains Mono', 'Segoe UI Symbol', 'DejaVu Sans Mono', monospace";
        new Chart(document.getElementById('viewsChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: [{
                    label: 'Views',
                    data: <?= json_encode($data) ?>,
                    backgroundColor: dark ? '#7CA3FF' : '#1F56F2',
                    borderRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: mono, size: 10 }, color: tick, maxTicksLimit: 15 }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { font: { family: mono, size: 10 }, color: tick, precision: 0 },
                        grid: { color: grid }
                    }
                }
            }
        });
    })();
</script>
</body>
</html>