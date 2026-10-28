<?php

use App\Models\Comment;
use App\Services\Llm\FakeLlmClient;
use App\Services\Llm\GeminiLlmClient;
use App\Services\Llm\LlmClient;
use App\Services\Sentiment\KeywordScorer;
use App\Services\Sentiment\SentimentAnalysis;
use App\Services\Sentiment\SentimentAnalyzer;
use Illuminate\Support\Facades\Http;

it('shows the comment inbox to a guest', function () {
    Comment::query()->create(['body' => 'My order was late and arrived damaged.']);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->has('comments', 1)
            ->where('comments.0.body', 'My order was late and arrived damaged.'));
});

it('seeds six comments split across negative, positive, and mixed feedback', function () {
    $this->seed();
    $scorer = app(KeywordScorer::class);
    $labels = Comment::query()
        ->pluck('body')
        ->map(fn (string $body): string => $scorer->score($body)->label)
        ->countBy();

    expect(Comment::query()->count())->toBe(6)
        ->and($labels->get('negative'))->toBe(2)
        ->and($labels->get('positive'))->toBe(2)
        ->and($labels->get('mixed'))->toBe(2);
});

it('binds the fake LLM when no Gemini API key is configured', function () {
    config(['services.gemini.key' => null]);

    expect(app(LlmClient::class))->toBeInstanceOf(FakeLlmClient::class);
});

it('scores a guest comment with keywords and returns HTTP 200', function () {
    $comment = Comment::query()->create(['body' => 'My order was late and arrived damaged.']);
    $fake = new FakeLlmClient(new SentimentAnalysis('positive', 0.9, 'llm'));
    $this->app->instance(LlmClient::class, $fake);

    $this->postJson(route('comments.score', $comment))
        ->assertOk()
        ->assertJsonPath('sentiment.label', 'negative')
        ->assertJsonPath('sentiment.source', 'keyword');

    expect($fake->calls)->toBe(0)
        ->and($comment->sentimentScores()->count())->toBe(1)
        ->and($comment->sentimentScores()->first()->score)->toBe(-1.0);
});

it('uses the fake LLM to confirm mixed comments', function () {
    $comment = Comment::query()->create(['body' => 'The color is blue and the box is square.']);
    $fake = new FakeLlmClient(new SentimentAnalysis('positive', 0.7, 'llm'));
    $this->app->instance(LlmClient::class, $fake);

    $this->postJson(route('comments.score', $comment))
        ->assertOk()
        ->assertJsonPath('sentiment.label', 'positive')
        ->assertJsonPath('sentiment.source', 'llm');

    expect($fake->calls)->toBe(1);
});

it('falls back to the keyword result when the optional LLM fails', function () {
    $failingClient = new class implements LlmClient
    {
        public function confirm(string $comment): SentimentAnalysis
        {
            throw new RuntimeException('Provider unavailable');
        }
    };
    $this->app->instance(LlmClient::class, $failingClient);

    $analysis = app(SentimentAnalyzer::class)->analyze('The color is blue and the box is square.');

    expect($analysis->label)->toBe('mixed')
        ->and($analysis->source)->toBe('keyword');
});

it('uses the configured Gemini model and parses the response', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => '{"label":"negative","score":-0.6}']]]]],
        ]),
    ]);

    $analysis = app(GeminiLlmClient::class)->confirm('Delivery was slow.');

    expect($analysis->label)->toBe('negative')
        ->and($analysis->source)->toBe('llm');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/models/gemini-2.5-flash:generateContent')
        && str_contains($request->body(), 'Delivery was slow.'));
});
