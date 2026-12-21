<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Forum_Moderation_Log extends Model
{
    protected $table = 'forum_moderation_logs';

    public const ACTION_FLAGGED = 'flagged';
    public const ACTION_HIDDEN = 'hidden';
    public const ACTION_RESTORED = 'restored';
    public const ACTION_REMOVED = 'removed';
    public const ACTION_DISMISSED_REPORT = 'dismissed_report';

    protected $fillable = [
        'admin_id',
        'post_id',
        'comment_id',
        'action',
        'reason',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Forum_Post::class, 'post_id');
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Forum_Comment::class, 'comment_id');
    }
}