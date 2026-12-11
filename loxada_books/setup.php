<?php
require __DIR__.'/config.php';
try {
    $count = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        echo 'Database is ready. No accounts exist yet. Open <a href="index.php?page=register">Create account</a>; the first account will automatically become the administrator.';
    } else {
        echo 'Account setup is not needed. The first registered account is the administrator. <a href="index.php?page=login">Go to login</a>.';
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Setup check failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
