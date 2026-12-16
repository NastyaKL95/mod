<?php
declare(strict_types=1);

/** Путь к LibreOffice (soffice) или null, если конвертация в PDF недоступна. */
function soffice_path(): ?string
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    global $config;
    $cached = null;
    if (!function_exists('proc_open')) {
        return null;
    }
    $candidates = [];
    if (!empty($config['soffice_path'])) {
        $candidates[] = (string)$config['soffice_path'];
    }
    if (DIRECTORY_SEPARATOR === '\\') {
        foreach (['ProgramFiles', 'ProgramFiles(x86)', 'ProgramW6432'] as $env) {
            $base = getenv($env);
            if ($base) {
                $candidates[] = $base . '\\LibreOffice\\program\\soffice.exe';
            }
        }
        $candidates[] = 'C:\\Program Files\\LibreOffice\\program\\soffice.exe';
        $candidates[] = 'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe';
    } else {
        foreach (explode(PATH_SEPARATOR, (string)getenv('PATH') ?: '/usr/bin:/usr/local/bin') as $dir) {
            foreach (['soffice', 'libreoffice'] as $bin) {
                $candidates[] = rtrim($dir, '/') . '/' . $bin;
            }
        }
        $candidates[] = '/usr/bin/soffice';
        $candidates[] = '/usr/lib/libreoffice/program/soffice';
        $candidates[] = '/opt/libreoffice/program/soffice';
        $candidates[] = '/Applications/LibreOffice.app/Contents/MacOS/soffice';
    }
    foreach ($candidates as $path) {
        if ($path !== '' && @is_file($path) && (DIRECTORY_SEPARATOR === '\\' || @is_executable($path))) {
            $cached = $path;
            break;
        }
    }
    return $cached;
}

function pdf_available(): bool
{
    return soffice_path() !== null;
}

/** Конвертирует DOCX в PDF через LibreOffice. */
function docx_to_pdf(string $docx): string
{
    $soffice = soffice_path();
    if ($soffice === null) {
        throw new RuntimeException('LibreOffice не найден на сервере — PDF недоступен, скачайте документ Word');
    }
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cabinet_pdf_' . bin2hex(random_bytes(6));
    if (!@mkdir($dir, 0700, true)) {
        throw new RuntimeException('Не удалось создать временную папку для PDF');
    }
    $src = $dir . DIRECTORY_SEPARATOR . 'document.docx';
    file_put_contents($src, $docx);
    $profile = 'file:///' . ltrim(str_replace('\\', '/', $dir . DIRECTORY_SEPARATOR . 'profile'), '/');
    $cmd = escapeshellarg($soffice) . ' -env:UserInstallation=' . escapeshellarg($profile)
        . ' --headless --norestore --convert-to pdf --outdir ' . escapeshellarg($dir) . ' ' . escapeshellarg($src);
    $env = null;
    if (DIRECTORY_SEPARATOR !== '\\') {
        $env = ['HOME' => $dir, 'PATH' => (string)getenv('PATH') ?: '/usr/bin:/bin'];
    }
    $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir, $env);
    if (!is_resource($proc)) {
        pdf_cleanup($dir);
        throw new RuntimeException('Не удалось запустить LibreOffice');
    }
    $deadline = time() + 90;
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $log = '';
    while (true) {
        $status = proc_get_status($proc);
        $log .= (string)stream_get_contents($pipes[1]) . (string)stream_get_contents($pipes[2]);
        if (!$status['running']) {
            break;
        }
        if (time() > $deadline) {
            proc_terminate($proc);
            break;
        }
        usleep(100000);
    }
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    $pdfPath = $dir . DIRECTORY_SEPARATOR . 'document.pdf';
    $pdf = is_file($pdfPath) ? (string)file_get_contents($pdfPath) : '';
    pdf_cleanup($dir);
    if ($pdf === '') {
        throw new RuntimeException('LibreOffice не смог сделать PDF' . ($log !== '' ? ': ' . mb_substr(trim($log), 0, 300) : ''));
    }
    return $pdf;
}

function pdf_cleanup(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($dir);
}

/** Конвертирует HTML в PDF через LibreOffice. */
function html_to_pdf(string $html): string
{
    $soffice = soffice_path();
    if ($soffice === null) {
        throw new RuntimeException('LibreOffice не найден на сервере — PDF недоступен');
    }
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cabinet_pdf_' . bin2hex(random_bytes(6));
    if (!@mkdir($dir, 0700, true)) {
        throw new RuntimeException('Не удалось создать временную папку для PDF');
    }
    $src = $dir . DIRECTORY_SEPARATOR . 'document.html';
    file_put_contents($src, $html);
    $profile = 'file:///' . ltrim(str_replace('\\', '/', $dir . DIRECTORY_SEPARATOR . 'profile'), '/');
    $cmd = escapeshellarg($soffice) . ' -env:UserInstallation=' . escapeshellarg($profile)
        . ' --headless --norestore --convert-to pdf --outdir ' . escapeshellarg($dir) . ' ' . escapeshellarg($src);
    $env = null;
    if (DIRECTORY_SEPARATOR !== '\\') {
        $env = ['HOME' => $dir, 'PATH' => (string)getenv('PATH') ?: '/usr/bin:/bin'];
    }
    $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir, $env);
    if (!is_resource($proc)) {
        pdf_cleanup($dir);
        throw new RuntimeException('Не удалось запустить LibreOffice');
    }
    $deadline = time() + 90;
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $log = '';
    while (true) {
        $status = proc_get_status($proc);
        $log .= (string)stream_get_contents($pipes[1]) . (string)stream_get_contents($pipes[2]);
        if (!$status['running']) {
            break;
        }
        if (time() > $deadline) {
            proc_terminate($proc);
            break;
        }
        usleep(100000);
    }
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    $pdfPath = $dir . DIRECTORY_SEPARATOR . 'document.pdf';
    $pdf = is_file($pdfPath) ? (string)file_get_contents($pdfPath) : '';
    pdf_cleanup($dir);
    if ($pdf === '') {
        throw new RuntimeException('LibreOffice не смог сделать PDF' . ($log !== '' ? ': ' . mb_substr(trim($log), 0, 300) : ''));
    }
    return $pdf;
}

/** Отдаёт PDF для просмотра в браузере (inline). */
function send_pdf(string $pdf, string $filename): void
{
    header('Content-Type: application/pdf');
    header("Content-Disposition: inline; filename=\"document.pdf\"; filename*=UTF-8''" . rawurlencode($filename));
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}

/** Отдаёт PDF как вложение для скачивания. */
function send_pdf_download(string $pdf, string $filename): void
{
    header('Content-Type: application/pdf');
    header("Content-Disposition: attachment; filename=\"plan.pdf\"; filename*=UTF-8''" . rawurlencode($filename));
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}

/** Отдаёт документ в нужном формате: ?format=pdf — PDF в браузере, иначе Word. */
function send_document(string $docx, string $basename): void
{
    if (($_GET['format'] ?? '') === 'pdf') {
        send_pdf(docx_to_pdf($docx), $basename . '.pdf');
    }
    send_docx($docx, $basename . '.docx');
}
