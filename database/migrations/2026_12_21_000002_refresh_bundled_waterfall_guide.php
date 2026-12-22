<?php

use Database\Seeders\ArticleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $article = DB::table('articles')->where('slug', 'destinasi-air-terjun-bali')->first(['id', 'content_en', 'content_id']);
        if ($article === null) {
            return;
        }

        $original = [
            'content_en' => '7db9b564a199975e82a2d77b27b8614d5a4145b575dbd44cd3835035121ba948',
            'content_id' => '36a8f9432944062ac4ead50cba45b9975ec154a71505ec7f9a6d55d68abd9840',
        ];
        foreach (ArticleSeeder::waterfallGuideContent() as $field => $content) {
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
