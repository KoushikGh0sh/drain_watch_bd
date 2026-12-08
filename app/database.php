<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');

function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Copy app/config.example.php to app/config.php and configure MySQL.');
        }
        $config = require $file;
        $pdo = new PDO(
            "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
            $config['user'],
            $config['password'],
            [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec("SET time_zone = '+06:00'");
    }
    return $pdo;
}

function query(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function responder_accounts(): array
{
    return query("SELECT user_id, full_name, email FROM user_account WHERE role = 'Responder' ORDER BY full_name")->fetchAll();
}

function transaction(callable $work): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $work();
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
