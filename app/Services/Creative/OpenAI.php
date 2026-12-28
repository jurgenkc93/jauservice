<?php

namespace App\Services\Creative;

final class OpenAI implements CreativeProvider
{
    public function body(string $model, string $prompt, string $kind): array
    {
        abort_unless($kind === 'image', 422);

        return ['model' => $model, 'prompt' => $prompt, 'n' => 1, 'quality' => 'low', 'size' => '1024x1536', 'output_format' => 'png'];
    }
}
