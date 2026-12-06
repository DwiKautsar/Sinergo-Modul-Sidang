<?php

namespace App\Support;

class FilenameSanitizer
{
    /**
     * Bersihkan nama berkas dari path traversal, karakter kontrol, dan injeksi header HTTP.
     */
    public static function sanitize(string $filename, string $fallback = 'dokumen.pdf'): string
    {
        $base = basename(str_replace('\\', '/', trim($filename)));
        $cleaned = preg_replace('/[\x00-\x1F\x7F"\';]/', '', $base) ?? '';
        $cleaned = preg_replace('/[^A-Za-z0-9._\- ()]/', '_', $cleaned) ?? '';
        $cleaned = preg_replace('/_+/', '_', trim($cleaned, " .\t\n\r\0\x0B")) ?? '';
        $cleaned = preg_replace('/\.{2,}/', '.', $cleaned) ?? '';

        if ($cleaned === '' || $cleaned === '.' || $cleaned === '..') {
            return $fallback;
        }

        if (mb_strlen($cleaned) > 120) {
            $extension = pathinfo($cleaned, PATHINFO_EXTENSION);
            $stem = pathinfo($cleaned, PATHINFO_FILENAME);
            $maxStem = $extension !== '' ? max(1, 119 - mb_strlen($extension)) : 120;
            $cleaned = mb_substr($stem, 0, $maxStem).($extension !== '' ? '.'.$extension : '');
        }

        return $cleaned;
    }
}
