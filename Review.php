<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $author_id
 * @property int $page_id
 * @property string $title
 * @property string $review
 * @property int $stars
 * @property string $review_date
 * @property string $experience_date
 * @property Author $author
 * @property Page $page
 *
 * @property string $created_at
 * @property string $updated_at
 */
class Review extends Model
{
    protected $fillable = [
        'author_id',
        'page_id',
        'title',
        'review',
        'stars',
        'review_date',
        'experience_date',
    ];

    /**
     * @return BelongsTo
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /**
     * @return BelongsTo
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}