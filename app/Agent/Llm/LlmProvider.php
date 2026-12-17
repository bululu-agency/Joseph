<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

interface LlmProvider
{
    /** @throws LlmException */
    public function complete(LlmRequest $request): LlmResponse;

    /** @return string[] @throws LlmException */
    public function listModels(): array;

    /** @return array{ok:bool,error:?string,models:int} */
    public function test(): array;
}
