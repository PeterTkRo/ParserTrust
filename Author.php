<?php

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $user_id
 * @property string $avatar
 * @property string $country
 * @property int $reviews_count
 * @property Collection<Review> $reviews
 *
 * @property string $created_at
 * @property string $updated_at
 */
class Author extends Model
{
    protected $fillable = [
        'name',
        'user_id',
        'avatar',
        'country',
        'reviews_count',
    ];

    /**
     * @return HasMany
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}