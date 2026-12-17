<?php

declare(strict_types=1);

namespace Joseph\Agent\Tools;

use Joseph\Agent\AgentContext;

interface AgentTool
{
    public function name(): string;

    public function description(): string;

    public function inputSchema(): array;

    public function mutates(): bool;

    public function destructive(): bool;

    /** internal | mcp | skill */
    public function source(): string;

    /** never | writes | always: only meaningful for external (mcp) tools */
    public function approvalMode(): string;

    /** @return array{text:string,isError:bool} */
    public function execute(array $args, AgentContext $ctx): array;
}
