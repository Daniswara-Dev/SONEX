<?php

namespace App\Services\Brief;

use App\DTOs\BriefParseResult;
use App\Services\Brief\Exceptions\BriefParseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use Throwable;

class BriefParserService
{
    private const MAX_TEXT_LENGTH = 30000;

    public function parse(UploadedFile $file): BriefParseResult
    {
        $disk = (string) config('sonex.storage.briefs_disk', 'local');
        $directory = trim((string) config('sonex.storage.briefs_directory', 'briefs'), '/');
        $filename = Str::uuid()->toString().'.pdf';

        $path = Storage::disk($disk)->putFileAs($directory, $file, $filename);

        if ($path === false) {
            throw new BriefParseException('Gagal menyimpan file brief ke storage.');
        }

        try {
            $text = $this->extractText(Storage::disk($disk)->path($path));
        } catch (BriefParseException $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }

        return new BriefParseResult($path, $text);
    }

    public function extractText(string $absolutePath): string
    {
        try {
            $pdf = (new Parser)->parseFile($absolutePath);
            $text = $pdf->getText();
        } catch (Throwable $exception) {
            report($exception);

            throw BriefParseException::unreadablePdf();
        }

        $normalized = $this->normalize($text);

        if (mb_strlen($normalized) < 30) {
            throw BriefParseException::emptyText();
        }

        return mb_substr($normalized, 0, self::MAX_TEXT_LENGTH);
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_map(
            fn (string $line): string => trim((string) preg_replace('/[ \t]+/', ' ', $line)),
            explode("\n", $text),
        );

        $text = trim(implode("\n", $lines));

        return (string) preg_replace("/\n{3,}/", "\n\n", $text);
    }
}
