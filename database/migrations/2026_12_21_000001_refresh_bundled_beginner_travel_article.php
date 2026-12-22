<?php

use Database\Seeders\ArticleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $article = DB::table('articles')->where('slug', 'tips-wisata-alam-bali')->first(['id', 'content_en', 'content_id']);
        if ($article === null) {
            return;
        }

        $original = [
            'content_en' => 'e349c9e880dfa9eb29efef0dbdb4b41e0bf0e9ad7422a2d7a7677594df715a09',
            'content_id' => '878a5d13d8c5b0aeed8c86b4117d05b03637f0a2fc47ca3760c60c4946c20489',
        ];
        foreach (ArticleSeeder::beginnerGuideContent() as $field => $content) {
            $stored = $article->{$field};
            if (hash('sha256', preg_replace('/>\s+</u', '><', trim($stored ?? ''))) === $original[$field]) {
                DB::table('articles')->where('id', $article->id)->where($field, $stored)->update([$field => $content]);
            }
        }
    }

    public function down(): void
    {
        // Editorial copy is retained so a rollback cannot replace later edits.
    }
};
