<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login_admin();

$db = db();

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $db->prepare('SELECT image FROM projects WHERE id = ?');
    $stmt->execute([(int) $_GET['delete']]);
    $existing = $stmt->fetch();
    if ($existing) {
        remove_image($existing['image']);
        $db->prepare('DELETE FROM projects WHERE id = ?')->execute([(int) $_GET['delete']]);
        flash_set('success', 'Project deleted.');
    }
    redirect('projects.php');
}

// Handle save (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id          = (int) ($_POST['id'] ?? 0);
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $techStack   = trim($_POST['tech_stack'] ?? '') ?: null;
    $stackTypes  = trim($_POST['stack_types'] ?? '') ?: null;
    $link        = trim($_POST['link'] ?? '') ?: null;
    $sortOrder   = (int) ($_POST['sort_order'] ?? 0);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;
    $progress    = (int) ($_POST['progress'] ?? 0);

    if ($title === '' || $description === '') {
        flash_set('error', 'Title and description are required.');
        redirect('projects.php');
    }

    try {
        $image = null;
        if (!empty($_FILES['image']['name'])) {
            $image = upload_image($_FILES['image']);
        }

        if ($id > 0) {
            // Fetch existing image so we can keep it if no new upload
            $stmt = $db->prepare('SELECT image FROM projects WHERE id = ?');
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            $finalImage = $image ?? $existing['image'];
            if ($image) {
                remove_image($existing['image']);
            }

            $db->prepare('UPDATE projects SET title = ?, description = ?, tech_stack = ?, stack_types = ?, image = ?, link = ?, sort_order = ?, is_active = ?, progress = ? WHERE id = ?')
                ->execute([$title, $description, $techStack, $stackTypes, $finalImage, $link, $sortOrder, $isActive, $progress, $id]);
            flash_set('success', 'Project updated.');
        } else {
            $db->prepare('INSERT INTO projects (title, description, tech_stack, stack_types, image, link, sort_order, is_active, progress) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$title, $description, $techStack, $stackTypes, $image, $link, $sortOrder, $isActive, $progress]);
            flash_set('success', 'Project added.');
        }
    } catch (RuntimeException $ex) {
        flash_set('error', $ex->getMessage());
    }
    redirect('projects.php');
}

$projects = $db->query('SELECT * FROM projects ORDER BY sort_order, id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - Admin</title>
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
<?php $active = 'projects'; $adminRoot = ''; $financeRoot = '../finance/'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1>Projects</h1>
            <button class="btn btn-primary" onclick="document.getElementById('project-form').scrollIntoView({behavior:'smooth'}); document.getElementById('form-title').focus();">+ New Project</button>
        </header>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section id="project-form" class="card">
            <h2><?= isset($_GET['edit']) ? 'Edit Project' : 'Add Project' ?></h2>
            <?php
            $editing = null;
            if (isset($_GET['edit'])) {
                $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
                $stmt->execute([(int) $_GET['edit']]);
                $editing = $stmt->fetch() ?: null;
            }
            ?>
            <form method="post" action="projects.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e((string) ($editing['id'] ?? '')) ?>">
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" value="<?= e($editing['title'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" required><?= e($editing['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="tech_stack">Tech Stack (comma-separated)</label>
                    <input type="text" id="tech_stack" name="tech_stack" value="<?= e($editing['tech_stack'] ?? '') ?>" placeholder="ROS 2, OpenCV, Python">
                </div>
                <div class="form-group">
                    <label for="stack_types">Stack Types (comma-separated: hw/sw, same order as above)</label>
                    <input type="text" id="stack_types" name="stack_types" value="<?= e($editing['stack_types'] ?? '') ?>" placeholder="sw,sw,hw">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="progress">Progress % (0–100)</label>
                        <input type="number" id="progress" name="progress" min="0" max="100" value="<?= e((string) ($editing['progress'] ?? '0')) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="link">Link (optional)</label>
                        <input type="url" id="link" name="link" value="<?= e($editing['link'] ?? '') ?>" placeholder="https://...">
                    </div>
                    <div class="form-group">
                        <label for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" value="<?= e((string) ($editing['sort_order'] ?? '0')) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="image">Image (JPG, PNG, GIF, WebP; max 2MB)</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <?php if (!empty($editing['image'])): ?>
                        <p class="hint">Current: <img src="<?= e(UPLOAD_URL . '/' . basename($editing['image'])) ?>" class="thumb" alt=""></p>
                    <?php endif; ?>
                </div>
                <label class="checkbox">
                    <input type="checkbox" name="is_active" <?= (($editing['is_active'] ?? 1) == 1) ? 'checked' : '' ?>>
                    Active (shown on site)
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Project' : 'Add Project' ?></button>
                    <?php if ($editing): ?>
                        <a href="projects.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>All Projects</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Link</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $p): ?>
                        <tr>
                            <td><?= e((string) $p['sort_order']) ?></td>
                            <td>
                                <?php if ($p['image']): ?>
                                    <img src="<?= e(UPLOAD_URL . '/' . basename($p['image'])) ?>" class="thumb" alt="">
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($p['title']) ?></td>
                            <td><?= $p['link'] ? e($p['link']) : '<span class="muted">—</span>' ?></td>
                            <td>
                                <?php if ($p['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Hidden</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <a class="btn btn-sm btn-secondary" href="projects.php?edit=<?= $p['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-danger" href="projects.php?delete=<?= $p['id'] ?>"
                                   onclick="return confirm('Delete this project?');">Delete</a>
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
