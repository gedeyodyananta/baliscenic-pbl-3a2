<?php

namespace App\Support;

use Closure;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvExport
{
    public static function download(string $filename, Closure $write, array $headers = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($write): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new RuntimeException('Unable to open CSV output stream.');
            }

            try {
                fwrite($stream, "\xEF\xBB\xBF");
                $write(static function (array $fields) use ($stream): void {
                    fputcsv($stream, $fields, escape: '', eol: "\r\n");
                });
            } finally {
                fclose($stream);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8'] + $headers);
    }
}
