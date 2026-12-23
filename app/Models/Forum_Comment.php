<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Forum_Comment extends Model
{
    protected $table = 'forum_comments';

    public const STATUS_PUBLISHED = 'published';
    public const STATUS_FLAGGED = 'flagged';
    public const STATUS_HIDDEN = 'hidden';
    public const STATUS_REMOVED = 'removed';

    protected $fillable = [
        'post_id',
        'user_id',
        'parent_id',
        'content',
        'is_anonymous',
        'status',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Forum_Post::class, 'post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Forum_Report::class, 'comment_id');
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(Forum_Moderation_Log::class, 'comment_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PUBLISHED, self::STATUS_FLAGGED]);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_FLAGGED], true);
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
            self::STATUS_HIDDEN => 'Hidden by Admin',
            self::STATUS_REMOVED => 'Removed by Admin',
            default => ucfirst((string) $this->status),
        };
    }
}