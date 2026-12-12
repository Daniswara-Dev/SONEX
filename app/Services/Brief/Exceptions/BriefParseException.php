<?php

namespace App\Services\Brief\Exceptions;

use RuntimeException;

class BriefParseException extends RuntimeException
{
    public static function unreadablePdf(): self
    {
        return new self('File PDF tidak dapat dibaca. Pastikan file tidak rusak atau terenkripsi.');
    }

    public static function emptyText(): self
    {
        return new self('Tidak ada teks yang bisa dibaca dari PDF ini. Jika PDF hasil scan/foto, salin teksnya lewat tab "Paste Chat".');
    }
}
