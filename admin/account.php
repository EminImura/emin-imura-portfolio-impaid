<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login_admin();
$user = current_user();
$cvPath = get_setting('site_cv');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form           = $_POST['form'] ?? '';
    $isProfile      = $form === 'profile';
    $fullname       = trim($_POST['fullname'] ?? '');
    $currentPass    = $_POST['current_password'] ?? '';
    $newPass        = $_POST['new_password'] ?? '';
    $confirmPass    = $_POST['confirm_password'] ?? '';

    if ($form === 'resume') {
        if (!empty($_POST['cv_remove'])) {
            remove_image($cvPath);
            set_setting('site_cv', null);
            flash_set('success', 'CV removed.');
            redirect('account.php');
        }
        $errors = [];
        try {
            $name = upload_cv($_FILES['cv'] ?? []);
            if ($name) {
                remove_image($cvPath);
                set_setting('site_cv', 'uploads/' . $name);
                flash_set('success', 'CV uploaded.');
            } else {
                $errors[] = 'Choose a PDF to upload.';
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
        if ($errors) {
            flash_set('error', implode(' ', $errors));
        }
        redirect('account.php');
    }

    $errors = [];
    if ($isProfile && $fullname === '') {
        $errors[] = 'Display name is required.';
    }

    if ($newPass !== '' || $confirmPass !== '' || $currentPass !== '') {
        if ($newPass === '' || $confirmPass === '' || $currentPass === '') {
            $errors[] = 'All three password fields are required to change the password.';
        } elseif (strlen($newPass) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$user['id']]);
            $hash = $stmt->fetchColumn();

            if (!password_verify($currentPass, $hash)) {
                $errors[] = 'Current password is incorrect.';
            }
        }
    }

    if ($errors) {
        flash_set('error', implode(' ', $errors));
        redirect('account.php');
    }

    $db = db();
    if ($isProfile) {
        $db->prepare('UPDATE users SET fullname = ? WHERE id = ?')
            ->execute([$fullname, $user['id']]);
        $_SESSION['fullname'] = $fullname;
    }

    if ($newPass !== '') {
        $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($newPass, PASSWORD_BCRYPT), $user['id']]);
        flash_set('success', 'Account updated and password changed.');
    } else {
        flash_set('success', 'Display name updated.');
    }
    redirect('account.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account - Admin</title>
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
<?php $active = 'account'; $adminRoot = ''; $financeRoot = '../finance/'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="content">
        <header class="topbar">
            <h1>Account</h1>
        </header>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card">
            <h2>Profile</h2>
<form method="post" action="account.php">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="profile">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" value="<?= e($user['username']) ?>" disabled>
                    <p class="hint">Username cannot be changed.</p>
                </div>
                <div class="form-group">
                    <label for="fullname">Display Name</label>
                    <input type="text" id="fullname" name="fullname" value="<?= e($user['fullname'] ?? '') ?>" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Name</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Change Password</h2>
            <p class="hint">Leave blank to keep your current password. The default seed password is <code>admin123</code> — change it as soon as possible.</p>
<form method="post" action="account.php">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="password">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password (min 8 chars)</label>
                        <input type="password" id="new_password" name="new_password" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </section>
    <section class="card">
            <h2>Resume / CV</h2>
            <p class="hint">Shown as a "Download CV" button on the portfolio home page. PDF only, max 5MB.</p>
            <form method="post" action="account.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="resume">
                <?php if ($cvPath): ?>
                    <div class="form-group">
                        <label>Current file</label>
                        <p class="hint"><a class="receipt-link" href="<?= e(BASE_URL . '/' . ltrim($cvPath, '/')) ?>" target="_blank"><?= e(basename($cvPath)) ?></a></p>
                    </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="cv">Upload a new CV (PDF)</label>
                    <input type="file" id="cv" name="cv" accept="application/pdf,.pdf">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Upload CV</button>
                    <?php if ($cvPath): ?>
                        <button type="submit" name="cv_remove" value="1" class="btn btn-danger"
                                onclick="return confirm('Remove the current CV?');">Remove CV</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </main>
<script src="../assets/js/admin.js?v=20260813v"></script>
</body>
</html>