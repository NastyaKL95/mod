<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user)) {
    redirect('/');
}
$path = __DIR__ . '/../docs/Инструкция_руководителю_курса.docx';
if (!is_file($path)) {
    flash_set('danger', 'Файл инструкции не найден на сервере');
    redirect('/');
}
$binary = (string)file_get_contents($path);
send_docx($binary, 'Инструкция_руководителю_курса.docx');
