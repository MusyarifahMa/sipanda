<?php

namespace Tests\Feature\Documents;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MySqlDocumentWorkflowTest extends DocumentWorkflowTest
{
    protected const CONNECTION = 'sipanda_ft01b_mysql';

    protected function configureDatabase(): void
    {
        if (getenv('SIPANDA_MYSQL_INTEGRATION') !== '1') {
            $this->markTestSkipped('Explicit isolated MySQL integration opt-in required.');
        }

        config([
            'database.default' => static::CONNECTION,
            'database.connections.'.static::CONNECTION => [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'database' => 'sipanda_ft02b_testing', 'username' => 'sipanda_test', 'password' => '',
                'unix_socket' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_0900_ai_ci',
                'prefix' => '', 'strict' => true, 'engine' => 'InnoDB',
            ],
        ]);
        DB::purge(static::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
        $this->app->forgetInstance('db.schema');
        $db = DB::connection(static::CONNECTION);
        $info = $db->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account, VERSION() AS version, @@foreign_key_checks AS fks');
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('sipanda_ft02b_testing', $info->db);
        $this->assertSame('sipanda_test@127.0.0.1', $info->account);
        $this->assertStringStartsWith('8.', $info->version);
        $this->assertSame(1, (int) $info->fks);
        $this->assertSame(11, $db->table('migrations')->count());
        foreach (['users', 'document_categories', 'documents', 'document_attachments',
            'approval_histories', 'notifications', 'activity_logs', 'approval_artifacts'] as $table) {
            $this->assertSame(0, $db->table($table)->count(), 'MySQL test schema must be empty: '.$table);
        }
        // Inherited tests roll back every write including database-backed session rows.
        // No DDL, no migration, no seed against MySQL.
    }
    public function test_mysql_independent_connection_mutex_contention(): void
    {
        $name = static::CONNECTION.'_contender';
        config(['database.connections.'.$name => config('database.connections.'.static::CONNECTION)]);
        $other = DB::connection($name);
        $key = 'sipanda-db03:sipanda_ft02b_testing';
        try {
            $identity = $other->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account, CONNECTION_ID() AS cid');
            $this->assertSame('sipanda_ft02b_testing', $identity->db);
            $this->assertSame('sipanda_test@127.0.0.1', $identity->account);
            $this->assertNotEquals($identity->cid, DB::connection()->selectOne('SELECT CONNECTION_ID() AS cid')->cid);
            $this->assertSame(1, (int) $other->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$key])->acquired);
            try {
                \App\Services\Management\BusinessWrite::run(fn () => $this->fail('Contended transaction must not run.'));
                $this->fail('Expected lock contention rejection.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
                $this->assertSame(503, $error->getStatusCode());
            }
        } finally {
            $other->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key]);
            DB::purge($name);
        }
    }
}
