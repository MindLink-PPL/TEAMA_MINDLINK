<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounsellingFollowUp extends Model
{
    public const WELLBEING_IMPROVING = 'improving';
    public const WELLBEING_STABLE = 'stable';
    public const WELLBEING_NEEDS_SUPPORT = 'needs_support';
    public const WELLBEING_URGENT = 'urgent';

    protected $table = 'counselling_follow_ups';

    protected $fillable = [
        'counselling_request_id',
        'student_id',
        'counsellor_id',
        'wellbeing_status',
        'follow_up_date',
        'follow_up_outcome',
        'next_follow_up_at',
        'feedback_message',
        'recommendations',
        'is_shared',
        'shared_at',
        'student_reviewed_at',
    ];

    protected $casts = [
        'follow_up_date' => 'date',
        'next_follow_up_at' => 'date',
        'is_shared' => 'boolean',
        'shared_at' => 'datetime',
        'student_reviewed_at' => 'datetime',
    ];

    public function counsellingRequest(): BelongsTo
    {
        return $this->belongsTo(CounsellingRequest::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function counsellor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counsellor_id');
    }

    public function scopeSharedForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('student_id', $studentId)
            ->where('is_shared', true);
    }

    public function getWellbeingLabelAttribute(): string
    {
        return match ($this->wellbeing_status) {
            self::WELLBEING_IMPROVING => 'Improving',
            self::WELLBEING_STABLE => 'Stable',
            self::WELLBEING_NEEDS_SUPPORT => 'Needs Support',
            self::WELLBEING_URGENT => 'Priority Support',
            default => ucfirst(str_replace('_', ' ', (string) $this->wellbeing_status)),
        };
    }

    public function getIsReviewedAttribute(): bool
    {
        return $this->student_reviewed_at !== null;
    }
}