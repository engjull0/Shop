<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc !== 2 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/promote-admin.php account@example.test\n");
    exit(2);
}

require dirname(__DIR__) . '/config.php';

$statement = $pdo->prepare('UPDATE users SET role = \'admin\' WHERE email = ?');
$statement->execute([$argv[1]]);

$statement = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$statement->execute([$argv[1]]);
if (!$statement->fetchColumn()) {
    fwrite(STDERR, "No account found for that email address.\n");
    exit(1);
}

fwrite(STDOUT, "Administrator access granted to {$argv[1]}.\n");
