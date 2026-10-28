<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentimentScore extends Model
{
    protected $fillable = ['comment_id', 'label', 'score', 'source'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }

    /** @return BelongsTo<Comment, $this> */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }
}
