<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

final class QuotaExceeded extends \RuntimeException
{
    public function __construct(
        public readonly string $scope,
        public readonly int $limit,
        public readonly int $used,
        public readonly string $resetsAt
    ) {
        parent::__construct('Token quota exceeded (' . $scope . ')');
    }

    public function meta(): array
    {
        return ['scope' => $this->scope, 'limit' => $this->limit, 'used' => $this->used, 'resets_at' => $this->resetsAt];
    }
}
