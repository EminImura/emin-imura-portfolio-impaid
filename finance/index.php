<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';

require_login_admin('../admin/login.php');

$inserted = fin_process_recurring();
if ($inserted > 0) {
    flash_set('success', $inserted . ' recurring transaction' . ($inserted > 1 ? 's were' : ' was') . ' posted automatically.');
}

[$start, $end] = fin_month_range(date('Y-m'));
$summary  = fin_summary($start, $end);
$balance  = fin_balance();
$budgets  = fin_budget_spend($start, $end);
$recent   = fin_recent_transactions(8);
$series   = fin_monthly_series(6);
$byCat    = fin_spend_by_category($start, $end);

$palette = ['#1F56F2', '#7CA3FF', '#C73427', '#FF8A5C', '#2D8A6E', '#B8960F', '#8A5CD6', '#3F7D8A'];
$accountRows = [];
foreach (fin_accounts() as $a) {
    $accountRows[] = ['account' => $a, 'balance' => fin_account_balance((int) $a['id'])];
}
$catTotal = 0.0;
foreach ($byCat as $c) {
    $catTotal += (float) $c['total'];
}

$chartData = [
    'trend' => [
        'labels'  => array_column($series, 'label'),
        'income'  => array_column($series, 'income'),
        'expense' => array_column($series, 'expense'),
    ],
    'byCategory' => [
        'total'  => $catTotal,
        'labels' => array_column($byCat, 'name'),
        'data'   => array_map(fn ($c) => (float) $c['total'], $byCat),
        'colors' => array_map(fn ($i) => $palette[$i % count($palette)], array_keys($byCat)),
    ],
];

$pageTitle = 'Dashboard';
$active = 'fin_dashboard';
$loadCharts = true;
require __DIR__ . '/_header.php';
?>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-value stat-value--pos"><?= e(fin_money($summary['income'])) ?></span>
                <span class="stat-label">Income this month</span>
            </div>
            <div class="stat-card">
                <span class="stat-value stat-value--neg"><?= e(fin_money($summary['expense'])) ?></span>
                <span class="stat-label">Expenses this month</span>
            </div>
            <div class="stat-card">
                <span class="stat-value <?= $summary['net'] < 0 ? 'stat-value--neg' : 'stat-value--pos' ?>"><?= e(fin_money($summary['net'])) ?></span>
                <span class="stat-label">Net this month</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= e(fin_money($balance)) ?></span>
                <span class="stat-label">Total balance</span>
            </div>
        </div>

        <div class="grid-2">
            <section class="card">
                <div class="card-head">
                    <h2>Cash flow — last 6 months</h2>
                </div>
                <div class="chart-box">
                    <canvas id="finTrendChart"></canvas>
                </div>
            </section>
            <section class="card">
                <div class="card-head">
                    <h2>Spend by category — this month</h2>
                </div>
                <?php if ($catTotal > 0): ?>
                    <div class="chart-box">
                        <canvas id="finCategoryChart"></canvas>
                    </div>
                <?php else: ?>
                    <p class="empty">No expenses recorded this month yet.</p>
                <?php endif; ?>
            </section>
        </div>

        <section class="card brief-card">
            <div class="card-head">
                <h2>Your money, in plain words</h2>
                <span class="brief-tag">brief</span>
            </div>
            <ul class="brief-list">
                <?php foreach (fin_insights() as $line): ?>
                    <li><?= e($line) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Wallets</h2>
                <a class="btn btn-sm" href="accounts.php">Manage wallets</a>
            </div>
            <?php if (!$accountRows): ?>
                <p class="empty"><a href="accounts.php">Add a wallet</a> to track cash, bank, or e-wallet balances.</p>
            <?php else: ?>
                <div class="accounts-grid">
                    <?php foreach ($accountRows as $ar): ?>
                        <div class="account-tile">
                            <span class="account-name"><?= e($ar['account']['name']) ?></span>
                            <span class="account-type"><?= e(ucfirst(str_replace('_', ' ', $ar['account']['type']))) ?></span>
                            <span class="stat-value <?= $ar['balance'] < 0 ? 'stat-value--neg' : '' ?>"><?= e(fin_money($ar['balance'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Budgets this month</h2>
                <a class="btn btn-sm" href="categories.php">Manage categories</a>
            </div>
            <?php if (!$budgets): ?>
                <p class="empty">Set monthly budgets on the categories page to track spending.</p>
            <?php else: ?>
                <?php foreach ($budgets as $b): ?>
                    <?php
                    $available = (float) $b['available'];
                    $rollover = (float) $b['rollover'];
                    $spent = (float) $b['spent'];
                    $pct = $available > 0 ? ($spent / $available) * 100 : 0;
                    $over = $spent > $available;
                    ?>
                    <div class="budget-row">
                        <div class="budget-meta">
                            <span class="budget-name"><?= e($b['name']) ?></span>
                            <span class="budget-nums"><?= e(fin_money($spent)) ?> / <?= e(fin_money($available)) ?></span>
                        </div>
                        <div class="budget-bar">
                            <div class="budget-fill<?= $over ? ' budget-fill--over' : '' ?>" style="width: <?= min(100, $pct) ?>%"></div>
                        </div>
                        <span class="budget-remain<?= $over ? ' budget-remain--over' : '' ?>">
                            <?= $over ? 'Over by ' . e(fin_money($spent - $available)) : e(fin_money($available - $spent)) . ' left' ?>
                        </span>
                        <?php if ($rollover > 0): ?>
                            <span class="block-hint faint">+ <?= e(fin_money($rollover)) ?> savings brought in</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Recent transactions</h2>
                <a class="btn btn-sm" href="transactions.php">View all</a>
            </div>
            <?php if (!$recent): ?>
                <p class="empty">No transactions yet. <a href="transactions.php">Add your first one</a>.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Note</th>
                                <th class="num">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent as $t): ?>
                                <tr>
                                    <td><?= e(date('M j, Y', strtotime($t['date']))) ?></td>
                                    <td><?= e($t['category_name']) ?></td>
                                    <td><?= e($t['note']) ?: '—' ?></td>
                                    <td class="num <?= $t['type'] === 'income' ? 'amount-pos' : 'amount-neg' ?>">
                                        <?= $t['type'] === 'income' ? '+' : '−' ?><?= e(fin_money($t['amount'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

<script>
window.finChartData = <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
</script>
<?php require __DIR__ . '/_footer.php'; ?>