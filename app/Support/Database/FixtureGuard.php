<?php

namespace App\Support\Database;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class FixtureGuard
{
    public static function environment(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Synthetic fixtures are local/testing only.');
        }
    }

    public static function demoConnection(): Connection
    {
        self::environment();
        $db = DB::connection();
        if ($db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:' && app()->environment('testing')) {
            return $db;
        }
        if ($db->getDriverName() === 'mysql' &&
            $db->getConfig('host') === '127.0.0.1' &&
            (int) $db->getConfig('port') === 3306 &&
            $db->selectOne('SELECT DATABASE() AS name')->name === 'sipanda_testing' &&
            $db->selectOne('SELECT CURRENT_USER() AS account')->account === 'sipanda_test@127.0.0.1') {
            return $db;
        }
        throw new RuntimeException('Demo seeder requires isolated sipanda_testing or SQLite testing memory.');
    }

    /** Serialize our local writers on the same MySQL connection. */
    public static function serialized(Connection $db, Closure $callback): mixed
    {
        if ($db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:') {
            return $db->transaction($callback);
        }
        if ($db->getDriverName() !== 'mysql') {
            throw new RuntimeException('Unsupported fixture connection.');
        }
        $key = 'sipanda-db03:'.$db->getDatabaseName();
        if ((int) $db->selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$key])->acquired !== 1) {
            throw new RuntimeException('Could not acquire provisioning/fixture lock.');
        }
        try {
            return $db->transaction($callback);
        } finally {
            $db->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key]);
        }
    }
}
