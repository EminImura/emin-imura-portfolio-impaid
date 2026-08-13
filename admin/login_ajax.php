<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Please enter both username and password.']);
    exit;
}

$result = attempt_login($username, $password);

if ($result === 'success') {
    echo json_encode(['success' => true, 'redirect' => BASE_URL . '/admin/index.php']);
} else {
    echo json_encode(['success' => false, 'message' => $result]);
}
