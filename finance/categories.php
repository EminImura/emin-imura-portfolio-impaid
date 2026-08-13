<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';

require_login_admin('../admin/login.php');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (isset($_POST['toggle_rollover'])) {
        verify_csrf();
        $on = isset($_POST['rollover']);
        set_setting('fin_budget_rollover', $on ? '1' : '0');
        flash_set('success', $on ? 'Budget rollover enabled — leftover becomes savings carried to next month.' : 'Budget rollover disabled.');
        redirect('categories.php');
    }

    verify_csrf();

    $id        = (int) ($_POST['id'] ?? 0);
    $name      = trim((string) ($_POST['name'] ?? ''));
    $type      = (string) ($_POST['type'] ?? '');
    $budgetRaw = trim((string) ($_POST['budget'] ?? ''));
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $errors    = [];

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Name is required (max 100 characters).';
    }
    if (!in_array($type, ['income', 'expense'], true)) {
        $errors[] = 'Invalid type.';
    }
    $budget = null;
    if ($budgetRaw !== '') {
        $budget = (float) str_replace(',', '', $budgetRaw);
        if ($budget < 0) {
            $errors[] = 'Budget must be zero or more.';
        }
    }

    if ($errors) {
        flash_set('error', implode(' ', $errors));
    } else {
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE categories SET name = ?, type = ?, budget = ?, sort_order = ? WHERE id = ?');
            $stmt->execute([$name, $type, $budget, $sortOrder, $id]);
            flash_set('success', 'Category updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO categories (name, type, budget, sort_order) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $type, $budget, $sortOrder]);
            flash_set('success', 'Category added.');
        }
    }
    redirect('categories.php');
}

if (isset($_GET['delete'])) {
    $delId = (int) $_GET['delete'];
    if ($delId > 0) {
        $stmt = db()->prepare('SELECT receipt_path FROM transactions WHERE category_id = ? AND receipt_path IS NOT NULL');
        $stmt->execute([$delId]);
        foreach ($stmt->fetchAll() as $r) {
            fin_remove_receipt($r['receipt_path']);
        }
        $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$delId]);
        flash_set('success', 'Category deleted (its transactions and recurring entries were removed too).');
    }
    redirect('categories.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}

[$start, $end] = fin_month_range(date('Y-m'));
$cats = fin_categories();
$rolloverOn = fin_budget_rollover_enabled();
$budgetById = [];
foreach (fin_budget_spend($start, $end) as $b) {
    $budgetById[(int) $b['id']] = $b;
}

$pageTitle = 'Categories';
$active = 'fin_categories';
require __DIR__ . '/_header.php';
?>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card">
            <div class="card-head">
                <h2>Budget rollover</h2>
            </div>
            <form method="post" action="categories.php">
                <?= csrf_field() ?>
                <input type="hidden" name="toggle_rollover" value="1">
                <label class="check">
                    <input type="checkbox" name="rollover" value="1" <?= $rolloverOn ? 'checked' : '' ?> onchange="this.form.submit()">
                    Carry unspent budget into next month as savings
                </label>
            </form>
            <p class="hint">When enabled, leftover budget becomes savings that carries into next month and keeps accumulating until it is spent. Overspending never carries a negative.</p>
        </section>

        <section class="card">
            <div class="card-head">
                <h2><?= $edit ? 'Edit category' : 'Add category' ?></h2>
            </div>
            <form method="post" action="categories.php" class="form-row">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                <div class="field">
                    <label for="c_name">Name</label>
                    <input type="text" id="c_name" name="name" maxlength="100" required value="<?= e($edit['name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="c_type">Type</label>
                    <select name="type" id="c_type" required>
                        <option value="expense" <?= !$edit || $edit['type'] === 'expense' ? 'selected' : '' ?>>Expense</option>
                        <option value="income" <?= $edit && $edit['type'] === 'income' ? 'selected' : '' ?>>Income</option>
                    </select>
                </div>
                <div class="field">
                    <label for="c_budget">Monthly budget</label>
                    <input type="number" id="c_budget" name="budget" min="0" step="0.01" placeholder="Optional" value="<?= e($edit['budget'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="c_sort">Sort order</label>
                    <input type="number" id="c_sort" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? 0) ?>">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn"><?= $edit ? 'Save changes' : 'Add category' ?></button>
                    <?php if ($edit): ?>
                        <a class="btn btn-ghost" href="categories.php">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>All categories</h2>
                <span class="faint">Budgets reset monthly</span>
            </div>
            <?php if (!$cats): ?>
                <p class="empty">No categories yet — add one above.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th class="num">Monthly budget</th>
                                <th class="num">Spent this month</th>
                                <th class="num">Remaining</th>
                                <th class="num">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cats as $c): ?>
                                <?php
                                $b = $budgetById[(int) $c['id']] ?? null;
                                $spent = $b['spent'] ?? null;
                                $remaining = null;
                                $rollover = 0.0;
                                if ($b !== null) {
                                    $remaining = $b['available'] - $b['spent'];
                                    $rollover = $b['rollover'];
                                }
                                ?>
                                <tr>
                                    <td><?= e($c['name']) ?></td>
                                    <td class="<?= $c['type'] === 'income' ? 'amount-pos' : 'amount-neg' ?>"><?= e(ucfirst($c['type'])) ?></td>
                                    <td class="num"><?= $c['budget'] !== null ? e(fin_money($c['budget'])) : '—' ?></td>
                                    <td class="num"><?= $spent !== null ? e(fin_money($spent)) : '—' ?></td>
                                    <td class="num <?= $remaining !== null ? ($remaining < 0 ? 'amount-neg' : 'amount-pos') : '' ?>">
                                        <?= $remaining !== null ? e(fin_money($remaining)) : '—' ?>
                                        <?php if ($rollover > 0): ?>
                                            <span class="block-hint faint">+ <?= e(fin_money($rollover)) ?> saved</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="num row-actions">
                                        <a href="categories.php?edit=<?= (int) $c['id'] ?>">Edit</a>
                                        <a class="danger" href="categories.php?delete=<?= (int) $c['id'] ?>"
                                           onclick="return confirm('Delete this category? Its transactions and recurring entries will be deleted too.');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

<?php require __DIR__ . '/_footer.php'; ?>