<?php
// Finance tracker helpers (single-user)

const FIN_CURRENCY = '₱';

function fin_money($amount): string
{
    return FIN_CURRENCY . number_format((float) $amount, 2);
}

function fin_month_range(string $month): array
{
    $start = $month . '-01';
    $end = (new DateTime($start))->modify('last day of this month')->format('Y-m-d');
    return [$start, $end];
}

function fin_summary(string $start, string $end): array
{
    $stmt = db()->prepare(
        "SELECT c.type AS type, COALESCE(SUM(t.amount), 0) AS total
         FROM transactions t JOIN categories c ON c.id = t.category_id
         WHERE t.date BETWEEN ? AND ?
         GROUP BY c.type"
    );
    $stmt->execute([$start, $end]);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[$r['type']] = (float) $r['total'];
    }
    return [
        'income'  => $rows['income']  ?? 0.0,
        'expense' => $rows['expense'] ?? 0.0,
        'net'     => ($rows['income'] ?? 0.0) - ($rows['expense'] ?? 0.0),
    ];
}

function fin_accounts(): array
{
    return db()->query('SELECT * FROM accounts ORDER BY type, id')->fetchAll();
}

function fin_account_balance(int $id): float
{
    $db = db();
    $stmt = $db->prepare('SELECT opening_balance FROM accounts WHERE id = ?');
    $stmt->execute([$id]);
    $balance = (float) $stmt->fetchColumn();

    $stmt = $db->prepare(
        "SELECT COALESCE(SUM(CASE WHEN c.type = 'income' THEN t.amount ELSE -t.amount END), 0)
         FROM transactions t JOIN categories c ON c.id = t.category_id
         WHERE t.account_id = ?"
    );
    $stmt->execute([$id]);
    $balance += (float) $stmt->fetchColumn();

    $stmt = $db->prepare(
        "SELECT COALESCE(SUM(CASE WHEN from_account_id = ? THEN -amount WHEN to_account_id = ? THEN amount ELSE 0 END), 0)
         FROM transfers"
    );
    $stmt->execute([$id, $id]);
    $balance += (float) $stmt->fetchColumn();

    return $balance;
}

function fin_balance(): float
{
    $total = 0.0;
    foreach (fin_accounts() as $a) {
        $total += fin_account_balance((int) $a['id']);
    }
    return $total;
}

function fin_transfers(?string $month = null): array
{
    $sql = "SELECT tf.*, a1.name AS from_name, a2.name AS to_name
            FROM transfers tf
            JOIN accounts a1 ON a1.id = tf.from_account_id
            JOIN accounts a2 ON a2.id = tf.to_account_id";
    $params = [];
    if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
        [$start, $end] = fin_month_range($month);
        $sql .= ' WHERE tf.date BETWEEN ? AND ?';
        $params = [$start, $end];
    }
    $sql .= ' ORDER BY tf.date DESC, tf.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fin_budget_spend(string $start, string $end): array
{
    $stmt = db()->prepare(
        "SELECT c.id, c.name, c.budget, COALESCE(SUM(t.amount), 0) AS spent
         FROM categories c
         LEFT JOIN transactions t ON t.category_id = c.id AND t.date BETWEEN ? AND ?
         WHERE c.type = 'expense' AND c.budget IS NOT NULL
         GROUP BY c.id, c.name, c.budget
         ORDER BY c.sort_order, c.id"
    );
    $stmt->execute([$start, $end]);
    $rows = $stmt->fetchAll();

    $rolloverOn = fin_budget_rollover_enabled();
    $prevSpent = [];
    if ($rolloverOn) {
        $prevMonth = (new DateTime($start))->modify('-1 month')->format('Y-m');
        [$pStart, $pEnd] = fin_month_range($prevMonth);
        $pstmt = db()->prepare(
            'SELECT category_id, COALESCE(SUM(amount), 0) AS spent FROM transactions WHERE date BETWEEN ? AND ? GROUP BY category_id'
        );
        $pstmt->execute([$pStart, $pEnd]);
        foreach ($pstmt->fetchAll() as $r) {
            $prevSpent[(int) $r['category_id']] = (float) $r['spent'];
        }
    }

    foreach ($rows as &$r) {
        $budget = (float) $r['budget'];
        $rollover = $rolloverOn ? max(0.0, $budget - ($prevSpent[(int) $r['id']] ?? 0.0)) : 0.0;
        $r['budget'] = $budget;
        $r['spent'] = (float) $r['spent'];
        $r['rollover'] = $rollover;
        $r['available'] = $budget + $rollover;
    }
    unset($r);
    return $rows;
}

function fin_budget_rollover_enabled(): bool
{
    return get_setting('fin_budget_rollover') === '1';
}

function fin_recent_transactions(int $limit = 8): array
{
    $stmt = db()->prepare(
        "SELECT t.*, c.name AS category_name, c.type AS type, a.name AS account_name
         FROM transactions t
         JOIN categories c ON c.id = t.category_id
         LEFT JOIN accounts a ON a.id = t.account_id
         ORDER BY t.date DESC, t.id DESC
         LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function fin_transactions(string $start, string $end, ?string $type = null, ?int $accountId = null, ?string $q = null): array
{
    $sql = "SELECT t.*, c.name AS category_name, c.type AS type, a.name AS account_name
            FROM transactions t
            JOIN categories c ON c.id = t.category_id
            LEFT JOIN accounts a ON a.id = t.account_id
            WHERE t.date BETWEEN ? AND ?";
    $params = [$start, $end];
    if ($type === 'income' || $type === 'expense') {
        $sql .= ' AND c.type = ?';
        $params[] = $type;
    }
    if ($accountId !== null && $accountId > 0) {
        $sql .= ' AND t.account_id = ?';
        $params[] = $accountId;
    }
    if ($q !== null && trim($q) !== '') {
        $sql .= ' AND (t.note LIKE ? OR c.name LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY t.date DESC, t.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fin_categories(): array
{
    return db()->query('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll();
}

function fin_monthly_series(int $months = 6): array
{
    $series = [];
    $now = new DateTime('first day of this month');
    for ($i = $months - 1; $i >= 0; $i--) {
        $dt = (clone $now)->modify("-{$i} months");
        $start = $dt->format('Y-m-01');
        $end = (clone $dt)->modify('last day of this month')->format('Y-m-d');
        $s = fin_summary($start, $end);
        $series[] = [
            'label'   => $dt->format('M Y'),
            'income'  => round($s['income'], 2),
            'expense' => round($s['expense'], 2),
        ];
    }
    return $series;
}

function fin_spend_by_category(string $start, string $end): array
{
    $stmt = db()->prepare(
        "SELECT c.name, COALESCE(SUM(t.amount), 0) AS total
         FROM transactions t JOIN categories c ON c.id = t.category_id
         WHERE c.type = 'expense' AND t.date BETWEEN ? AND ?
         GROUP BY c.id, c.name
         ORDER BY total DESC"
    );
    $stmt->execute([$start, $end]);
    return $stmt->fetchAll();
}

function fin_pick(array $choices): string
{
    return $choices[array_rand($choices)];
}

function fin_insights(): array
{
    [$start, $end] = fin_month_range(date('Y-m'));
    $s       = fin_summary($start, $end);
    $income  = $s['income'];
    $expense = $s['expense'];
    $net     = $s['net'];

    $lines = [];

    if ($income <= 0 && $expense <= 0) {
        $lines[] = "Nothing logged this month yet — add a transaction or two and I'll have something real to say.";
        return $lines;
    }

    if ($income > 0) {
        $rate = $income > 0 ? $net / $income * 100 : 0;
        if ($net >= 0 && $rate >= 50) {
            $lines[] = fin_pick([
                'Okay, flexing — you kept ' . fin_money($net) . ' of this month\'s income. Solid.',
                'Nice. ' . fin_money($net) . ' saved — more than half of what came in. Whatever you\'re doing, keep doing it.',
            ]);
        } elseif ($net >= 0) {
            $lines[] = fin_pick([
                'You came out ' . fin_money($net) . ' ahead this month (about ' . number_format($rate, 0) . '% of income kept). Not bad at all.',
                'Net positive: +' . fin_money($net) . '. That\'s a keeper.',
            ]);
        } else {
            $lines[] = fin_pick([
                'Heads up — you spent ' . fin_money(abs($net)) . ' more than you earned this month. Small cutbacks beat big regrets.',
                'The month finished ' . fin_money(abs($net)) . ' in the red. Check the biggest category below — that\'s where it went.',
            ]);
        }
    } elseif ($expense > 0) {
        $lines[] = 'No income logged yet, but you\'ve spent ' . fin_money($expense) . '. Make sure some cash is coming in too.';
    }

    $byCat = fin_spend_by_category($start, $end);
    if ($expense > 0 && $byCat) {
        $top = $byCat[0];
        $pct = $expense > 0 ? (float) $top['total'] / $expense * 100 : 0;
        $lines[] = fin_pick([
            $top['name'] . ' ate ' . fin_money($top['total']) . ' — about ' . number_format($pct, 0) . '% of your spending. Call it out or cut it down.',
            fin_money($top['total']) . ' went to ' . $top['name'] . ' (' . number_format($pct, 0) . '% of the month). If it\'s not essential, there\'s your budget.',
        ]);
    }

    $prevDt = new DateTime('first day of last month');
    $prevExpense = fin_summary($prevDt->format('Y-m-01'), (clone $prevDt)->modify('last day of this month')->format('Y-m-d'))['expense'];
    if ($prevExpense > 0) {
        $deltaPct = ($expense - $prevExpense) / $prevExpense * 100;
        if ($deltaPct >= 5) {
            $lines[] = 'Spending is up ' . number_format($deltaPct, 0) . '% vs last month (' . fin_money($prevExpense) . ' to ' . fin_money($expense) . ').';
        } elseif ($deltaPct <= -5) {
            $lines[] = 'Spending dropped ' . number_format(abs($deltaPct), 0) . '% vs last month. Nice trim (' . fin_money($prevExpense) . ' to ' . fin_money($expense) . ').';
        }
    }

    $today = new DateTime();
    $day = (int) $today->format('j');
    if ($expense > 0 && $day >= 3) {
        $projected = $expense / $day * (int) $today->format('t');
        $lines[] = fin_pick([
            'At this pace you\'re heading toward ~' . fin_money($projected) . ' in expenses by month-end (' . $day . ' day' . ($day > 1 ? 's' : '') . ' in).',
            'Burn rate check: ' . fin_money($expense) . ' over ' . $day . ' day' . ($day > 1 ? 's' : '') . ' projects to ~' . fin_money($projected) . ' by month-end.',
        ]);
    }

    $over = [];
    $rollTotal = 0.0;
    foreach (fin_budget_spend($start, $end) as $b) {
        if ($b['spent'] > $b['available']) {
            $over[] = $b['name'];
        }
        $rollTotal += (float) $b['rollover'];
    }
    if ($over) {
        $lines[] = 'Over budget on: ' . implode(', ', $over) . '. Maybe not every treat needs to exist.';
    } elseif ($rollTotal > 0) {
        $lines[] = 'You\'ve got ' . fin_money($rollTotal) . ' in rolled-over savings parked in your budgets. Spend it guilt-free or let it stack.';
    }

    $stmt = db()->prepare('SELECT COALESCE(SUM(amount), 0) FROM recurring WHERE is_active = 1 AND next_date BETWEEN ? AND ?');
    $stmt->execute([date('Y-m-d'), (new DateTime('+30 days'))->format('Y-m-d')]);
    $upcoming = (float) $stmt->fetchColumn();
    if ($upcoming > 0) {
        $lines[] = 'About ' . fin_money($upcoming) . ' in scheduled bills lands in the next 30 days. Keep a little headroom for that.';
    }

    return $lines;
}

function fin_recurring_due(): array
{
    return db()->query('SELECT * FROM recurring WHERE is_active = 1 AND next_date <= CURDATE() ORDER BY next_date')->fetchAll();
}

function fin_next_date(string $date, string $frequency): string
{
    $dt = new DateTime($date);
    if ($frequency === 'weekly') {
        $dt->modify('+7 days');
    } elseif ($frequency === 'yearly') {
        $dt->modify('+1 year');
    } else {
        $firstNext = new DateTime($dt->format('Y-m-01'));
        $firstNext->modify('+1 month');
        $lastDay = (int) (clone $firstNext)->modify('last day of this month')->format('d');
        $day = (int) $dt->format('d');
        $dt->setDate((int) $firstNext->format('Y'), (int) $firstNext->format('m'), min($day, $lastDay));
    }
    return $dt->format('Y-m-d');
}

function fin_process_recurring(): int
{
    $inserted = 0;
    foreach (fin_recurring_due() as $r) {
        $next = $r['next_date'];
        $guard = 0;
        while ($next <= date('Y-m-d') && $guard < 36) {
            db()->prepare('INSERT INTO transactions (category_id, account_id, amount, date, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$r['category_id'], $r['account_id'], $r['amount'], $next, $r['note']]);
            $inserted++;
            $next = fin_next_date($next, $r['frequency']);
            $guard++;
        }
        db()->prepare('UPDATE recurring SET next_date = ? WHERE id = ?')->execute([$next, $r['id']]);
    }
    return $inserted;
}

function fin_upload_receipt(array $file): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed with error code ' . $file['error']);
    }

    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new RuntimeException('Receipt must be 5MB or smaller.');
    }

    $ext = null;
    if (($file['type'] ?? '') === 'application/pdf') {
        $ext = 'pdf';
    } else {
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            throw new RuntimeException('File is not a valid image or PDF.');
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $ext = $allowed[$info['mime']] ?? null;
    }
    if ($ext === null) {
        throw new RuntimeException('Only JPG, PNG, GIF, WebP, and PDF receipts are allowed.');
    }

    $dir = UPLOAD_DIR . '/receipts';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = uniqid('rec_', true) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Failed to save the receipt.');
    }
    return 'receipts/' . $name;
}

function fin_remove_receipt(?string $path): void
{
    if ($path) {
        $full = UPLOAD_DIR . '/' . ltrim(str_replace('\\', '/', (string) $path), '/');
        if (is_file($full)) {
            unlink($full);
        }
    }
}