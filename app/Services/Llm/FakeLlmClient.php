<?php

namespace App\Services\Llm;

use App\Services\Sentiment\SentimentAnalysis;

final class FakeLlmClient implements LlmClient
{
    public int $calls = 0;

    public function __construct(
        private readonly SentimentAnalysis $analysis = new SentimentAnalysis('mixed', 0.0, 'llm'),
    ) {}

    public function confirm(string $comment): SentimentAnalysis
    {
        $this->calls++;

        return new SentimentAnalysis($this->analysis->label, $this->analysis->score, 'llm');
    }
}
