<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';

require_login_admin('../admin/login.php');

$accounts = fin_accounts();

$month = isset($_GET['month']) ? trim($_GET['month']) : date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $id        = (int) ($_POST['id'] ?? 0);
    $fromId    = (int) ($_POST['from_account_id'] ?? 0);
    $toId      = (int) ($_POST['to_account_id'] ?? 0);
    $amount    = (float) str_replace(',', '', (string) ($_POST['amount'] ?? ''));
    $date      = trim((string) ($_POST['date'] ?? ''));
    $note      = trim((string) ($_POST['note'] ?? ''));
    $errors    = [];

    $accountIds = [];
    foreach ($accounts as $a) {
        $accountIds[] = (int) $a['id'];
    }
    if (!in_array($fromId, $accountIds, true) || !in_array($toId, $accountIds, true)) {
        $errors[] = 'Choose valid accounts.';
    }
    if ($fromId === $toId) {
        $errors[] = 'From and to accounts must be different.';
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

    if ($errors) {
        flash_set('error', implode(' ', $errors));
    } else {
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE transfers SET from_account_id = ?, to_account_id = ?, amount = ?, date = ?, note = ? WHERE id = ?');
            $stmt->execute([$fromId, $toId, round($amount, 2), $date, $note, $id]);
            flash_set('success', 'Transfer updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO transfers (from_account_id, to_account_id, amount, date, note) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$fromId, $toId, round($amount, 2), $date, $note]);
            flash_set('success', 'Transfer added.');
        }
    }
    redirect('transfers.php?month=' . urlencode($month));
}

if (isset($_GET['delete'])) {
    $delId = (int) $_GET['delete'];
    if ($delId > 0) {
        $stmt = db()->prepare('DELETE FROM transfers WHERE id = ?');
        $stmt->execute([$delId]);
        flash_set('success', 'Transfer deleted.');
    }
    redirect('transfers.php?month=' . urlencode($month));
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM transfers WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}

$rows = fin_transfers($month);
$prev = (new DateTime($month . '-01'))->modify('-1 day')->format('Y-m');
$next = (new DateTime($month . '-01'))->modify('+1 month')->format('Y-m');
$monthLabel = (new DateTime($month . '-01'))->format('F Y');

$pageTitle = 'Transfers';
$active = 'fin_transfers';
require __DIR__ . '/_header.php';
?>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card">
            <div class="card-head">
                <h2><?= $edit ? 'Edit transfer' : 'Add transfer' ?></h2>
            </div>
            <form method="post" action="transfers.php" class="form-row">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                <div class="field">
                    <label for="tf_from">From</label>
                    <select name="from_account_id" id="tf_from" required>
                        <option value="">Select account</option>
                        <?php foreach ($accounts as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= $edit && (int) $edit['from_account_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tf_to">To</label>
                    <select name="to_account_id" id="tf_to" required>
                        <option value="">Select account</option>
                        <?php foreach ($accounts as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= $edit && (int) $edit['to_account_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tf_amount">Amount</label>
                    <input type="number" id="tf_amount" name="amount" min="0.01" step="0.01" required value="<?= e($edit['amount'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="tf_date">Date</label>
                    <input type="date" id="tf_date" name="date" required value="<?= e($edit['date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="field field-grow">
                    <label for="tf_note">Note</label>
                    <input type="text" id="tf_note" name="note" maxlength="255" placeholder="Optional note" value="<?= e($edit['note'] ?? '') ?>">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn"><?= $edit ? 'Save changes' : 'Add transfer' ?></button>
                    <?php if ($edit): ?>
                        <a class="btn btn-ghost" href="transfers.php?month=<?= e($month) ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2><?= e($monthLabel) ?></h2>
                <nav class="month-nav" aria-label="Month navigation">
                    <a href="transfers.php?month=<?= e($prev) ?>" aria-label="Previous month">&#8592;</a>
                    <a href="transfers.php?month=<?= date('Y-m') ?>" title="This month">Today</a>
                    <a href="transfers.php?month=<?= e($next) ?>" aria-label="Next month">&#8594;</a>
                </nav>
            </div>
            <p class="month-totals">Transfers move money between wallets and do not affect income or expenses.</p>
            <?php if (!$rows): ?>
                <p class="empty">No transfers in <?= e($monthLabel) ?>.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Transfer</th>
                                <th>Note</th>
                                <th class="num">Amount</th>
                                <th class="num">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $t): ?>
                                <tr>
                                    <td><?= e(date('M j, Y', strtotime($t['date']))) ?></td>
                                    <td><?= e($t['from_name']) ?> &#8594; <?= e($t['to_name']) ?></td>
                                    <td><?= e($t['note']) ?: '—' ?></td>
                                    <td class="num"><?= e(fin_money($t['amount'])) ?></td>
                                    <td class="num row-actions">
                                        <a href="transfers.php?edit=<?= (int) $t['id'] ?>&month=<?= e($month) ?>">Edit</a>
                                        <a class="danger" href="transfers.php?delete=<?= (int) $t['id'] ?>&month=<?= e($month) ?>"
                                           onclick="return confirm('Delete this transfer?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

<?php require __DIR__ . '/_footer.php'; ?>