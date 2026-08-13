<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';

require_login_admin('../admin/login.php');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $id             = (int) ($_POST['id'] ?? 0);
    $name           = trim((string) ($_POST['name'] ?? ''));
    $type           = (string) ($_POST['type'] ?? '');
    $openingBalance = (float) str_replace(',', '', (string) ($_POST['opening_balance'] ?? ''));
    $errors         = [];

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Name is required (max 100 characters).';
    }
    if (!in_array($type, ['cash', 'bank', 'e_wallet'], true)) {
        $errors[] = 'Invalid account type.';
    }

    if ($errors) {
        flash_set('error', implode(' ', $errors));
    } else {
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE accounts SET name = ?, type = ?, opening_balance = ? WHERE id = ?');
            $stmt->execute([$name, $type, round($openingBalance, 2), $id]);
            flash_set('success', 'Account updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO accounts (name, type, opening_balance) VALUES (?, ?, ?)');
            $stmt->execute([$name, $type, round($openingBalance, 2)]);
            flash_set('success', 'Account added.');
        }
    }
    redirect('accounts.php');
}

if (isset($_GET['delete'])) {
    $delId = (int) $_GET['delete'];
    if ($delId > 0) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM transfers WHERE from_account_id = ? OR to_account_id = ?');
        $stmt->execute([$delId, $delId]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash_set('error', 'This account has transfers — delete those first before removing it.');
        } else {
            $stmt = db()->prepare('DELETE FROM accounts WHERE id = ?');
            $stmt->execute([$delId]);
            flash_set('success', 'Account deleted (its transactions are now unassigned).');
        }
    }
    redirect('accounts.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM accounts WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}

$accounts = fin_accounts();
$rows = [];
foreach ($accounts as $a) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM transactions WHERE account_id = ?');
    $stmt->execute([$a['id']]);
    $count = (int) $stmt->fetchColumn();
    $rows[] = [
        'account' => $a,
        'balance' => fin_account_balance((int) $a['id']),
        'count'   => $count,
    ];
}

$typeLabels = ['cash' => 'Cash', 'bank' => 'Bank', 'e_wallet' => 'E-wallet'];

$pageTitle = 'Accounts';
$active = 'fin_accounts';
require __DIR__ . '/_header.php';
?>

        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card">
            <div class="card-head">
                <h2><?= $edit ? 'Edit account' : 'Add account' ?></h2>
            </div>
            <form method="post" action="accounts.php" class="form-row">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                <div class="field">
                    <label for="a_name">Name</label>
                    <input type="text" id="a_name" name="name" maxlength="100" required value="<?= e($edit['name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="a_type">Type</label>
                    <select name="type" id="a_type" required>
                        <?php foreach ($typeLabels as $val => $label): ?>
                            <option value="<?= $val ?>" <?= !$edit || $edit['type'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="a_opening">Opening balance</label>
                    <input type="number" id="a_opening" name="opening_balance" step="0.01" value="<?= e($edit['opening_balance'] ?? '0') ?>">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn"><?= $edit ? 'Save changes' : 'Add account' ?></button>
                    <?php if ($edit): ?>
                        <a class="btn btn-ghost" href="accounts.php">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Wallets</h2>
                <span class="faint">Balance = opening + income &#8722; expenses + transfers</span>
            </div>
            <?php if (!$rows): ?>
                <p class="empty">No accounts yet — add one above.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th class="num">Opening</th>
                                <th class="num">Balance</th>
                                <th class="num">Transactions</th>
                                <th class="num">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?= e($r['account']['name']) ?></td>
                                    <td><?= e($typeLabels[$r['account']['type']] ?? $r['account']['type']) ?></td>
                                    <td class="num"><?= e(fin_money($r['account']['opening_balance'])) ?></td>
                                    <td class="num <?= $r['balance'] < 0 ? 'amount-neg' : 'amount-pos' ?>"><?= e(fin_money($r['balance'])) ?></td>
                                    <td class="num"><?= $r['count'] ?></td>
                                    <td class="num row-actions">
                                        <a href="accounts.php?edit=<?= (int) $r['account']['id'] ?>">Edit</a>
                                        <a class="danger" href="accounts.php?delete=<?= (int) $r['account']['id'] ?>"
                                           onclick="return confirm('Delete this account? Its transactions will become unassigned.');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

<?php require __DIR__ . '/_footer.php'; ?>