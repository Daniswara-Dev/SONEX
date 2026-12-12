<?php

namespace App\Services\Agent;

use App\Services\Agent\Contracts\AgentToolInterface;
use InvalidArgumentException;

class ToolRegistry
{
    /**
     * External side-effect tools are strictly forbidden from LLM-side registration
     * (HITL Security-by-Design). They may only run inside ActionExecutionService
     * after PENDING_APPROVAL -> APPROVED verification.
     *
     * @var list<string>
     */
    public const PRIVILEGED_TOOLS = [
        'generate_invoice_pdf',
        'send_client_email',
    ];

    /**
     * @var array<string, AgentToolInterface>
     */
    private array $tools = [];

    public function register(AgentToolInterface $tool): self
    {
        $name = $tool->name();

        if (in_array($name, self::PRIVILEGED_TOOLS, true)) {
            throw new InvalidArgumentException(
                "Tool privileged [{$name}] dilarang didaftarkan ke Gemini ToolRegistry. Eksekusi wajib melalui ActionExecutionService pasca-approval manusia."
            );
        }

        $this->tools[$name] = $tool;

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    public function get(string $name): AgentToolInterface
    {
        if (! isset($this->tools[$name])) {
            throw new InvalidArgumentException("Tool [{$name}] tidak terdaftar pada ToolRegistry.");
        }

        return $this->tools[$name];
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->tools);
    }

    /**
     * Export Gemini-compatible functionDeclarations array.
     *
     * @return array<int, array<string, mixed>>
     */
    public function declarations(): array
    {
        return array_values(array_map(
            fn (AgentToolInterface $tool) => $tool->declaration(),
            $this->tools
        ));
    }

    /**
     * Execute a registered tool and capture its execution duration in milliseconds.
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $context
     * @return array{tool_name: string, label: string, result: array<string, mixed>, duration_ms: int}
     */
    public function execute(string $name, array $arguments, array $context = []): array
    {
        $tool = $this->get($name);
        $startedAt = hrtime(true);

        $result = $tool->execute($arguments, $context);

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        return [
            'tool_name' => $tool->name(),
            'label' => $tool->label(),
            'result' => $result,
            'duration_ms' => max(1, $durationMs),
        ];
    }
}
