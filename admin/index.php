<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login_admin();
$user = current_user();

$counts = [
    'projects' => (int) db()->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
    'skills'   => (int) db()->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
    'contacts' => (int) db()->query('SELECT COUNT(*) FROM contacts')->fetchColumn(),
    'tags'     => (int) db()->query('SELECT COUNT(*) FROM skill_tags')->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin</title>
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
<?php $active = 'dashboard'; $adminRoot = ''; $financeRoot = '../finance/'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1>Dashboard</h1>
            <span>Welcome, <?= e($user['fullname'] ?? $user['username']) ?></span>
        </header>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <a class="stat-card" href="projects.php">
                <span class="stat-value"><?= $counts['projects'] ?></span>
                <span class="stat-label">Projects</span>
            </a>
            <a class="stat-card" href="skills.php">
                <span class="stat-value"><?= $counts['skills'] ?></span>
                <span class="stat-label">Skill Categories</span>
            </a>
            <a class="stat-card" href="skills.php">
                <span class="stat-value"><?= $counts['tags'] ?></span>
                <span class="stat-label">Skill Tags</span>
            </a>
            <a class="stat-card" href="contacts.php">
                <span class="stat-value"><?= $counts['contacts'] ?></span>
                <span class="stat-label">Contacts</span>
            </a>
        </div>
    </main>
<script src="../assets/js/admin.js?v=20260813v"></script>
</body>
</html>
