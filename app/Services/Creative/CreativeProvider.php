<?php

namespace App\Services\Creative;

interface CreativeProvider
{
    /** Prepare a bounded request. Transport and credentials belong to n8n. */
    public function body(string $model, string $prompt, string $kind): array;
}
