<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Forum_Report extends Model
{
    protected $table = 'forum_reports';

    public const STATUS_PENDING = 'pending';
    public const STATUS_REVIEWED = 'reviewed';
    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'reporter_id',
        'post_id',
        'comment_id',
        'reason',
        'status',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Forum_Post::class, 'post_id');
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Forum_Comment::class, 'comment_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function getContentTypeLabelAttribute(): string
    {
        return $this->comment_id ? 'Comment' : 'Forum';
    }

    public function getTargetAuthorAttribute(): ?User
    {
        return $this->comment?->user ?? $this->post?->user;
    }

    public function getTargetIsAnonymousAttribute(): bool
    {
        return (bool) ($this->comment?->is_anonymous ?? $this->post?->is_anonymous ?? false);
    }

    public function getTargetStatusLabelAttribute(): string
    {
        return $this->comment?->status_label ?? $this->post?->status_label ?? 'Unknown';
    }
}