<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login_admin();

$db = db();

if (isset($_GET['delete'])) {
    $db->prepare('DELETE FROM contacts WHERE id = ?')->execute([(int) $_GET['delete']]);
    flash_set('success', 'Contact deleted.');
    redirect('contacts.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id    = (int) ($_POST['id'] ?? 0);
    $type  = trim($_POST['type'] ?? '');
    $label = trim($_POST['label'] ?? '');
    $value = trim($_POST['value'] ?? '');
    $icon  = trim($_POST['icon'] ?? '');
    $href  = trim($_POST['href'] ?? '') ?: null;
    $sort  = (int) ($_POST['sort_order'] ?? 0);

    if ($label === '' || $value === '') {
        flash_set('error', 'Label and value are required.');
        redirect('contacts.php');
    }

    if ($id > 0) {
        $db->prepare('UPDATE contacts SET type = ?, label = ?, value = ?, icon = ?, href = ?, sort_order = ? WHERE id = ?')
            ->execute([$type, $label, $value, $icon, $href, $sort, $id]);
        flash_set('success', 'Contact updated.');
    } else {
        $db->prepare('INSERT INTO contacts (type, label, value, icon, href, sort_order) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$type, $label, $value, $icon, $href, $sort]);
        flash_set('success', 'Contact added.');
    }
    redirect('contacts.php');
}

$contacts = $db->query('SELECT * FROM contacts ORDER BY sort_order, id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacts - Admin</title>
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
<?php $active = 'contacts'; $adminRoot = ''; $financeRoot = '../finance/'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1>Contacts</h1>
            <button class="btn btn-primary" onclick="document.getElementById('contact-form').scrollIntoView({behavior:'smooth'});">+ New Contact</button>
        </header>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section id="contact-form" class="card">
            <h2><?= isset($_GET['edit']) ? 'Edit Contact' : 'Add Contact' ?></h2>
            <?php
            $editing = null;
            if (isset($_GET['edit'])) {
                $stmt = $db->prepare('SELECT * FROM contacts WHERE id = ?');
                $stmt->execute([(int) $_GET['edit']]);
                $editing = $stmt->fetch() ?: null;
            }
            ?>
            <form method="post" action="contacts.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e((string) ($editing['id'] ?? '')) ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select id="type" name="type">
                            <?php foreach (['email', 'github', 'linkedin', 'location', 'phone', 'other'] as $t): ?>
                                <option value="<?= e($t) ?>" <?= ($editing['type'] ?? '') === $t ? 'selected' : '' ?>><?= e(ucfirst($t)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="label">Label</label>
                        <input type="text" id="label" name="label" value="<?= e($editing['label'] ?? '') ?>" placeholder="Email" required>
                    </div>
                    <div class="form-group">
                        <label for="icon">Icon (emoji)</label>
                        <input type="text" id="icon" name="icon" value="<?= e($editing['icon'] ?? '') ?>" placeholder="✉️">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="value">Value</label>
                        <input type="text" id="value" name="value" value="<?= e($editing['value'] ?? '') ?>" placeholder="name@example.com" required>
                    </div>
                    <div class="form-group">
                        <label for="href">Link (optional)</label>
                        <input type="url" id="href" name="href" value="<?= e($editing['href'] ?? '') ?>" placeholder="mailto:... or https://...">
                    </div>
                    <div class="form-group">
                        <label for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" value="<?= e((string) ($editing['sort_order'] ?? '0')) ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Contact' : 'Add Contact' ?></button>
                    <?php if ($editing): ?>
                        <a href="contacts.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>All Contacts</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Icon</th>
                        <th>Label</th>
                        <th>Value</th>
                        <th>Link</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $c): ?>
                        <tr>
                            <td class="icon-cell"><?= e($c['icon']) ?></td>
                            <td><?= e($c['label']) ?></td>
                            <td><?= e($c['value']) ?></td>
                            <td><?= $c['href'] ? e($c['href']) : '<span class="muted">—</span>' ?></td>
                            <td class="actions">
                                <a class="btn btn-sm btn-secondary" href="contacts.php?edit=<?= $c['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-danger" href="contacts.php?delete=<?= $c['id'] ?>"
                                   onclick="return confirm('Delete this contact?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
<script src="../assets/js/admin.js?v=20260813v"></script>
</body>
</html>
