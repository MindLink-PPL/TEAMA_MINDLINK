<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformedConsent extends Model
{
    public const CURRENT_VERSION = '2026-v1';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_REVOKED = 'revoked';

    protected $table = 'informed_consents';

    protected $fillable = [
        'user_id',
        'policy_version',
        'status',
        'agreed_at',
        'withdrawn_at',
        'revoked_at',
        'admin_notes',
    ];

    protected $casts = [
        'agreed_at' => 'datetime',
        'withdrawn_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function currentFor(User $user): ?self
    {
        return static::where('user_id', $user->id)
            ->where('policy_version', self::CURRENT_VERSION)
            ->first();
    }

    public function getStudentIdAttribute(): string
    {
        return $this->attributes['student_id']
            ?? ($this->user ? ($this->user->name . ' (ST-' . (180 + $this->user_id) . ')') : ('ST-' . (180 + ($this->user_id ?? $this->id))));
    }

    public function getIsAgreedAttribute(): bool
    {
        return $this->status === self::STATUS_ACTIVE && ! empty($this->agreed_at);
    }
}