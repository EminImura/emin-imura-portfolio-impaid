<?php
/* Shared admin sidebar. Expects: $active, $adminRoot, $financeRoot */
$active     = $active     ?? '';
$adminRoot  = $adminRoot  ?? '';
$financeRoot = $financeRoot ?? '../finance/';
if (!function_exists('_admin_link')) {
    function _admin_link(bool $isActive, string $href, string $label): string
    {
        $cls = $isActive ? ' active' : '';
        return '<a href="' . e($href) . '" class="' . $cls . '">' . e($label) . '</a>';
    }
}
?>
<aside class="sidebar">
    <h2 class="sidebar-title">Portfolio Admin</h2>
    <nav>
        <span class="sidebar-group">Site</span>
        <?= _admin_link($active === 'dashboard',  $adminRoot . 'index.php',    'Dashboard') ?>
        <?= _admin_link($active === 'projects',   $adminRoot . 'projects.php', 'Projects') ?>
        <?= _admin_link($active === 'skills',     $adminRoot . 'skills.php',   'Skills') ?>
        <?= _admin_link($active === 'contacts',   $adminRoot . 'contacts.php', 'Contacts') ?>
        <?= _admin_link($active === 'account',    $adminRoot . 'account.php',  'Account') ?>
        <?= _admin_link($active === 'avatar',     $adminRoot . 'avatar.php',   'Avatar') ?>
        <?= _admin_link($active === 'analytics',  $adminRoot . 'analytics.php', 'Analytics') ?>
        <span class="sidebar-group">Finance</span>
        <?= _admin_link($active === 'fin_dashboard',    $financeRoot . 'index.php',        'Dashboard') ?>
        <?= _admin_link($active === 'fin_transactions', $financeRoot . 'transactions.php', 'Transactions') ?>
        <?= _admin_link($active === 'fin_transfers',    $financeRoot . 'transfers.php',    'Transfers') ?>
        <?= _admin_link($active === 'fin_accounts',     $financeRoot . 'accounts.php',     'Wallets') ?>
        <?= _admin_link($active === 'fin_categories',   $financeRoot . 'categories.php',   'Categories') ?>
        <?= _admin_link($active === 'fin_recurring',    $financeRoot . 'recurring.php',    'Recurring') ?>
    </nav>
    <div class="sidebar-footer">
        <button type="button" id="themeToggle" class="theme-toggle" aria-label="Toggle light or dark mode" title="Toggle theme">
            <svg class="icon-sun" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path></svg>
            <svg class="icon-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        </button>
        <a href="<?= e(BASE_URL) ?>" target="_blank">View Site &#8599;</a>
        <a href="<?= e($adminRoot) ?>logout.php">Logout</a>
    </div>
</aside>