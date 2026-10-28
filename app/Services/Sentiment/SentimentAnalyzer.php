<?php

namespace App\Services\Sentiment;

use App\Services\Llm\LlmClient;
use Throwable;

final class SentimentAnalyzer
{
    public function __construct(
        private readonly KeywordScorer $keywordScorer,
        private readonly LlmClient $llmClient,
    ) {}

    public function analyze(string $text): SentimentAnalysis
    {
        $keywordAnalysis = $this->keywordScorer->score($text);

        if ($keywordAnalysis->label !== 'mixed') {
            return $keywordAnalysis;
        }

        try {
            $confirmation = $this->llmClient->confirm($text);

            return new SentimentAnalysis($confirmation->label, $confirmation->score, 'llm');
        } catch (Throwable) {
            // The baseline is always available, even if the optional provider times out or fails.
            return $keywordAnalysis;
        }
    }
}
