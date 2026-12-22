<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Support\Database\FixtureGuard;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<DocumentAttachment> */
class DocumentAttachmentFactory extends Factory
{
    public function definition(): array
    {
        FixtureGuard::environment();
        $name = Str::uuid().'.pdf';
        return [
            'document_id' => Document::factory(),
            'uploaded_by' => fn (array $attributes) => Document::findOrFail($attributes['document_id'])->user_id,
            'version' => 1,
            'original_name' => 'simulasi.pdf',
            'stored_name' => $name,
            'file_path' => 'db03-fixtures/'.$name,
            'mime_type' => 'application/pdf',
            'file_size' => strlen(DocumentScenario::pdf()),
            'created_at' => now(),
        ];
    }

    public function forVersion(Document $document, int $version): static
    {
        if ($version < 1) {
            throw new \InvalidArgumentException('Version must be positive.');
        }
        return $this->state(fn () => [
            'document_id' => $document->id, 'uploaded_by' => $document->user_id, 'version' => $version,
        ]);
    }
}
