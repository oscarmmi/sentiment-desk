<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Comment extends Model
{
    protected $fillable = ['body'];

    /** @return HasMany<SentimentScore, $this> */
    public function sentimentScores(): HasMany
    {
        return $this->hasMany(SentimentScore::class);
    }

    /** @return HasOne<SentimentScore, $this> */
    public function latestSentimentScore(): HasOne
    {
        return $this->hasOne(SentimentScore::class)->latestOfMany();
    }
}
