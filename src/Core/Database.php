<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $lastError = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = (string) Config::get('db.host', '127.0.0.1');
        $port = (int) Config::get('db.port', 3306);
        $database = (string) Config::get('db.database', '');
        $charset = (string) Config::get('db.charset', 'utf8mb4');
        $username = (string) Config::get('db.username', '');
        $password = (string) Config::get('db.password', '');

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            $port,
            $database,
            $charset
        );

        try {
            self::$pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            self::$lastError = null;
            return self::$pdo;
        } catch (PDOException $e) {
            self::$lastError = $e->getMessage();
            throw $e;
        }
    }

    /**
     * Non-throwing connection check useful for optional DB features (e.g. shared themes
     * or DB translation overrides) when the clean DB is not configured yet.
     */
    public static function tryConnection(): ?PDO
    {
        try {
            return self::connection();
        } catch (Throwable $e) {
            self::$lastError = $e->getMessage();
            return null;
        }
    }

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    /**
     * @param array<string|int, mixed> $params
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * @param array<string|int, mixed> $params
     * @return array<string, mixed>|null
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string|int, mixed> $params
     * @return list<array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
