<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login_admin();

$db = db();

// Delete a skill category (and its tags)
if (isset($_GET['delete'])) {
    $db->prepare('DELETE FROM skills WHERE id = ?')->execute([(int) $_GET['delete']]);
    flash_set('success', 'Skill category deleted.');
    redirect('skills.php');
}

// Delete a single tag
if (isset($_GET['deletetag'])) {
    $db->prepare('DELETE FROM skill_tags WHERE id = ?')->execute([(int) $_GET['deletetag']]);
    flash_set('success', 'Skill tag deleted.');
    redirect('skills.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'save_skill') {
        $id    = (int) ($_POST['id'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        $icon  = trim($_POST['icon'] ?? '');
        $sort  = (int) ($_POST['sort_order'] ?? 0);

        if ($category === '') {
            flash_set('error', 'Category name is required.');
            redirect('skills.php');
        }

        if ($id > 0) {
            $db->prepare('UPDATE skills SET category = ?, icon = ?, sort_order = ? WHERE id = ?')
                ->execute([$category, $icon, $sort, $id]);
            flash_set('success', 'Skill category updated.');
        } else {
            $db->prepare('INSERT INTO skills (category, icon, sort_order) VALUES (?, ?, ?)')
                ->execute([$category, $icon, $sort]);
            flash_set('success', 'Skill category added.');
        }
    }

    if ($action === 'add_tag') {
        $skillId = (int) ($_POST['skill_id'] ?? 0);
        $name    = trim($_POST['tag_name'] ?? '');

        if ($skillId > 0 && $name !== '') {
            $db->prepare('INSERT INTO skill_tags (skill_id, name) VALUES (?, ?)')
                ->execute([$skillId, $name]);
            flash_set('success', 'Tag added.');
        } else {
            flash_set('error', 'Tag name is required.');
        }
    }

    redirect('skills.php');
}

$skills = $db->query('SELECT * FROM skills ORDER BY sort_order, id')->fetchAll();
$tags = [];
foreach ($skills as $skill) {
    $stmt = $db->prepare('SELECT * FROM skill_tags WHERE skill_id = ? ORDER BY id');
    $stmt->execute([$skill['id']]);
    $tags[$skill['id']] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skills - Admin</title>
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
<?php $active = 'skills'; $adminRoot = ''; $financeRoot = '../finance/'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1>Skills</h1>
            <button class="btn btn-primary" onclick="document.getElementById('skill-form').scrollIntoView({behavior:'smooth'});">+ New Category</button>
        </header>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section id="skill-form" class="card">
            <h2><?= isset($_GET['edit']) ? 'Edit Skill Category' : 'Add Skill Category' ?></h2>
            <?php
            $editing = null;
            if (isset($_GET['edit'])) {
                $stmt = $db->prepare('SELECT * FROM skills WHERE id = ?');
                $stmt->execute([(int) $_GET['edit']]);
                $editing = $stmt->fetch() ?: null;
            }
            ?>
            <form method="post" action="skills.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_skill">
                <input type="hidden" name="id" value="<?= e((string) ($editing['id'] ?? '')) ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category Name</label>
                        <input type="text" id="category" name="category" value="<?= e($editing['category'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="icon">Icon (emoji)</label>
                        <input type="text" id="icon" name="icon" value="<?= e($editing['icon'] ?? '') ?>" placeholder="💻">
                    </div>
                    <div class="form-group">
                        <label for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" value="<?= e((string) ($editing['sort_order'] ?? '0')) ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Category' : 'Add Category' ?></button>
                    <?php if ($editing): ?>
                        <a href="skills.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Skill Categories</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Icon</th>
                        <th>Category</th>
                        <th>Tags</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($skills as $skill): ?>
                        <tr>
                            <td class="icon-cell"><?= e($skill['icon']) ?></td>
                            <td><?= e($skill['category']) ?></td>
                            <td>
                                <div class="tag-wrap">
                                    <?php foreach ($tags[$skill['id']] as $tag): ?>
                                        <span class="tag-chip">
                                            <?= e($tag['name']) ?>
                                            <a href="skills.php?deletetag=<?= $tag['id'] ?>"
                                               onclick="return confirm('Delete this tag?');" title="Delete tag">×</a>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                                <form method="post" action="skills.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_tag">
                                    <input type="hidden" name="skill_id" value="<?= $skill['id'] ?>">
                                    <input type="text" name="tag_name" placeholder="Add tag..." required>
                                    <button type="submit" class="btn btn-sm btn-primary">+</button>
                                </form>
                            </td>
                            <td class="actions">
                                <a class="btn btn-sm btn-secondary" href="skills.php?edit=<?= $skill['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-danger" href="skills.php?delete=<?= $skill['id'] ?>"
                                   onclick="return confirm('Delete this category and all its tags?');">Delete</a>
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
