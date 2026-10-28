<?php

use App\Services\Sentiment\KeywordScorer;

it('scores a late and damaged comment as negative from keywords', function () {
    $analysis = (new KeywordScorer)->score('My order was late and the item arrived damaged.');

    expect($analysis->label)->toBe('negative')
        ->and($analysis->score)->toBe(-1.0)
        ->and($analysis->source)->toBe('keyword');
});

it('keeps comments without a clear keyword signal mixed', function () {
    $analysis = (new KeywordScorer)->score('The color is blue and the box is square.');

    expect($analysis->label)->toBe('mixed')
        ->and($analysis->score)->toBe(0.0);
});

it('balances positive and negative signals for mixed feedback', function () {
    $analysis = (new KeywordScorer)->score('Lovely product, but the package was damaged.');

    expect($analysis->label)->toBe('mixed')
        ->and($analysis->score)->toBe(0.0);
});
