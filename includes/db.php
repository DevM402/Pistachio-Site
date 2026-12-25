<?php
/**
 * db.php — لایه دیتابیس با PDO و کوئری‌های آماده (Prepared Statements)
 * PDO database layer — prepared statements only.
 */

declare(strict_types=1);

/** نام جدول با پیشوند / table name with prefix */
function T(string $table): string
{
    return DB_PREFIX . $table;
}

/** اتصال PDO یگانه / singleton PDO */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    global $PS_CONFIG;
    $c = $PS_CONFIG['db'];

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['host'], (int)$c['port'], $c['name'], $c['charset'] ?? 'utf8mb4');

    try {
        $pdo = new PDO($dsn, (string)$c['user'], (string)$c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // prepared statements واقعی
            PDO::ATTR_STRINGIFY_FETCHES  => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(503);
        exit('خطا در اتصال به دیتابیس. لطفاً بعداً تلاش کنید. / Database connection error.');
    }
    return $pdo;
}

/** اجرای کوئری با پارامترها / run prepared query */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** همه ردیف‌ها / fetch all */
function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** یک ردیف / fetch one */
function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** یک مقدار / fetch single value */
function q_val(string $sql, array $params = [], mixed $default = null): mixed
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? $default : $v;
}

/** داخل تراکنش / transaction wrapper */
function db_txn(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
