<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

if (($_POST['action'] ?? '') === 'login') {
    if (!validate_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid request.');
        redirect('/login.php');
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        set_flash('error', 'Username and password are required.');
        redirect('/login.php');
    }

    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :u');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        set_flash('error', 'Invalid credentials.');
        redirect('/login.php');
    }

    $_SESSION['user_id'] = (int)$user['id'];
    redirect('/dashboard.php');
}

http_response_code(405);
header('Content-Type: text/plain');
echo 'Method Not Allowed';