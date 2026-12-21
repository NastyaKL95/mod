<?php
declare(strict_types=1);

require_once __DIR__ . '/dicts.php';
require_once __DIR__ . '/signers.php';
require_once __DIR__ . '/edu_orgs.php';

const SCHEMA_VERSION = '19';

function apply_schema(PDO $pdo): void
{
    $schema = (string)file_get_contents(__DIR__ . '/../sql/schema.sql');
    $schema = preg_replace('/^CREATE DATABASE.*?;\s*/mi', '', $schema);
    $schema = preg_replace('/^USE\s+\w+\s*;\s*/mi', '', $schema);
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
        $pdo->exec($statement);
    }

    $columns = [
        'programs' => [
            'short_title' => 'VARCHAR(255) NULL',
            'description' => 'TEXT NULL',
            'annotation' => 'TEXT NULL',
            'qualification' => 'VARCHAR(255) NULL',
        ],
        'courses' => [
            'utp_id' => 'VARCHAR(40) NULL',
            'moodle_course_id' => 'INT NULL',
            'schedule_check_reason' => 'VARCHAR(500) NULL',
        ],
        'course_groups' => [
            'moodle_group_id' => 'INT NULL',
        ],
        'applications' => [
            'registration_number' => 'VARCHAR(64) NULL',
            'issued_at' => 'DATETIME NULL',
            'issued_by' => 'VARCHAR(40) NULL',
            'moodle_state' => "VARCHAR(16) NOT NULL DEFAULT ''",
            'moodle_group_id' => 'INT NULL',
            'moodle_synced_at' => 'DATETIME NULL',
            'moodle_error' => 'VARCHAR(500) NULL',
            'moodle_completed_at' => 'DATETIME NULL',
            'moodle_grade' => 'VARCHAR(64) NULL',
        ],
        'schedule_items' => [
            'room' => 'VARCHAR(100) NULL',
            'course_session_id' => 'VARCHAR(40) NULL',
        ],
        'users' => [
            'notify_email' => 'TINYINT NOT NULL DEFAULT 1',
            'district' => 'VARCHAR(255) NULL',
            'moodle_user_id' => 'INT NULL',
        ],
        'edu_orgs' => [
            'inn' => "VARCHAR(12) NOT NULL DEFAULT ''",
            'ogrn' => "VARCHAR(15) NOT NULL DEFAULT ''",
            'kpp' => "VARCHAR(9) NOT NULL DEFAULT ''",
            'full_name' => "VARCHAR(1000) NOT NULL DEFAULT ''",
            'sg_status' => "VARCHAR(40) NOT NULL DEFAULT ''",
            'old_names' => 'TEXT NULL',
            'seen_at' => 'DATETIME NULL',
            'missing_since' => 'DATE NULL',
            'details_at' => 'DATETIME NULL',
            'address' => "VARCHAR(500) NOT NULL DEFAULT ''",
        ],
    ];
    $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    foreach ($columns as $table => $defs) {
        foreach ($defs as $column => $definition) {
            $check->execute([$table, $column]);
            if (!(int)$check->fetchColumn()) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        }
    }
    $idx = $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'edu_orgs' AND INDEX_NAME = 'idx_edu_orgs_inn'")->fetchColumn();
    if (!(int)$idx) {
        $pdo->exec('ALTER TABLE edu_orgs ADD KEY idx_edu_orgs_inn (inn)');
    }
    $pdo->exec("ALTER TABLE courses MODIFY utp_title VARCHAR(500) NOT NULL DEFAULT ''");
    $pdo->exec("ALTER TABLE users MODIFY role ENUM('listener','manager','printer','teacher','supervisor','admin') NOT NULL DEFAULT 'listener'");
    $pdo->exec("INSERT IGNORE INTO user_roles (user_id, role) SELECT id, role FROM users WHERE role IN ('admin','supervisor','printer')");
    seed_staff_accounts($pdo);
    $pdo->exec("UPDATE users u SET district = (SELECT JSON_UNQUOTE(JSON_EXTRACT(a.statement_data, '$.district')) FROM applications a
        WHERE a.user_id = u.id AND a.statement_data IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(a.statement_data, '$.district')) <> ''
        ORDER BY a.created_at DESC LIMIT 1) WHERE u.district IS NULL OR u.district = ''");
    seed_dicts($pdo);
    edu_orgs_seed_sample($pdo);
    require_once __DIR__ . '/sessions.php';
    sessions_backfill($pdo);
    $demo = $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'admin@iro.demo'")->fetchColumn();
    if ((int)$demo) {
        $pdo->exec("INSERT IGNORE INTO app_meta (k, v) VALUES ('demo_data', '1')");
    }

    $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)')->execute(['schema_version', SCHEMA_VERSION]);
}

/** В уже установленной демо-базе добавляет учётные записи администратора и управляющего. */
function seed_staff_accounts(PDO $pdo): void
{
    $has = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
    $has->execute(['manager@iro.demo']);
    if (!(int)$has->fetchColumn()) {
        return;
    }
    $insert = $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,email_verified) VALUES (?,?,?,?,?,1)');
    foreach (demo_accounts() as $account) {
        if (!in_array($account['role'], ['admin', 'supervisor'], true)) {
            continue;
        }
        $has->execute([$account['email']]);
        if (!(int)$has->fetchColumn()) {
            $newId = new_id('usr_');
            $insert->execute([$newId, $account['email'], hash_password($account['password']), $account['full_name'], $account['role']]);
            $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role) VALUES (?, ?)')->execute([$newId, $account['role']]);
        }
    }
}

/** Создаёт базу из конфига, если её нет, обновляет схему и возвращает подключение к ней. */
function install_database(array $db): PDO
{
    $server = db_connect_server($db);
    $server->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', $db['name']) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = db_connect($db);
    apply_schema($pdo);
    return $pdo;
}

/** В базе тестовые данные из seed.php — тогда на странице входа есть кнопки демо-доступа. */
function demo_data_loaded(PDO $pdo): bool
{
    try {
        return $pdo->query("SELECT v FROM app_meta WHERE k = 'demo_data'")->fetchColumn() === '1';
    } catch (PDOException $e) {
        return false;
    }
}

function ensure_schema(PDO $pdo): void
{
    try {
        $version = $pdo->query("SELECT v FROM app_meta WHERE k = 'schema_version'")->fetchColumn();
    } catch (PDOException $e) {
        $version = false;
    }
    if ($version !== SCHEMA_VERSION) {
        apply_schema($pdo);
    }
}
