<?php

namespace App\Services\ApprovalArtifacts;

interface ArtifactRenderer
{
    public function assertConfigured(): void;

    /** Input, manifest and output use fixed names inside an attempt-owned directory. */
    public function render(string $directory): void;
}
