<?php

// Local automated QA worker; never a web route. Boot only in explicit test process.
use App\Enums\ApprovalAction;
use App\Models\ApprovalHistory;
use App\Models\Document;
use App\Models\User;
use App\Services\Documents\ApprovalCommand;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Event;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Support\Ft02RaceDatabase;

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing' || getenv('SIPANDA_MYSQL_INTEGRATION') !== '1' || $argc !== 6) { exit(2); }
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
[, $phase, $directory, $actorId, $documentId, $epoch] = $argv;
if (! in_array($phase, ['winner', 'contender'], true) || ! is_dir($directory)
    || ! preg_match('/^sipanda-ft02-race-[a-f0-9-]{36}$/D', basename($directory))
    || file_get_contents($directory.'/marker') !== basename($directory)) { exit(2); }
try {
    $db = Ft02RaceDatabase::connect();
    config(['filesystems.disks.documents.root' => $directory.'/private']);
    $doc = Document::findOrFail((int) $documentId);
    $actor = User::findOrFail((int) $actorId);
    if ($doc->title !== basename($directory) || ! str_ends_with($actor->email, '@example.test')) { throw new RuntimeException('Not synthetic fixture.'); }
    $db->statement('SET SESSION innodb_lock_wait_timeout = 35');
    $cidPath = $directory.'/'.$phase.'.cid';
    file_put_contents($cidPath.'.tmp', (string) $db->selectOne('SELECT CONNECTION_ID() AS cid')->cid, LOCK_EX);
    if (! rename($cidPath.'.tmp', $cidPath)) { throw new RuntimeException('Could not publish connection ID.'); }
    if ($phase === 'winner') {
        Event::listen('eloquent.creating: '.ApprovalHistory::class, static function () use ($directory): void {
            // Production decision already holds document row lock and wrote status,
            // but has NOT committed. Parent will observe the other SQL waiting.
            file_put_contents($directory.'/locked', 'yes', LOCK_EX);
            $deadline = microtime(true) + 30;
            while (! is_file($directory.'/release')) {
                if (microtime(true) > $deadline) { throw new RuntimeException('Race barrier timeout.'); }
                usleep(50000);
            }
        });
    }
    try {
        $history = app(ApprovalCommand::class)->execute($actor, $doc->id,
            $phase === 'winner' ? ApprovalAction::Approve : ApprovalAction::Reject, (int) $epoch,
            $phase === 'winner' ? null : 'Synthetic competing rejection');
        $result = ['status' => 200, 'history' => $history->id];
    } catch (HttpExceptionInterface $error) {
        $result = ['status' => $error->getStatusCode()];
    }
    file_put_contents($directory.'/'.$phase.'.json', json_encode($result, JSON_THROW_ON_ERROR), LOCK_EX);
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR, get_class($error).': '.$error->getMessage().PHP_EOL);
    exit(1);
}
