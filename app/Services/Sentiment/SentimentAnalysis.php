<?php

namespace App\Services\Sentiment;

final readonly class SentimentAnalysis
{
    public function __construct(
        public string $label,
        public float $score,
        public string $source,
    ) {}
}
