<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';

require_login_admin('../admin/login.php');

fin_process_recurring();

$month = isset($_GET['month']) ? trim($_GET['month']) : date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$type = isset($_GET['type']) ? $_GET['type'] : '';
if (!in_array($type, ['income', 'expense', ''], true)) {
    $type = '';
}
$accountId = isset($_GET['account']) ? (int) $_GET['account'] : 0;
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

$categories = fin_categories();
$accounts = fin_accounts();
$accountIds = array_map(fn ($a) => (int) $a['id'], $accounts);

$qs = 'month=' . urlencode($month) . '&type=' . urlencode($type) . '&account=' . $accountId . '&q=' . urlencode($q);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $id      = (int) ($_POST['id'] ?? 0);
    $catId   = (int) ($_POST['category_id'] ?? 0);
    $acctId  = (int) ($_POST['account_id'] ?? 0);
    $amount  = (float) str_replace(',', '', (string) ($_POST['amount'] ?? ''));
    $date    = trim((string) ($_POST['date'] ?? ''));
    $note    = trim((string) ($_POST['note'] ?? ''));
    $errors  = [];

    $oldReceipt = null;
    if ($id > 0) {
        $stmt = db()->prepare('SELECT receipt_path FROM transactions WHERE id = ?');
        $stmt->execute([$id]);
        $oldReceipt = $stmt->fetchColumn() ?: null;
    }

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
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || DateTime::createFromFormat('Y-m-d', $date) === false) {
        $errors[] = 'Enter a valid date.';
    }
    if (mb_strlen($note) > 255) {
        $errors[] = 'Note is too long (max 255 characters).';
    }

    $receiptPath = $oldReceipt;
    try {
        if (isset($_FILES['receipt']) && ($_FILES['receipt']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $receiptPath = fin_upload_receipt($_FILES['receipt']);
            if ($oldReceipt) {
                fin_remove_receipt($oldReceipt);
            }
        } elseif (isset($_POST['remove_receipt']) && $oldReceipt) {
            fin_remove_receipt($oldReceipt);
            $receiptPath = null;
        }
    } catch (RuntimeException $ex) {
        $errors[] = $ex->getMessage();
    }

    if ($errors) {
        flash_set('error', implode(' ', $errors));
    } else {
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE transactions SET category_id = ?, account_id = ?, amount = ?, date = ?, note = ?, receipt_path = ? WHERE id = ?');
            $stmt->execute([$catId, $acctId, round($amount, 2), $date, $note, $receiptPath, $id]);
            flash_set('success', 'Transaction updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO transactions (category_id, account_id, amount, date, note, receipt_path) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$catId, $acctId, round($amount, 2), $date, $note, $receiptPath]);
            flash_set('success', 'Transaction added.');
        }
    }
    redirect('transactions.php?' . $qs);
}

if (isset($_GET['delete'])) {
    $delId = (int) $_GET['delete'];
    if ($delId > 0) {
        $stmt = db()->prepare('SELECT receipt_path FROM transactions WHERE id = ?');
        $stmt->execute([$delId]);
        $oldReceipt = $stmt->fetchColumn() ?: null;
        if ($oldReceipt) {
            fin_remove_receipt($oldReceipt);
        }
        $stmt = db()->prepare('DELETE FROM transactions WHERE id = ?');
        $stmt->execute([$delId]);
        flash_set('success', 'Transaction deleted.');
    }
    redirect('transactions.php?' . $qs);
}

[$start, $end] = fin_month_range($month);
$rows = fin_transactions($start, $end, $type ?: null, $accountId ?: null, $q !== '' ? $q : null);
$summary = fin_summary($start, $end);

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM transactions WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}

$prev = (new DateTime($month . '-01'))->modify('-1 day')->format('Y-m');
$next = (new DateTime($month . '-01'))->modify('+1 month')->format('Y-m');
$monthLabel = (new DateTime($month . '-01'))->format('F Y');

$pageTitle = 'Transactions';
$active = 'fin_transactions';
require __DIR__ . '/_header.php';
?>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card">
            <div class="card-head">
                <h2><?= $edit ? 'Edit transaction' : 'Add transaction' ?></h2>
            </div>
            <form method="post" action="transactions.php" class="form-row" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                <div class="field">
                    <label for="t_account">Wallet</label>
                    <select name="account_id" id="t_account" required>
                        <option value="">Select wallet</option>
                        <?php foreach ($accounts as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= $edit && (int) $edit['account_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="t_category">Category</label>
                    <select name="category_id" id="t_category" required>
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
                    <label for="t_amount">Amount</label>
                    <input type="number" id="t_amount" name="amount" min="0.01" step="0.01" required value="<?= e($edit['amount'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="t_date">Date</label>
                    <input type="date" id="t_date" name="date" required value="<?= e($edit['date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="field field-grow">
                    <label for="t_note">Note</label>
                    <input type="text" id="t_note" name="note" maxlength="255" placeholder="Optional note" value="<?= e($edit['note'] ?? '') ?>">
                </div>
                <div class="field field-grow">
                    <label for="t_receipt">Receipt (optional)</label>
                    <?php if ($edit && $edit['receipt_path']): ?>
                        <div class="receipt-current">
                            <a href="<?= e(UPLOAD_URL . '/' . $edit['receipt_path']) ?>" class="js-receipt" data-src="<?= e(UPLOAD_URL . '/' . $edit['receipt_path']) ?>">
                                <?php if (str_ends_with((string) $edit['receipt_path'], '.pdf')): ?>
                                    <span class="receipt-badge">PDF</span>
                                <?php else: ?>
                                    <img class="thumb" src="<?= e(UPLOAD_URL . '/' . $edit['receipt_path']) ?>" alt="Receipt">
                                <?php endif; ?>
                                View current receipt
                            </a>
                            <label class="check">
                                <input type="checkbox" name="remove_receipt" value="1">
                                Remove receipt
                            </label>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="t_receipt" name="receipt" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn"><?= $edit ? 'Save changes' : 'Add transaction' ?></button>
                    <?php if ($edit): ?>
                        <a class="btn btn-ghost" href="transactions.php?<?= e($qs) ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2><?= e($monthLabel) ?></h2>
                <div class="toolbar">
                    <nav class="month-nav" aria-label="Month navigation">
                        <a href="transactions.php?month=<?= e($prev) ?>&type=<?= e($type) ?>&account=<?= $accountId ?>&q=<?= e($q) ?>" aria-label="Previous month">&#8592;</a>
                        <a href="transactions.php?month=<?= date('Y-m') ?>&type=<?= e($type) ?>&account=<?= $accountId ?>&q=<?= e($q) ?>" title="This month">Today</a>
                        <a href="transactions.php?month=<?= e($next) ?>&type=<?= e($type) ?>&account=<?= $accountId ?>&q=<?= e($q) ?>" aria-label="Next month">&#8594;</a>
                    </nav>
                    <div class="seg">
                        <a class="<?= $type === '' ? 'active' : '' ?>" href="transactions.php?month=<?= e($month) ?>&account=<?= $accountId ?>&q=<?= e($q) ?>">All</a>
                        <a class="<?= $type === 'income' ? 'active' : '' ?>" href="transactions.php?month=<?= e($month) ?>&type=income&account=<?= $accountId ?>&q=<?= e($q) ?>">Income</a>
                        <a class="<?= $type === 'expense' ? 'active' : '' ?>" href="transactions.php?month=<?= e($month) ?>&type=expense&account=<?= $accountId ?>&q=<?= e($q) ?>">Expense</a>
                    </div>
                    <select class="filter-select" aria-label="Filter by wallet" onchange="location.href=this.value">
                        <option value="transactions.php?month=<?= e($month) ?>&type=<?= e($type) ?>&q=<?= e($q) ?>">All wallets</option>
                        <?php foreach ($accounts as $a): ?>
                            <option value="transactions.php?month=<?= e($month) ?>&type=<?= e($type) ?>&account=<?= (int) $a['id'] ?>&q=<?= e($q) ?>" <?= $accountId === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <form class="search-form" method="get" action="transactions.php" role="search">
                        <input type="hidden" name="month" value="<?= e($month) ?>">
                        <input type="hidden" name="type" value="<?= e($type) ?>">
                        <input type="hidden" name="account" value="<?= $accountId ?>">
                        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search note or category" aria-label="Search transactions">
                        <button type="submit" aria-label="Search">&#8981;</button>
                    </form>
                </div>
            </div>
            <p class="month-totals">
                Income <span class="amount-pos"><?= e(fin_money($summary['income'])) ?></span>
                &middot; Expense <span class="amount-neg"><?= e(fin_money($summary['expense'])) ?></span>
                &middot; Net <span class="<?= $summary['net'] < 0 ? 'amount-neg' : 'amount-pos' ?>"><?= e(fin_money($summary['net'])) ?></span>
            </p>
            <?php if (!$rows): ?>
                <p class="empty">No transactions<?= $q !== '' ? ' matching "' . e($q) . '"' : '' ?> in <?= e($monthLabel) ?>.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Wallet</th>
                                <th>Note</th>
                                <th>Receipt</th>
                                <th class="num">Amount</th>
                                <th class="num">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $t): ?>
                                <tr>
                                    <td><?= e(date('M j, Y', strtotime($t['date']))) ?></td>
                                    <td><?= e($t['category_name']) ?></td>
                                    <td><?= e($t['account_name'] ?? '—') ?></td>
                                    <td><?= e($t['note']) ?: '—' ?></td>
                                    <td>
                                        <?php if ($t['receipt_path']): ?>
                                            <a href="<?= e(UPLOAD_URL . '/' . $t['receipt_path']) ?>" class="receipt-link js-receipt" data-src="<?= e(UPLOAD_URL . '/' . $t['receipt_path']) ?>">Receipt</a>
                                        <?php else: ?>
                                            <span class="faint">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="num <?= $t['type'] === 'income' ? 'amount-pos' : 'amount-neg' ?>">
                                        <?= $t['type'] === 'income' ? '+' : '−' ?><?= e(fin_money($t['amount'])) ?>
                                    </td>
                                    <td class="num row-actions">
                                        <a href="transactions.php?edit=<?= (int) $t['id'] ?>&<?= e($qs) ?>">Edit</a>
                                        <a class="danger" href="transactions.php?delete=<?= (int) $t['id'] ?>&<?= e($qs) ?>"
                                           onclick="return confirm('Delete this transaction?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

<?php require __DIR__ . '/_footer.php'; ?>