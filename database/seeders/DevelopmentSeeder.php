<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Enums\ActivityType;
use App\Models\ActivityLog;
use App\Models\ApprovalHistory;
use App\Models\ApprovalArtifact;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\DocumentCategory;
use App\Models\InAppNotification;
use App\Models\User;
use App\Support\Database\FixtureGuard;
use Database\Factories\DocumentScenario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Explicit synthetic data, isolated testing only. Never merges real records. */
class DevelopmentSeeder extends Seeder
{
    private const PREFIX = 'DB03-DEMO-';
    private const EMAILS = ['db03-admin@example.test', 'db03-head@example.test', 'db03-owner@example.test'];

    public function run(): void
    {
        $db = FixtureGuard::demoConnection();
        $written = [];
        try {
            FixtureGuard::serialized($db, function () use (&$written): void {
                $disk = Storage::disk('documents');
                if (User::query()->exists() || DocumentCategory::query()->exists() || Document::query()->exists() ||
                    DocumentAttachment::query()->exists() || ApprovalHistory::query()->exists() ||
                    InAppNotification::query()->exists() || ActivityLog::query()->exists() || ApprovalArtifact::query()->exists()) {
                    // No mutation on re-run. Fail closed for partial/mixed data.
                    $emails = User::query()->orderBy('email')->pluck('email')->all();
                    $expected = self::EMAILS;
                    sort($expected);
                    $numbers = Document::query()->orderBy('document_number')->pluck('document_number')->all();
                    $expectedNumbers = array_map(fn ($s) => self::PREFIX.$s->value, DocumentStatus::cases());
                    sort($expectedNumbers);
                    if ($emails !== $expected || $numbers !== $expectedNumbers ||
                        DocumentCategory::count() !== 2 || DocumentAttachment::count() !== 6 ||
                        ApprovalHistory::count() !== 15 || InAppNotification::count() !== 10 ||
                        ActivityLog::count() !== 26 || ApprovalArtifact::query()->exists() || User::query()->activeBranchHeads()->count() !== 1) {
                        throw new RuntimeException('Non-empty or changed fixture database; no merge or overwrite.');
                    }
                    foreach (DocumentAttachment::all() as $file) {
                        if (! str_starts_with($file->file_path, 'db03-fixtures/') ||
                            ! $disk->exists($file->file_path) ||
                            $disk->get($file->file_path) !== DocumentScenario::pdf()) {
                            throw new RuntimeException('Fixture storage differs. No overwrite.');
                        }
                    }
                    return;
                }

                User::factory()->administrator()->create(['name' => 'Simulasi Administrator', 'email' => self::EMAILS[0]]);
                $head = User::factory()->createActiveBranchHead(['name' => 'Simulasi Kepala Cabang', 'email' => self::EMAILS[1]]);
                $owner = User::factory()->pengirim()->create(['name' => 'Simulasi Pengirim', 'email' => self::EMAILS[2]]);
                $category = DocumentCategory::factory()->create(['name' => 'Kategori Simulasi DB-03']);
                DocumentCategory::factory()->inactive()->create(['name' => $category->name]);
                foreach (DocumentStatus::cases() as $status) {
                    $factory = Document::factory()->for($owner, 'owner')->scenario($status, $head);
                    $attributes = ['document_number' => self::PREFIX.$status->value];
                    if ($status !== DocumentStatus::Draft) {
                        $attributes['category_id'] = $category->id;
                        $attributes['title'] = 'Simulasi '.$status->label();
                    }
                    $doc = $factory->create($attributes);
                    if ($status === DocumentStatus::Draft) {
                        ActivityLog::factory()->forActor($owner, ActivityType::DocumentCreated, $doc)->create();
                    }
                }
                foreach (DocumentAttachment::all() as $file) {
                    if ($disk->exists($file->file_path)) {
                        throw new RuntimeException('Unexpected existing fixture file.');
                    }
                    $written[] = $file->file_path;
                    if (! $disk->put($file->file_path, DocumentScenario::pdf())) {
                        throw new RuntimeException('Fixture storage write failed.');
                    }
                }
            });
        } catch (Throwable $e) {
            foreach ($written as $path) {
                Storage::disk('documents')->delete($path);
            }
            throw $e;
        }
    }
}
