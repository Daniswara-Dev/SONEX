<?php

namespace App\DTOs;

class BriefParseResult
{
    public function __construct(
        public readonly string $path,
        public readonly string $text,
    ) {}
}
