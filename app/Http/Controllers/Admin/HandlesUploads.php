<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

trait HandlesUploads
{
    protected function storeUpload(?UploadedFile $file, string $folder = 'uploads'): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }

        $dir = public_path('images/' . $folder);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            . '-' . time()
            . '.' . $file->getClientOriginalExtension();

        $file->move($dir, $name);

        return 'images/' . $folder . '/' . $name;
    }

    protected function linesToArray(?string $text): array
    {
        if (!$text) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
    }

    protected function faqsFromText(?string $text): array
    {
        if (!$text) {
            return [];
        }

        $blocks = preg_split("/\r\n\r\n|\n\n|\r\r/", trim($text));
        $faqs = [];

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $block))));
            if (count($lines) < 2) {
                continue;
            }
            $faqs[] = ['q' => array_shift($lines), 'a' => implode("\n", $lines)];
        }

        return $faqs;
    }

    protected function faqsToText(?array $faqs): string
    {
        if (!$faqs) {
            return '';
        }

        $blocks = [];
        foreach ($faqs as $faq) {
            $q = trim($faq['q'] ?? '');
            $a = trim($faq['a'] ?? '');
            if ($q && $a) {
                $blocks[] = $q . "\n" . $a;
            }
        }

        return implode("\n\n", $blocks);
    }

    protected function scheduleFromText(?string $text): array
    {
        if (!$text) {
            return [];
        }

        $rows = [];
        foreach ($this->linesToArray($text) as $line) {
            $parts = array_map('trim', explode('|', $line, 3));
            $rows[] = [
                'time' => $parts[0] ?? '',
                'title' => $parts[1] ?? '',
                'text' => $parts[2] ?? '',
            ];
        }

        return $rows;
    }

    protected function scheduleToText(?array $schedule): string
    {
        if (!$schedule) {
            return '';
        }

        $lines = [];
        foreach ($schedule as $row) {
            $lines[] = implode('|', [
                $row['time'] ?? '',
                $row['title'] ?? '',
                $row['text'] ?? '',
            ]);
        }

        return implode("\n", $lines);
    }

    protected function reviewsFromText(?string $text): array
    {
        if (!$text) {
            return [];
        }

        $rows = [];
        foreach ($this->linesToArray($text) as $line) {
            $parts = array_map('trim', explode('|', $line, 3));
            $rows[] = [
                'name' => $parts[0] ?? '',
                'rating' => (float) ($parts[1] ?? 5),
                'text' => $parts[2] ?? '',
            ];
        }

        return $rows;
    }

    protected function reviewsToText(?array $reviews): string
    {
        if (!$reviews) {
            return '';
        }

        $lines = [];
        foreach ($reviews as $review) {
            $lines[] = implode('|', [
                $review['name'] ?? '',
                $review['rating'] ?? 5,
                $review['text'] ?? '',
            ]);
        }

        return implode("\n", $lines);
    }

    protected function slugify(string $title, string $model, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;

        while ($model::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
