<?php

namespace Tests\Feature\Documents;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Services\Documents\DocumentWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\Ft02RaceDatabase;
use Tests\TestCase;

final class MySqlConcurrentApprovalTest extends TestCase
{
    public function test_independent_transactions_contend_on_document_and_first_commit_wins(): void
    {
        if (getenv('SIPANDA_MYSQL_INTEGRATION') !== '1') {
            $this->markTestSkipped('Explicit isolated MySQL integration opt-in required.');
        }
        $db = Ft02RaceDatabase::connect();
        foreach (Ft02RaceDatabase::TABLES as $table) {
            $this->assertSame(0, $db->table($table)->count(), 'Refuse nonempty isolated database: '.$table);
        }
        $parentCid = (int) $db->selectOne('SELECT CONNECTION_ID() AS cid')->cid;
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sipanda-ft02-race-'.Str::uuid();
        File::makeDirectory($directory, 0700);
        file_put_contents($directory.'/marker', basename($directory));
        config(['filesystems.disks.documents.root' => $directory.'/private']);
        $winner = $contender = null;
        $doc = $category = $owner = $admin = $head = $epoch = null;
        try {
            // Commit ONLY synthetic fixtures in isolated DB so both workers see the same rows.
            $db->transaction(function () use (&$doc, &$category, &$owner, &$admin, &$head, &$epoch, $directory): void {
                $owner = User::factory()->pengirim()->create();
                $admin = User::factory()->administrator()->create();
                $head = User::factory()->createActiveBranchHead();
                $category = DocumentCategory::factory()->create();
                $doc = Document::factory()->for($owner, 'owner')->create([
                    'category_id' => $category->id, 'title' => basename($directory), 'document_date' => now()->toDateString(),
                ]);
                $workflow = app(DocumentWorkflow::class);
                $workflow->upload($owner, $doc->id, UploadedFile::fake()->createWithContent('race.pdf', \Database\Factories\DocumentScenario::pdf()));
                $epoch = $workflow->submit($owner, $doc->id, 1);
            });
            $worker = base_path('tests/Support/ft02-approval-worker.php');
            $env = ['APP_ENV' => 'testing', 'SIPANDA_MYSQL_INTEGRATION' => '1', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'];
            $winner = new Process([PHP_BINARY, $worker, 'winner', $directory, (string) $admin->id, (string) $doc->id, (string) $epoch->id], base_path(), $env, null, 60);
            $contender = new Process([PHP_BINARY, $worker, 'contender', $directory, (string) $head->id, (string) $doc->id, (string) $epoch->id], base_path(), $env, null, 60);
            $winner->start();
            $this->await(fn () => is_file($directory.'/locked'), $winner, 12);
            $this->assertSame(DocumentStatus::PendingApproval, $doc->fresh()->status, 'Uncommitted approval must be invisible.');
            $this->assertSame(0, $db->table('approval_artifacts')->count());
            $contender->start();
            $this->await(fn () => is_file($directory.'/contender.cid'), $contender, 12);
            $winnerCid = (int) file_get_contents($directory.'/winner.cid');
            $contenderCid = (int) file_get_contents($directory.'/contender.cid');
            $this->assertNotSame($winnerCid, $contenderCid);
            $this->assertNotSame($parentCid, $winnerCid);
            $this->assertNotSame($parentCid, $contenderCid);
            // SHOW FULL PROCESSLIST exposes own-account sessions without PROCESS grant.
            // Require observation of second connection executing a documents FOR UPDATE
            // for at least one second while first transaction holds the document row.
            $this->await(function () use ($db, $contenderCid): bool {
                foreach ($db->select('SHOW FULL PROCESSLIST') as $thread) {
                    $info = strtolower((string) ($thread->Info ?? ''));
                    if ((int) $thread->Id === $contenderCid && (int) $thread->Time >= 1
                        && str_contains($info, 'documents') && str_contains($info, 'for update')) {
                        return true;
                    }
                }
                return false;
            }, $contender, 12);
            $this->assertTrue($winner->isRunning(), 'First transaction must still be held before release.');
            $this->assertTrue($contender->isRunning(), 'Actual concurrent SQL must still be waiting.');
            $this->assertFileDoesNotExist($directory.'/contender.json');
            file_put_contents($directory.'/release', 'commit');
            $this->assertSame(0, $winner->wait(), $winner->getErrorOutput());
            $this->assertSame(0, $contender->wait(), $contender->getErrorOutput());
            $won = json_decode(file_get_contents($directory.'/winner.json'), true, 512, JSON_THROW_ON_ERROR);
            $lost = json_decode(file_get_contents($directory.'/contender.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(200, $won['status']);
            $this->assertSame(409, $lost['status']);
            $this->assertSame(DocumentStatus::Approved, $doc->fresh()->status);
            $this->assertSame(1, $doc->approvalHistories()->whereIn('action', ['approve','reject','request_revision'])->count());
            $decision = $doc->approvalHistories()->where('action', 'approve')->sole();
            $this->assertSame($won['history'], $decision->id);
            $this->assertSame(1, $db->table('approval_artifacts')->count());
            $pending = $db->table('approval_artifacts')->where('approval_history_id', $decision->id)->sole();
            $this->assertSame('pending', $pending->state);
            $this->assertSame($admin->id, $decision->user_id);
            $this->assertSame([$owner->id], $decision->notifications()->pluck('user_id')->all());
            $this->assertSame(1, $db->table('activity_logs')->where('document_id', $doc->id)->where('activity', 'document_approved')->count());
        } finally {
            // Stop both processes before cleanup. Delete only IDs allocated by this test;
            // no TRUNCATE, FK disable, migration or development database operations.
            if ($contender?->isRunning()) { $contender->stop(1); }
            if ($winner?->isRunning()) { $winner->stop(1); }
            try {
                $db->transaction(function () use ($db, $doc, $category, $owner, $admin, $head): void {
                    if ($doc) {
                        $ids = $db->table('approval_histories')->where('document_id', $doc->id)->pluck('id');
                        $db->table('approval_artifacts')->whereIn('approval_history_id', $ids)->delete();
                        $db->table('notifications')->whereIn('approval_history_id', $ids)->delete();
                        $db->table('activity_logs')->where('document_id', $doc->id)->delete();
                        $db->table('approval_histories')->where('document_id', $doc->id)->delete();
                        $db->table('document_attachments')->where('document_id', $doc->id)->delete();
                        $db->table('documents')->where('id', $doc->id)->delete();
                    }
                    if ($category) { $db->table('document_categories')->where('id', $category->id)->delete(); }
                    $users = array_filter([$owner?->id, $admin?->id, $head?->id]);
                    if ($users) { $db->table('users')->whereIn('id', $users)->delete(); }
                });
                foreach (Ft02RaceDatabase::TABLES as $table) {
                    $this->assertSame(0, $db->table($table)->count(), 'Cleanup check: '.$table);
                }
            } finally {
                File::deleteDirectory($directory);
                DB::purge(Ft02RaceDatabase::CONNECTION);
            }
        }
    }

    private function await(callable $condition, Process $process, int $seconds): void
    {
        $deadline = microtime(true) + $seconds;
        while (! $condition()) {
            if (! $process->isRunning() || microtime(true) > $deadline) {
                $this->fail('Race barrier not observed: '.$process->getErrorOutput());
            }
            usleep(50000);
        }
    }
}
