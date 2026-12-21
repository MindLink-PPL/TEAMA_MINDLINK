<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'hidden_by_admin',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'hidden_by_admin' => 'boolean',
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

    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'forum_saved_posts', 'post_id', 'user_id')
            ->withPivot('saved_at');
    }

    /**
     * Posts visible in the public student catalog (published or marked under review).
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

    public function isHiddenByAdmin(): bool
    {
        return $this->status === self::STATUS_HIDDEN && (bool) $this->hidden_by_admin;
    }

    public function isHiddenByOwner(): bool
    {
        return $this->status === self::STATUS_HIDDEN && ! $this->hidden_by_admin;
    }

    public function isRemoved(): bool
    {
        return $this->status === self::STATUS_REMOVED;
    }

    public function isUnderReview(): bool
    {
        return $this->status === self::STATUS_FLAGGED;
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_FLAGGED], true);
    }

    /**
     * Owners can still view their own hidden posts (whether hidden by themselves or by an admin),
     * while removed posts stay locked in Your Forum Library.
     */
    public function canBeViewedBy(?User $user): bool
    {
        if ($this->isPubliclyVisible()) {
            return true;
        }

        if ($this->status === self::STATUS_HIDDEN && $user && $this->user_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Only the post owner can edit, and only when the post has not been hidden or removed by an admin.
     */
    public function canBeEditedBy(?User $user): bool
    {
        if (! $user || $this->user_id !== $user->id) {
            return false;
        }

        return ! $this->isHiddenByAdmin() && ! $this->isRemoved();
    }

    public function getDisplayAuthorAttribute(): string
    {
        if ($this->is_anonymous) {
            return 'Anonymous Student';
        }

        return $this->user?->name ?? 'Unknown Student';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_FLAGGED => 'Under Review by Admin',
            self::STATUS_HIDDEN => $this->hidden_by_admin ? 'Hidden by Admin' : 'Hidden',
            self::STATUS_REMOVED => 'Removed by Admin',
            default => ucfirst((string) $this->status),
        };
    }
}