<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PolicyDocumentStatus;
use App\Models\PolicyChunk;
use App\Models\PolicyDocument;
use App\Models\User;
use App\Services\AI\PolicyChunker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PolicyDocumentsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'intra.admin@utn.test')->first();
        $chunker = app(PolicyChunker::class);
        $dir = database_path('seeders/policy_docs');

        if (! File::isDirectory($dir)) {
            return;
        }

        $metaMap = [
            '01-intra-overview-and-eligibility.md' => ['UTN INTRA Overview & Eligibility Guide', 'ELIGIBILITY'],
            '02-application-and-cover-letter-guide.md' => ['UTN Application & Cover Letter Guide', 'COVER_LETTER'],
            '03-report-duty-and-deadlines.md' => ['UTN Report Duty & Submission Deadlines', 'REPORT_DUTY'],
            '04-elogbook-and-monthly-summary-rules.md' => ['UTN E-Logbook & Monthly Summary Rules', 'LOGBOOK'],
            '05-leave-mc-and-conduct-policy.md' => ['UTN Leave, Medical Certificate (MC) & Conduct Policy', 'LEAVE_MC'],
            '06-evaluation-presentation-and-appeals-faq.md' => ['UTN Evaluation, Presentation & Appeals FAQ', 'FAQ'],
        ];

        foreach ($metaMap as $filename => [$title, $category]) {
            $path = $dir.DIRECTORY_SEPARATOR.$filename;
            if (! File::exists($path)) {
                continue;
            }

            $content = (string) File::get($path);
            $slug = Str::slug($title);

            $doc = PolicyDocument::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'category' => $category,
                    'source_type' => 'SEEDED_MD',
                    'raw_content' => $content,
                    'version' => '1.0',
                    'status' => PolicyDocumentStatus::Active,
                    'uploaded_by' => $admin?->id,
                ]
            );

            $chunks = $chunker->chunk($content, $title);
            $existing = $doc->chunks()->whereNotNull('embedding')->get()->keyBy('content_hash');

            $doc->chunks()->delete();
            foreach ($chunks as $def) {
                $cached = $existing->get($def['content_hash']);
                PolicyChunk::query()->create([
                    'policy_document_id' => $doc->id,
                    'chunk_index' => $def['chunk_index'],
                    'section_heading' => $def['section_heading'],
                    'content' => $def['content'],
                    'token_estimate' => $def['token_estimate'],
                    'content_hash' => $def['content_hash'],
                    'embedding' => $cached?->embedding,
                    'embedding_model' => $cached?->embedding_model,
                ]);
            }

            $doc->forceFill(['chunk_count' => count($chunks)])->save();
        }
    }
}
