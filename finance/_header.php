<?php
$pageTitle = $pageTitle ?? 'Finance';
$active    = $active ?? 'fin_dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Finance</title>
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
<?php $adminRoot = '../admin/'; $financeRoot = ''; require __DIR__ . '/../admin/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1><?= e($pageTitle) ?></h1>
            <span><?= date('F Y') ?></span>
        </header>