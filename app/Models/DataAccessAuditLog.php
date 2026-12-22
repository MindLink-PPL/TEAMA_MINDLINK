<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataAccessAuditLog extends Model
{
    use HasFactory;

    protected $table = 'data_access_audit_logs';

    protected $fillable = [
        'actor_id',
        'actor_role',
        'actor_label',
        'action',
        'resource_type',
        'resource_ref',
        'outcome',
        'http_method',
        'route_name',
        'ip_address',
        'user_agent',
        'context_summary',
        'accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'accessed_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
