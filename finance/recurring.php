<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';

require_login_admin('../admin/login.php');

$categories = fin_categories();
$accounts = fin_accounts();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $id        = (int) ($_POST['id'] ?? 0);
    $catId     = (int) ($_POST['category_id'] ?? 0);
    $acctId    = (int) ($_POST['account_id'] ?? 0);
    $amount    = (float) str_replace(',', '', (string) ($_POST['amount'] ?? ''));
    $note      = trim((string) ($_POST['note'] ?? ''));
    $nextDate  = trim((string) ($_POST['next_date'] ?? ''));
    $frequency = (string) ($_POST['frequency'] ?? '');
    $isActive  = isset($_POST['is_active']) ? 1 : 0;
    $errors    = [];

    $accountIds = array_map(fn ($a) => (int) $a['id'], fin_accounts());

    $catExists = db()->prepare('SELECT id FROM categories WHERE id = ?');
    $catExists->execute([$catId]);
    if ($catId <= 0 || !$catExists->fetch()) {
        $errors[] = 'Choose a valid category.';
    }
    if (!in_array($acctId, $accountIds, true)) {
        $errors[] = 'Choose a valid wallet.';
    }
    if ($amount <= 0) {
        $errors[] = 'Amount must be greater than zero.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $nextDate) || DateTime::createFromFormat('Y-m-d', $nextDate) === false) {
        $errors[] = 'Enter a valid next date.';
    }
    if (!in_array($frequency, ['weekly', 'monthly', 'yearly'], true)) {
        $errors[] = 'Invalid frequency.';
    }
    if (mb_strlen($note) > 255) {
        $errors[] = 'Note is too long (max 255 characters).';
    }

    if ($errors) {
        flash_set('error', implode(' ', $errors));
    } else {
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE recurring SET category_id = ?, account_id = ?, amount = ?, note = ?, next_date = ?, frequency = ?, is_active = ? WHERE id = ?');
            $stmt->execute([$catId, $acctId, round($amount, 2), $note, $nextDate, $frequency, $isActive, $id]);
            flash_set('success', 'Recurring entry updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO recurring (category_id, account_id, amount, note, next_date, frequency, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$catId, $acctId, round($amount, 2), $note, $nextDate, $frequency, $isActive]);
            flash_set('success', 'Recurring entry added.');
        }
    }
    redirect('recurring.php');
}

if (isset($_GET['delete'])) {
    $delId = (int) $_GET['delete'];
    if ($delId > 0) {
        $stmt = db()->prepare('DELETE FROM recurring WHERE id = ?');
        $stmt->execute([$delId]);
        flash_set('success', 'Recurring entry deleted.');
    }
    redirect('recurring.php');
}

if (isset($_GET['toggle'])) {
    $togId = (int) $_GET['toggle'];
    if ($togId > 0) {
        db()->prepare('UPDATE recurring SET is_active = 1 - is_active WHERE id = ?')->execute([$togId]);
        flash_set('success', 'Recurring entry updated.');
    }
    redirect('recurring.php');
}

if (isset($_GET['process'])) {
    $processed = fin_process_recurring();
    flash_set('success', $processed > 0
        ? $processed . ' recurring transaction' . ($processed > 1 ? 's were' : ' was') . ' posted.'
        : 'Nothing due right now.');
    redirect('recurring.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM recurring WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}

$rows = db()->query('SELECT r.*, c.name AS category_name, c.type AS type, a.name AS account_name FROM recurring r JOIN categories c ON c.id = r.category_id LEFT JOIN accounts a ON a.id = r.account_id ORDER BY r.is_active DESC, r.next_date')->fetchAll();

$pageTitle = 'Recurring';
$active = 'fin_recurring';
require __DIR__ . '/_header.php';
?>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <p class="empty">Recurring entries are posted automatically as transactions whenever you open the Dashboard or Transactions page. Use <a href="recurring.php?process=1">Process now</a> to post any due entries immediately.</p>

        <section class="card">
            <div class="card-head">
                <h2><?= $edit ? 'Edit recurring entry' : 'Add recurring entry' ?></h2>
            </div>
            <form method="post" action="recurring.php" class="form-row">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                <div class="field">
                    <label for="r_category">Category</label>
                    <select name="category_id" id="r_category" required>
                        <option value="">Select category</option>
                        <optgroup label="Income">
                            <?php foreach ($categories as $c): ?>
                                <?php if ($c['type'] === 'income'): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= $edit && (int) $edit['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Expense">
                            <?php foreach ($categories as $c): ?>
                                <?php if ($c['type'] === 'expense'): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= $edit && (int) $edit['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>
                <div class="field">
                    <label for="r_wallet">Wallet</label>
                    <select name="account_id" id="r_wallet" required>
                        <option value="">Select wallet</option>
                        <?php foreach ($accounts as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= $edit && (int) $edit['account_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="r_amount">Amount</label>
                    <input type="number" id="r_amount" name="amount" min="0.01" step="0.01" required value="<?= e($edit['amount'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="r_next">Next date</label>
                    <input type="date" id="r_next" name="next_date" required value="<?= e($edit['next_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="field">
                    <label for="r_freq">Frequency</label>
                    <select name="frequency" id="r_freq" required>
                        <option value="weekly" <?= $edit && $edit['frequency'] === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="monthly" <?= !$edit || $edit['frequency'] === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="yearly" <?= $edit && $edit['frequency'] === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                    </select>
                </div>
                <div class="field field-grow">
                    <label for="r_note">Note</label>
                    <input type="text" id="r_note" name="note" maxlength="255" placeholder="Optional note" value="<?= e($edit['note'] ?? '') ?>">
                </div>
                <div class="form-actions">
                    <label class="check">
                        <input type="checkbox" name="is_active" <?= !$edit || (int) $edit['is_active'] === 1 ? 'checked' : '' ?>>
                        Active
                    </label>
                    <button type="submit" class="btn"><?= $edit ? 'Save changes' : 'Add entry' ?></button>
                    <?php if ($edit): ?>
                        <a class="btn btn-ghost" href="recurring.php">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Recurring entries</h2>
            </div>
            <?php if (!$rows): ?>
                <p class="empty">No recurring entries yet — add one above.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Wallet</th>
                                <th class="num">Amount</th>
                                <th>Frequency</th>
                                <th>Next date</th>
                                <th>Status</th>
                                <th class="num">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?= e($r['category_name']) ?><?= $r['note'] ? ' <span class="faint">· ' . e($r['note']) . '</span>' : '' ?></td>
                                    <td><?= e($r['account_name'] ?? '—') ?></td>
                                    <td class="num <?= $r['type'] === 'income' ? 'amount-pos' : 'amount-neg' ?>">
                                        <?= $r['type'] === 'income' ? '+' : '−' ?><?= e(fin_money($r['amount'])) ?>
                                    </td>
                                    <td><?= e(ucfirst($r['frequency'])) ?></td>
                                    <td><?= e(date('M j, Y', strtotime($r['next_date']))) ?></td>
                                    <td class="<?= (int) $r['is_active'] === 1 ? 'amount-pos' : 'faint' ?>"><?= (int) $r['is_active'] === 1 ? 'Active' : 'Paused' ?></td>
                                    <td class="num row-actions">
                                        <a href="recurring.php?toggle=<?= (int) $r['id'] ?>"><?= (int) $r['is_active'] === 1 ? 'Pause' : 'Resume' ?></a>
                                        <a href="recurring.php?edit=<?= (int) $r['id'] ?>">Edit</a>
                                        <a class="danger" href="recurring.php?delete=<?= (int) $r['id'] ?>"
                                           onclick="return confirm('Delete this recurring entry?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

<?php require __DIR__ . '/_footer.php'; ?>