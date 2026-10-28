<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Services\Sentiment\SentimentAnalyzer;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class CommentController extends Controller
{
    public function index(): Response
    {
        $comments = Comment::query()
            ->with('latestSentimentScore')
            ->latest('id')
            ->get()
            ->map(fn (Comment $comment): array => [
                'id' => $comment->id,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
                'sentiment' => $comment->latestSentimentScore === null ? null : [
                    'label' => $comment->latestSentimentScore->label,
                    'score' => $comment->latestSentimentScore->score,
                    'source' => $comment->latestSentimentScore->source,
                ],
            ]);

        return Inertia::render('Welcome', ['comments' => $comments]);
    }

    public function score(Comment $comment, SentimentAnalyzer $analyzer): JsonResponse
    {
        $analysis = $analyzer->analyze($comment->body);

        $comment->sentimentScores()->create([
            'label' => $analysis->label,
            'score' => $analysis->score,
            'source' => $analysis->source,
        ]);

        return response()->json([
            'sentiment' => [
                'label' => $analysis->label,
                'score' => $analysis->score,
                'source' => $analysis->source,
            ],
        ]);
    }
}
