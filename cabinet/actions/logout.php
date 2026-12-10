<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
if (request_method() !== 'POST') redirect('/');
$current = current_user($pdo);
if ($current) {
    audit($pdo, $current, 'auth.logout', 'Выход из кабинета');
}
logout_user();
redirect('/?page=login');
