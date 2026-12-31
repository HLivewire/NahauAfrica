<?php

namespace App\Nahau;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Memoizes Schema::hasTable() and Schema::hasColumn() lookups per-request and
 * in application cache so hot pages never hit MySQL information_schema repeatedly.
 */
class SchemaCache
{
    /** @var array<string, bool> */
    private static array $tables = [];

    /** @var array<string, bool> */
    private static array $columns = [];

    public static function hasTable(string $table): bool
    {
        if (array_key_exists($table, self::$tables)) {
            return self::$tables[$table];
        }

        if (app()->runningUnitTests()) {
            return self::$tables[$table] = Schema::hasTable($table);
        }

        return self::$tables[$table] = (bool) Cache::remember(
            'nh_schema_tbl_' . $table,
            600,
            static fn (): bool => Schema::hasTable($table)
        );
    }

    public static function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (array_key_exists($key, self::$columns)) {
            return self::$columns[$key];
        }

        if (app()->runningUnitTests()) {
            return self::$columns[$key] = self::hasTable($table) && Schema::hasColumn($table, $column);
        }

        return self::$columns[$key] = (bool) Cache::remember(
            'nh_schema_col_' . $key,
            600,
            static fn (): bool => self::hasTable($table) && Schema::hasColumn($table, $column)
        );
    }

    public static function clear(): void
    {
        self::$tables = [];
        self::$columns = [];
    }
}
