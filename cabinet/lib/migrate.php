<?php
declare(strict_types=1);

const SCHEMA_VERSION = '2';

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
        ],
        'courses' => [
            'utp_id' => 'VARCHAR(40) NULL',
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
    $pdo->exec("ALTER TABLE courses MODIFY utp_title VARCHAR(500) NOT NULL DEFAULT ''");

    $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)')->execute(['schema_version', SCHEMA_VERSION]);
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
