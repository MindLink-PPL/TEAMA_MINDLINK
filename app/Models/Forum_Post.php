<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Forum_Post extends Model
{
    protected $table = 'forum_posts';

    public const STATUS_PUBLISHED = 'published';
    public const STATUS_FLAGGED = 'flagged';
    public const STATUS_HIDDEN = 'hidden';
    public const STATUS_REMOVED = 'removed';

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'content',
        'is_anonymous',
        'status',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Forum_Category::class, 'category_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Forum_Comment::class, 'post_id');
    }

    public function topLevelComments(): HasMany
    {
        return $this->hasMany(Forum_Comment::class, 'post_id')
            ->whereNull('parent_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Forum_Report::class, 'post_id');
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(Forum_Moderation_Log::class, 'post_id');
    }

    /**
     * Posts visible in the student feed (published or flagged pending admin review).
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PUBLISHED, self::STATUS_FLAGGED]);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeByCategory(Builder $query, int|string|null $category): Builder
    {
        if (empty($category)) {
            return $query;
        }

        if (is_numeric($category)) {
            return $query->where('category_id', (int) $category);
        }

        return $query->whereHas('category', function (Builder $q) use ($category) {
            $q->where('slug', $category);
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('content', 'like', "%{$term}%");
        });
    }

    public function getDisplayAuthorAttribute(): string
    {
        if ($this->is_anonymous) {
            return 'Anonymous Student';
        }

        return $this->user?->name ?? 'Unknown Student';
    }
}