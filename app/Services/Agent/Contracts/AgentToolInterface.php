<?php

namespace App\Services\Agent\Contracts;

interface AgentToolInterface
{
    /**
     * Unique tool function name exposed to Gemini functionDeclarations.
     */
    public function name(): string;

    /**
     * Human-readable Indonesian label shown in Live Agent Trace.
     */
    public function label(): string;

    /**
     * Gemini API functionDeclaration schema.
     *
     * @return array<string, mixed>
     */
    public function declaration(): array;

    /**
     * Execute the real backend tool logic.
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function execute(array $arguments, array $context = []): array;
}
