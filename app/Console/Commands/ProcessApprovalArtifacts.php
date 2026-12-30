<?php

namespace App\Console\Commands;

use App\Services\ApprovalArtifacts\ArtifactWorker;
use Illuminate\Console\Command;
use Throwable;

final class ProcessApprovalArtifacts extends Command
{
    protected $signature = 'sipanda:approval-artifacts {--limit=1 : Maximum attempts in this invocation} {--retry= : Requeue one terminal failed reference}';
    protected $description = 'Process the private electronic approval PDF outbox';

    public function handle(ArtifactWorker $worker): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
        if ($limit === false) { $this->error('Limit must be 1–10.'); return self::FAILURE; }
        try {
            $reference = $this->option('retry');
            if ($reference !== null) {
                if (! is_string($reference) || ! $worker->retry($reference)) {
                    $this->error('No matching failed artifact.'); return self::FAILURE;
                }
            }
            $attempts = 0;
            while ($attempts < $limit && $worker->runOne()) { $attempts++; }
            $this->info("Artifact attempts processed: $attempts. Inspect artifact state for result.");
            return self::SUCCESS;
        } catch (Throwable) {
            // No converter stderr, credentials, paths or document metadata in CLI errors.
            $this->error('Artifact worker unavailable. Verify configuration, isolation and schema.');
            return self::FAILURE;
        }
    }
}
