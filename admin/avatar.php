<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login_admin();

$currentAvatar = get_setting('site_avatar') ?: 'images/profile.png';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'reset') {
        remove_image($currentAvatar);
        set_setting('site_avatar', 'images/profile.png');
        flash_set('success', 'Avatar reset to default.');
        redirect('avatar.php');
    }

    try {
        if (empty($_FILES['avatar']['name'])) {
            flash_set('error', 'Choose an image to upload.');
        } else {
            $name = upload_image($_FILES['avatar']);
            if ($name) {
                remove_image($currentAvatar);
                set_setting('site_avatar', 'uploads/' . $name);
                flash_set('success', 'Avatar updated.');
            }
        }
    } catch (RuntimeException $ex) {
        flash_set('error', $ex->getMessage());
    }
    redirect('avatar.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avatar - Admin</title>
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
<?php $active = 'avatar'; $adminRoot = ''; $financeRoot = '../finance/'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1>Avatar</h1>
        </header>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card">
            <h2>Current Avatar</h2>
            <div class="avatar-preview-wrap">
                <img src="<?= e(BASE_URL . '/' . $currentAvatar) ?>" alt="Current avatar" class="avatar-preview">
            </div>
        </section>

        <section class="card">
            <h2>Upload New Avatar</h2>
            <p class="hint">Shown in the navbar and the hero frame. JPG, PNG, GIF, or WebP; max 2MB.</p>
            <form method="post" action="avatar.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">
                <div class="form-group">
                    <label for="avatar">Choose an image</label>
                    <input type="file" id="avatar" name="avatar" accept="image/*" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Upload Avatar</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Reset to Default</h2>
            <p class="hint">Restores <code>images/profile.png</code> and deletes the uploaded file.</p>
            <form method="post" action="avatar.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset">
                <button type="submit" class="btn btn-secondary"
                        onclick="return confirm('Reset the avatar to the default image?');">Reset to Default</button>
            </form>
        </section>
    </main>
<script src="../assets/js/admin.js?v=20260813v"></script>
</body>
</html>