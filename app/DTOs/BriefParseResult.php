<?php

namespace App\DTOs;

class BriefParseResult
{
    public function __construct(
        public readonly string $path,
        public readonly string $text,
    ) {}

    /**
     * @return array{path: string, text: string}
     */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'text' => $this->text,
        ];
    }
}
