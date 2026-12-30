<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class Ft02RaceDatabase
{
    public const CONNECTION = 'sipanda_ft02_race';
    public const TABLES = ['users', 'document_categories', 'documents', 'document_attachments', 'approval_histories', 'notifications', 'activity_logs', 'approval_artifacts'];

    public static function connect()
    {
        if (! app()->environment('testing') || getenv('SIPANDA_MYSQL_INTEGRATION') !== '1') {
            throw new RuntimeException('Explicit isolated MySQL testing required.');
        }
        config(['database.default' => self::CONNECTION, 'database.connections.'.self::CONNECTION => [
            'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306, 'database' => 'sipanda_ft02b_testing',
            'username' => 'sipanda_test', 'password' => '', 'unix_socket' => '', 'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_0900_ai_ci', 'prefix' => '', 'strict' => true, 'engine' => 'InnoDB',
        ], 'sipanda-auth.allowed_email_domains' => ['example.test']]);
        DB::purge(self::CONNECTION);
        $db = DB::connection(self::CONNECTION);
        $identity = $db->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account, VERSION() AS version, @@foreign_key_checks AS fks, CONNECTION_ID() AS cid');
        if ($identity->db !== 'sipanda_ft02b_testing' || $identity->account !== 'sipanda_test@127.0.0.1'
            || ! str_starts_with($identity->version, '8.') || (int) $identity->fks !== 1
            || $db->table('migrations')->count() !== 11) {
            throw new RuntimeException('Unsafe race connection.');
        }
        return $db;
    }
}
