<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

/**
 * Idempotent SQL Migration Runner with InfinityFree Soft Execution-Time Guard.
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsDir,
        private readonly int $maxSecondsGuard = 18
    ) {
    }

    public function ensureTrackingTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(120) NOT NULL PRIMARY KEY,
                checksum CHAR(64) NOT NULL,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @return list<array{version: string, applied: bool, applied_at: string|null, checksum: string}>
     */
    public function status(): array
    {
        $this->ensureTrackingTable();
        $applied = $this->appliedVersions();
        $files = $this->discoverFiles();

        $rows = [];
        foreach ($files as $file) {
            $version = basename($file, '.sql');
            $rows[] = [
                'version' => $version,
                'applied' => isset($applied[$version]),
                'applied_at' => $applied[$version]['applied_at'] ?? null,
                'checksum' => hash_file('sha256', $file) ?: '',
            ];
        }
        return $rows;
    }

    /**
     * @return array{applied: list<string>, skipped: list<string>, logs: list<string>, stopped_early: bool}
     */
    public function runPending(): array
    {
        $this->ensureTrackingTable();
        $appliedMap = $this->appliedVersions();
        $files = $this->discoverFiles();

        $startedAt = microtime(true);
        $applied = [];
        $skipped = [];
        $logs = [];
        $stoppedEarly = false;

        foreach ($files as $file) {
            $version = basename($file, '.sql');
            if (isset($appliedMap[$version])) {
                $skipped[] = $version;
                $logs[] = '[SKIP] ' . $version . ' (already applied)';
                continue;
            }

            if ($this->maxSecondsGuard > 0 && (microtime(true) - $startedAt) >= $this->maxSecondsGuard) {
                $stoppedEarly = true;
                $logs[] = '[PAUSE] Execution guard reached before ' . $version;
                break;
            }

            $sql = file_get_contents($file);
            if (!is_string($sql)) {
                throw new RuntimeException('Unable to read migration file: ' . $file);
            }

            $statements = self::splitSqlStatements($sql);
            foreach ($statements as $statement) {
                $this->executeCompatibleStatement($statement);
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO schema_migrations (version, checksum) VALUES (:version, :checksum)'
            );
            $insert->execute([
                ':version' => $version,
                ':checksum' => hash('sha256', $sql),
            ]);

            $applied[] = $version;
            $logs[] = sprintf('[OK] Applied %s (%d statements)', $version, count($statements));
        }

        if ($applied === [] && !$stoppedEarly) {
            $logs[] = '[OK] Database schema is already up to date.';
        }

        return [
            'applied' => $applied,
            'skipped' => $skipped,
            'logs' => $logs,
            'stopped_early' => $stoppedEarly,
        ];
    }

    /**
     * Execute a migration SQL statement while transparently supporting
     * `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` on both MariaDB and MySQL 8.0+.
     */
    private function executeCompatibleStatement(string $statement): void
    {
        if (!preg_match('/^\s*ALTER\s+TABLE\s+`?([a-zA-Z0-9_]+)`?\s+(.*)$/is', $statement, $m)
            || stripos($statement, 'ADD COLUMN IF NOT EXISTS') === false) {
            $this->pdo->exec($statement);
            return;
        }

        $table = $m[1];
        $body = trim($m[2]);

        $colStmt = $this->pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl'
        );
        $colStmt->execute([':tbl' => $table]);
        $existing = array_flip(array_map('strtolower', array_map('strval', $colStmt->fetchAll(PDO::FETCH_COLUMN))));

        // Split top-level comma-separated clauses cleanly
        $clauses = preg_split('/,\s*(?=ADD\s+COLUMN\s+IF\s+NOT\s+EXISTS\b)/i', $body) ?: [$body];
        $pending = [];
        foreach ($clauses as $clause) {
            $trimmed = trim($clause, " \t\n\r,");
            if (preg_match('/^ADD\s+COLUMN\s+IF\s+NOT\s+EXISTS\s+`?([a-zA-Z0-9_]+)`?\s+(.*)$/is', $trimmed, $cm)) {
                $colName = strtolower($cm[1]);
                if (!isset($existing[$colName])) {
                    $pending[] = 'ADD COLUMN `' . $cm[1] . '` ' . trim($cm[2]);
                    $existing[$colName] = true;
                }
            } elseif ($trimmed !== '') {
                $pending[] = $trimmed;
            }
        }

        if ($pending !== []) {
            $this->pdo->exec('ALTER TABLE `' . $table . '` ' . implode(', ', $pending));
        }
    }

    /**
     * Split a SQL migration script into individual executable statements while
     * safely ignoring line/block comments and semicolons inside quoted literals.
     *
     * @return list<string>
     */
    public static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $length) ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                    $buffer .= $ch;
                }
                continue;
            }

            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '-' && $next === '-') {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($ch === '#') {
                    $inLineComment = true;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                $escaped = $i > 0 && $sql[$i - 1] === '\\';
                if (!$escaped) {
                    $inSingle = !$inSingle;
                }
            } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                $escaped = $i > 0 && $sql[$i - 1] === '\\';
                if (!$escaped) {
                    $inDouble = !$inDouble;
                }
            } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
            }

            if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $ch;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }

    /**
     * @return list<string>
     */
    private function discoverFiles(): array
    {
        if (!is_dir($this->migrationsDir)) {
            return [];
        }
        $files = glob(rtrim($this->migrationsDir, '/') . '/*.sql');
        if (!is_array($files)) {
            return [];
        }
        sort($files, SORT_NATURAL);
        return $files;
    }

    /**
     * @return array<string, array{version: string, checksum: string, applied_at: string}>
     */
    private function appliedVersions(): array
    {
        $rows = $this->pdo->query('SELECT version, checksum, applied_at FROM schema_migrations')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['version']] = [
                'version' => (string) $row['version'],
                'checksum' => (string) $row['checksum'],
                'applied_at' => (string) $row['applied_at'],
            ];
        }
        return $map;
    }
}
