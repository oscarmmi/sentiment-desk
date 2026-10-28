<?php

namespace App\Services\Llm;

use App\Services\Sentiment\SentimentAnalysis;

interface LlmClient
{
    public function confirm(string $comment): SentimentAnalysis;
}
