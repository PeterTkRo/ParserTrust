<?php

use Illuminate\Database\Eloquent\Collection;
use \Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $url
 * @property string $last_review_time
 * @property Collection<Review> $reviews
 *
 * @property string $created_at
 * @property string $updated_at
 */
class Page extends Model
{
    protected $fillable = [
        'url',
        'last_review_time'
    ];
    /**
     * @return HasMany
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}