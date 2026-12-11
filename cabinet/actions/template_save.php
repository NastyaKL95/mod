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

$saveVariantBg = static function (array $file, string $variantId) use ($docId, $dir): ?string {
    $info = @getimagesize((string)$file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
        return 'Фон должен быть картинкой PNG или JPG';
    }
    foreach (['png', 'jpg'] as $ext) {
        @unlink($dir . '/' . $docId . '__' . $variantId . '_bg.' . $ext);
    }
    $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
    return move_uploaded_file((string)$file['tmp_name'], $dir . '/' . $docId . '__' . $variantId . '_bg.' . $ext) ? null : 'Не удалось сохранить фон';
};

if ($op === 'variant_add') {
    $title = trim((string)post('title'));
    if ($title === '') {
        flash_set('danger', 'Укажите название варианта, например «Бланк 2027 года»');
        redirect($back);
    }
    $file = $_FILES['template'] ?? [];
    if ($err = $uploadError($file)) {
        flash_set('danger', $err);
        redirect($back);
    }
    $name = (string)$file['name'];
    if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'docx') {
        flash_set('danger', 'Нужен файл Word в формате .docx');
        redirect($back);
    }
    try {
        $found = docx_template_placeholders((string)$file['tmp_name']);
    } catch (Throwable $e) {
        flash_set('danger', 'Файл не похож на документ Word: ' . $e->getMessage());
        redirect($back);
    }
    $variantId = 'var_' . bin2hex(random_bytes(8));
    if (!move_uploaded_file((string)$file['tmp_name'], variant_template_path($docId, $variantId))) {
        flash_set('danger', 'Не удалось сохранить файл в ' . $dir);
        redirect($back);
    }
    $bgNote = '';
    $bgFile = $_FILES['background'] ?? [];
    if ((int)($bgFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $bgErr = $uploadError($bgFile) ?? $saveVariantBg($bgFile, $variantId);
        $bgNote = $bgErr ? ' Фон не сохранён: ' . $bgErr . '.' : ' Фон варианта загружен.';
    }
    $pdo->prepare('INSERT INTO doc_variants (id, doc_id, title, original_name, uploaded_by, uploaded_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$variantId, $docId, mb_substr($title, 0, 255), mb_substr($name, 0, 255), $user['id'], date('Y-m-d H:i:s')]);
    audit($pdo, $user, 'template.variant', $docs[$docId]['title'] . ': добавлен вариант «' . $title . '» (файл «' . $name . '»)', null, $docId);
    $unknown = array_values(array_diff($found, known_placeholders()));
    flash_set($unknown ? 'warn' : 'ok', 'Вариант «' . $title . '» добавлен. Найдено меток: ' . count($found) . '.' . $bgNote
        . ($unknown ? ' Неизвестные метки (будут пустыми): ' . implode(', ', array_map(static function ($k) { return '${' . $k . '}'; }, $unknown)) : ''));
    redirect($back);
}

if (in_array($op, ['variant_delete', 'variant_bg', 'variant_bg_delete'], true)) {
    $variantId = (string)post('variant_id');
    $stmt = $pdo->prepare('SELECT * FROM doc_variants WHERE id = ? AND doc_id = ?');
    $stmt->execute([$variantId, $docId]);
    $variant = $stmt->fetch();
    if (!$variant || !valid_variant_id($variantId)) {
        flash_set('danger', 'Вариант не найден');
        redirect($back);
    }
    if ($op === 'variant_delete') {
        @unlink(variant_template_path($docId, $variantId));
        foreach (['png', 'jpg'] as $ext) {
            @unlink($dir . '/' . $docId . '__' . $variantId . '_bg.' . $ext);
        }
        $pdo->prepare('DELETE FROM doc_variants WHERE id = ?')->execute([$variantId]);
        audit($pdo, $user, 'template.variant', $docs[$docId]['title'] . ': удалён вариант «' . $variant['title'] . '»', null, $docId);
        flash_set('ok', 'Вариант «' . $variant['title'] . '» удалён');
        redirect($back);
    }
    if ($op === 'variant_bg') {
        $bgFile = $_FILES['background'] ?? [];
        $bgErr = $uploadError($bgFile) ?? $saveVariantBg($bgFile, $variantId);
        if ($bgErr) {
            flash_set('danger', $bgErr);
            redirect($back);
        }
        audit($pdo, $user, 'template.variant', $docs[$docId]['title'] . ': загружен фон варианта «' . $variant['title'] . '»', null, $docId);
        flash_set('ok', 'Фон варианта «' . $variant['title'] . '» загружен');
        redirect($back);
    }
    foreach (['png', 'jpg'] as $ext) {
        @unlink($dir . '/' . $docId . '__' . $variantId . '_bg.' . $ext);
    }
    audit($pdo, $user, 'template.variant', $docs[$docId]['title'] . ': удалён фон варианта «' . $variant['title'] . '»', null, $docId);
    flash_set('ok', 'Фон варианта удалён — будет использоваться основной фон');
    redirect($back);
}

redirect($back);
