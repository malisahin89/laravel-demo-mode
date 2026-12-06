<?php

namespace MaliSahin89\DemoMode\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
use MaliSahin89\DemoMode\DemoModeManager;

/**
 * Sorgu seviyesinde koruma. Her SQL çalıştırılmadan önce yazma ifadelerini yakalar.
 * Toplu Builder işlemleri, DB::table(), ham SQL ve saveQuietly() de kapsanır.
 */
class DatabaseProtection
{
    /** @var array<int, true> */
    protected array $registered = [];

    /** @var array<int, string>|null */
    protected ?array $excludedTables = null;

    public function __construct(
        protected DemoModeManager $manager,
        protected DatabaseManager $db,
    ) {}

    public function register(): void
    {
        foreach ($this->db->getConnections() as $connection) {
            $this->attach($connection);
        }

        Event::listen(ConnectionEstablished::class, fn (ConnectionEstablished $e) => $this->attach($e->connection));
    }

    public function attach(Connection $connection): void
    {
        $id = spl_object_id($connection);

        if (isset($this->registered[$id])) {
            return;
        }

        $this->registered[$id] = true;

        $connection->beforeExecuting(function (string $query, array $bindings, Connection $connection) {
            $this->check($query, $connection);
        });
    }

    public function check(string $query, Connection $connection): void
    {
        if ($this->manager->canWrite()) {
            return;
        }

        $parsed = static::parse($query);

        if ($parsed === null) {
            return; // okuma sorgusu
        }

        [$verb, $table, $columns] = $parsed;

        if ($table !== null && $this->isExcludedTable($table, $connection)) {
            return;
        }

        if ($verb === 'update' && $this->manager->onlyAllowedAttributes($columns)) {
            return;
        }

        $this->manager->preventWrites();
    }

    /**
     * @return array{0: string, 1: string|null, 2: array<int, string>}|null
     */
    public static function parse(string $query): ?array
    {
        // DB::unprepared() ile birden fazla ifade gönderilebilir: herhangi biri yazmaysa yakala.
        foreach (preg_split('/;/', $query) as $statement) {
            if (($parsed = static::parseStatement($statement)) !== null) {
                return $parsed;
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string|null, 2: array<int, string>}|null
     */
    protected static function parseStatement(string $query): ?array
    {
        // Baştaki yorumları ve boşlukları at: "/* x */ delete ...", "-- x\n delete ..."
        $sql = (string) preg_replace('~^(?:\s+|/\*.*?\*/|--[^\n]*(?:\n|$)|#[^\n]*(?:\n|$))*~s', '', $query);

        // CTE: "with x as (...) delete from ..." -> yazma ifadesinden itibaren incele.
        if (preg_match('/^with\b/i', $sql)) {
            if (! preg_match('/\)\s*(insert|update|delete|merge)\b.*$/is', $sql, $cte)) {
                return null;
            }

            $sql = ltrim(substr($cte[0], 1));
        }

        if (! preg_match('/^(insert|update|delete|replace|truncate|upsert|merge|alter|drop|create|rename)\b/i', $sql, $m)) {
            return null;
        }

        $verb = strtolower($m[1]);
        $ident = '((?:[`"\[]?[\w$]+[`"\]]?\.)?[`"\[]?[\w$]+[`"\]]?)';

        $table = null;
        $patterns = [
            'insert' => '/^insert\s+(?:or\s+\w+\s+|ignore\s+)?into\s+'.$ident.'/i',
            'replace' => '/^replace\s+into\s+'.$ident.'/i',
            'update' => '/^update\s+(?:ignore\s+)?'.$ident.'/i',
            'delete' => '/^delete\s+(?:\w+\s+)?from\s+'.$ident.'/i',
            'truncate' => '/^truncate\s+(?:table\s+)?'.$ident.'/i',
        ];

        if (isset($patterns[$verb]) && preg_match($patterns[$verb], $sql, $t)) {
            $parts = explode('.', $t[1]);
            $table = trim(end($parts), '`"[]');
        }

        $columns = [];

        if ($verb === 'update' && preg_match('/\bset\s+(.*?)(?:\s+where\b|\s+order\s+by\b|\s+limit\b|$)/is', $sql, $s)) {
            preg_match_all('/(?:^|,)\s*(?:[`"\[]?\w+[`"\]]?\.)?[`"\[]?(\w+)[`"\]]?\s*=/', $s[1], $c);
            $columns = $c[1];
        }

        return [$verb, $table, $columns];
    }

    protected function isExcludedTable(string $table, Connection $connection): bool
    {
        if ($this->excludedTables === null) {
            $tables = (array) config('demo-mode.except_tables', []);

            foreach ((array) config('demo-mode.except_models', []) as $class) {
                if (class_exists($class)) {
                    $tables[] = (new $class)->getTable();
                }
            }

            $this->excludedTables = array_map('strtolower', $tables);
        }

        $table = strtolower($table);
        $prefix = strtolower($connection->getTablePrefix());

        if ($prefix !== '' && str_starts_with($table, $prefix)) {
            $table = substr($table, strlen($prefix));
        }

        return in_array($table, $this->excludedTables, true);
    }

    public function flushCache(): void
    {
        $this->excludedTables = null;
    }
}
