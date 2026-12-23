<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseBackupService
{
    private function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('database_backups.disk', 'local'));
    }

    public function create(): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        if (!in_array($driver, ['mysql', 'sqlite'], true)) {
            throw new RuntimeException("Database backups are not supported for the {$driver} driver.");
        }

        $payload = $driver === 'sqlite'
            ? $this->sqlitePayload($connection)
            : $this->mysqlPayload($connection);
        $payload['format'] = 1;
        $payload['driver'] = $driver;
        $payload['created_at'] = now()->toIso8601String();

        $contents = gzencode(json_encode($payload, JSON_THROW_ON_ERROR), 6);
        if ($contents === false) {
            throw new RuntimeException('Unable to compress the database backup.');
        }

        $name = 'database-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.json.gz';
        if (!$this->disk()->put('backups/'.$name, $contents)) {
            throw new RuntimeException('Unable to write the database backup.');
        }

        return $name;
    }

    public function restore(string $filename): string
    {
        if (!preg_match('/^database-[A-Za-z0-9-]+\.json\.gz$/', basename($filename))) {
            throw new RuntimeException('Invalid backup filename.');
        }

        $path = 'backups/'.basename($filename);
        if (!$this->disk()->exists($path)) {
            throw new RuntimeException('Backup file not found.');
        }
        $contents = gzdecode($this->disk()->get($path));
        $payload = $contents === false ? null : json_decode($contents, true);
        if (!is_array($payload) || ($payload['format'] ?? null) !== 1) {
            throw new RuntimeException('Backup file is invalid or unsupported.');
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        if (($payload['driver'] ?? null) !== $driver) {
            throw new RuntimeException('Backup database driver does not match the current connection.');
        }

        $safetyBackup = $this->create();
        try {
            if ($driver === 'sqlite') {
                $this->restoreSqlite($connection, $payload);
            } elseif ($driver === 'mysql') {
                $this->restoreMysql($connection, $payload);
            } else {
                throw new RuntimeException("Database restore is not supported for the {$driver} driver.");
            }
        } catch (\Throwable $error) {
            throw new RuntimeException(
                'Database restore failed; the pre-restore safety backup is '.$safetyBackup.'. '.$error->getMessage(),
                previous: $error,
            );
        }

        return $safetyBackup;
    }

    private function sqlitePayload(Connection $connection): array
    {
        $schemas = $connection->select(
            "SELECT type, name, sql FROM sqlite_master WHERE type IN ('table', 'index', 'trigger') AND name NOT LIKE 'sqlite_%' AND sql IS NOT NULL ORDER BY CASE type WHEN 'table' THEN 0 WHEN 'index' THEN 1 ELSE 2 END, name",
        );
        $tables = [];
        foreach ($schemas as $schema) {
            if ($schema->type !== 'table') {
                continue;
            }
            $rows = $connection->table($schema->name)->get()->map(fn ($row) => $this->encodeRow((array) $row))->all();
            $tables[$schema->name] = $rows;
        }

        return [
            'schemas' => array_map(fn ($schema) => ['type' => $schema->type, 'name' => $schema->name, 'sql' => $schema->sql], $schemas),
            'tables' => $tables,
        ];
    }

    private function mysqlPayload(Connection $connection): array
    {
        $tables = [];
        $schemas = [];
        foreach ($connection->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $row) {
            $table = array_values((array) $row)[0];
            $create = $connection->select('SHOW CREATE TABLE '.$this->quoteIdentifier($table, 'mysql'))[0];
            $createSql = array_values((array) $create)[1];
            $schemas[] = ['type' => 'table', 'name' => $table, 'sql' => $createSql];
            $tables[$table] = $connection->table($table)->get()
                ->map(fn ($row) => $this->encodeRow((array) $row))->all();
        }

        return ['schemas' => $schemas, 'tables' => $tables];
    }

    private function restoreSqlite(Connection $connection, array $payload): void
    {
        $pdo = $connection->getPdo();
        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->beginTransaction();
        try {
            foreach (array_keys($payload['tables'] ?? []) as $table) {
                $pdo->exec('DROP TABLE IF EXISTS '.$this->quoteIdentifier($table, 'sqlite'));
            }
            foreach ($payload['schemas'] ?? [] as $schema) {
                if (!empty($schema['sql'])) {
                    $pdo->exec($schema['sql']);
                }
            }
            foreach ($payload['tables'] ?? [] as $table => $rows) {
                $this->insertRows($pdo, $table, $rows, 'sqlite');
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        } finally {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }

    private function restoreMysql(Connection $connection, array $payload): void
    {
        $pdo = $connection->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($connection->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $row) {
                $table = array_values((array) $row)[0];
                $pdo->exec('DROP TABLE IF EXISTS '.$this->quoteIdentifier($table, 'mysql'));
            }
            foreach ($payload['schemas'] ?? [] as $schema) {
                $pdo->exec($schema['sql']);
            }
            foreach ($payload['tables'] ?? [] as $table => $rows) {
                $this->insertRows($pdo, $table, $rows, 'mysql');
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function insertRows(\PDO $pdo, string $table, array $rows, string $driver): void
    {
        foreach ($rows as $row) {
            if (!is_array($row) || $row === []) {
                continue;
            }
            $columns = array_keys($row);
            $sql = 'INSERT INTO '.$this->quoteIdentifier($table, $driver)
                .' ('.implode(', ', array_map(fn ($column) => $this->quoteIdentifier($column, $driver), $columns)).')'
                .' VALUES ('.implode(', ', array_fill(0, count($columns), '?')).')';
            $statement = $pdo->prepare($sql);
            foreach (array_values($row) as $index => $value) {
                if (is_array($value) && array_key_exists('__backup_binary', $value)) {
                    $statement->bindValue($index + 1, base64_decode($value['__backup_binary'], true), \PDO::PARAM_LOB);
                } else {
                    $type = match (true) {
                        $value === null => \PDO::PARAM_NULL,
                        is_bool($value), is_int($value) => \PDO::PARAM_INT,
                        default => \PDO::PARAM_STR,
                    };
                    $statement->bindValue($index + 1, $value, $type);
                }
            }
            $statement->execute();
        }
    }

    private function encodeRow(array $row): array
    {
        foreach ($row as $column => $value) {
            if (is_resource($value)) {
                $value = stream_get_contents($value);
            }
            if (is_string($value) && !mb_check_encoding($value, 'UTF-8')) {
                $row[$column] = ['__backup_binary' => base64_encode($value)];
            } else {
                $row[$column] = $value;
            }
        }

        return $row;
    }

    private function quoteIdentifier(string $identifier, string $driver): string
    {
        if ($driver === 'mysql') {
            return '`'.str_replace('`', '``', $identifier).'`';
        }

        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
