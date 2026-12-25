<?php

namespace App\Services\Memory;

interface MemoryIndex
{
    /** @return array<string, array{fingerprint: ?string, confirmed: bool, retired_at: ?string}> */
    public function entries(int $scope): array;

    /** Apply a delta inside the caller's transaction. */
    public function apply(int $scope, array $write, array $retire, bool $rebuild): void;
}
