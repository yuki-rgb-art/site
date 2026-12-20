<?php

class DbException extends RuntimeException {}

function ensure_pdo_mysql(): void
{
    if (extension_loaded('pdo_mysql')) {
        return;
    }
    $dlOk = function_exists('dl') && in_array(PHP_SAPI, ['cli', 'cli-server'], true);
    if ($dlOk) {
        $win = PHP_OS_FAMILY === 'Windows';
        foreach (['pdo', 'mysqlnd', 'pdo_mysql'] as $ext) {
            if (!extension_loaded($ext)) {
                @dl($win ? "php_$ext.dll" : "$ext.so");
            }
        }
    }
    if (!extension_loaded('pdo_mysql')) {
        throw new DbException(
            'В PHP не включён драйвер MySQL (pdo_mysql). ' .
                'В OpenServer и XAMPP он включён по умолчанию — запускайте сайт через них ' .
                '(OpenServer: в настройках выберите PHP 8.3).',
        );
    }
}

function db_connect(bool $withDb = true, bool $autoCreate = true): PDO
{
    ensure_pdo_mysql();
    $c = (require __DIR__ . '/config.php')['db'];
    $dsn = "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4" . ($withDb ? ";dbname={$c['name']}" : '');
    try {
        $p = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $p->exec("SET time_zone='" . date('P') . "'");
        return $p;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $code = (int) $e->getCode();
        if ($code === 1049 && $withDb && $autoCreate) {
            try {
                db_connect(false)->exec(
                    "CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
                );
            } catch (PDOException $e2) {
                error_log($e2->getMessage());
                throw new DbException(
                    "Базы «{$c['name']}» нет, и у пользователя «{$c['user']}» нет прав её создать. Создайте базу вручную (phpMyAdmin) и укажите её в config/config.php.",
                );
            }
            return db_connect(true, false);
        }
        if ($code === 1045) {
            throw new DbException('MySQL отклонил логин или пароль. Проверьте user и pass в config/config.php.');
        }
        throw new DbException(
            "Не удаётся подключиться к MySQL ({$c['host']}:{$c['port']}). Запустите MySQL и проверьте config/config.php.",
        );
    }
}

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $pdo = db_connect();
        require_once __DIR__ . '/../database/installer.php';
        ensure_schema($pdo);
        migrate($pdo);
        expire_unpaid($pdo);
    }
    return $pdo;
}
