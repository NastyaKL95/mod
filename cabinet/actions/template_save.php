<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user)) redirect('/');
$back = '/?page=templates';
if (request_method() !== 'POST') redirect($back);

$docId = (string)post('doc_id');
$docs = document_types();
if (!isset($docs[$docId])) {
    flash_set('danger', 'Неизвестный документ');
    redirect($back);
}
$back .= '#doc-' . $docId;
$op = (string)post('op');
$dir = documents_storage_dir();
if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
    flash_set('danger', 'Не удалось создать папку для шаблонов: ' . $dir . '. Проверьте права на запись.');
    redirect($back);
}

$uploadError = static function (array $file): ?string {
    $code = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($code === UPLOAD_ERR_OK) {
        return null;
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return 'Файл слишком большой: сервер принимает не более ' . ini_get('upload_max_filesize') . ' (upload_max_filesize в php.ini)';
    }
    if ($code === UPLOAD_ERR_NO_FILE) {
        return 'Выберите файл';
    }
    return 'Файл не загрузился (код ошибки ' . $code . ')';
};
$record = static function (string $id, string $name) use ($pdo, $user): void {
    $pdo->prepare('REPLACE INTO doc_templates (id, original_name, uploaded_by, uploaded_at) VALUES (?, ?, ?, NOW())')
        ->execute([$id, $name, $user['id']]);
};

if ($op === 'upload') {
    $file = $_FILES['template'] ?? [];
    if ($err = $uploadError($file)) {
        flash_set('danger', $err);
        redirect($back);
    }
    $name = (string)$file['name'];
    if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'docx') {
        flash_set('danger', 'Нужен файл Word в формате .docx (старый формат .doc сохраните в Word как «Документ Word (*.docx)»)');
        redirect($back);
    }
    try {
        $found = docx_template_placeholders($file['tmp_name']);
    } catch (Throwable $e) {
        flash_set('danger', 'Файл не похож на документ Word: ' . $e->getMessage());
        redirect($back);
    }
    if (!move_uploaded_file($file['tmp_name'], uploaded_template_path($docId))) {
        flash_set('danger', 'Не удалось сохранить файл в ' . $dir);
        redirect($back);
    }
    $record($docId, $name);
    audit($pdo, $user, 'template.upload', $docs[$docId]['title'] . ': загружен файл «' . $name . '»', null, $docId);
    $unknown = array_values(array_diff($found, known_placeholders()));
    $message = 'Шаблон «' . $docs[$docId]['title'] . '» загружен. Найдено меток: ' . count($found) . '.';
    if ($unknown) {
        flash_set('warn', $message . ' Неизвестные метки (будут пустыми): ' . implode(', ', array_map(static function ($k) { return '${' . $k . '}'; }, $unknown)));
    } elseif (!$found) {
        flash_set('warn', $message . ' В шаблоне нет ни одной метки ${...} — данные курса подставлены не будут.');
    } else {
        flash_set('ok', $message);
    }
    redirect($back);
}

if ($op === 'reset') {
    @unlink(uploaded_template_path($docId));
    $pdo->prepare('DELETE FROM doc_templates WHERE id = ?')->execute([$docId]);
    audit($pdo, $user, 'template.reset', $docs[$docId]['title'] . ': возвращён стандартный шаблон', null, $docId);
    flash_set('ok', 'Для документа «' . $docs[$docId]['title'] . '» снова используется стандартный шаблон');
    redirect($back);
}

if ($op === 'bg_upload') {
    $file = $_FILES['background'] ?? [];
    if ($err = $uploadError($file)) {
        flash_set('danger', $err);
        redirect($back);
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
        flash_set('danger', 'Фон должен быть картинкой PNG или JPG');
        redirect($back);
    }
    foreach (['png', 'jpg'] as $ext) {
        @unlink($dir . '/' . $docId . '_bg.' . $ext);
    }
    $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $docId . '_bg.' . $ext)) {
        flash_set('danger', 'Не удалось сохранить файл в ' . $dir);
        redirect($back);
    }
    $record($docId . '_bg', (string)$file['name']);
    audit($pdo, $user, 'template.background', $docs[$docId]['title'] . ': загружен фон «' . $file['name'] . '» (' . $info[0] . '×' . $info[1] . ' px)', null, $docId);
    $ratio = $info[0] / max(1, $info[1]);
    $hint = $ratio > 1 ? 'альбомная' : 'книжная';
    flash_set('ok', 'Фон загружен (' . $info[0] . '×' . $info[1] . ' px, ' . $hint . ' ориентация). Он растягивается на всю страницу документа.');
    redirect($back);
}

if ($op === 'bg_delete') {
    foreach (['png', 'jpg'] as $ext) {
        @unlink($dir . '/' . $docId . '_bg.' . $ext);
    }
    $pdo->prepare('DELETE FROM doc_templates WHERE id = ?')->execute([$docId . '_bg']);
    audit($pdo, $user, 'template.background', $docs[$docId]['title'] . ': фон удалён', null, $docId);
    flash_set('ok', 'Фон удалён');
    redirect($back);
}

redirect($back);
