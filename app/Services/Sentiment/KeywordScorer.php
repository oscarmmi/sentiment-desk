<?php

namespace App\Services\Sentiment;

final class KeywordScorer
{
    /** @var list<string> */
    private const POSITIVE_WORDS = [
        'amazing', 'beautiful', 'best', 'brilliant', 'comfortable', 'excellent', 'fantastic',
        'good', 'great', 'happy', 'love', 'lovely', 'perfect', 'quality', 'recommend',
        'reliable', 'sturdy', 'wonderful', 'worth',
    ];

    /** @var list<string> */
    private const NEGATIVE_WORDS = [
        'awful', 'bad', 'broken', 'crushed', 'damaged', 'disappointed', 'disappointing',
        'fail', 'faulty', 'late', 'lost', 'missing', 'poor', 'slow', 'terrible', 'unhappy',
        'waste', 'worst',
    ];

    public function score(string $text): SentimentAnalysis
    {
        preg_match_all("~[\\p{L}\\p{N}']+~u", mb_strtolower($text), $matches);
        $words = $matches[0];
        $positive = count(array_intersect($words, self::POSITIVE_WORDS));
        $negative = count(array_intersect($words, self::NEGATIVE_WORDS));
        $total = $positive + $negative;
        $score = $total === 0 ? 0.0 : ($positive - $negative) / $total;
        $label = match (true) {
            $score <= -0.2 => 'negative',
            $score >= 0.2 => 'positive',
            default => 'mixed',
        };

        return new SentimentAnalysis($label, $score, 'keyword');
    }
}
