<?php

namespace App\Services\Creative;

final class Gemini implements CreativeProvider
{
    public function body(string $model, string $prompt, string $kind): array
    {
        return [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => $kind === 'image'
                ? ['responseModalities' => ['IMAGE'], 'imageConfig' => ['aspectRatio' => '4:5', 'imageSize' => '1K']]
                : ['responseMimeType' => 'application/json', 'maxOutputTokens' => 4096],
        ];
    }
}
