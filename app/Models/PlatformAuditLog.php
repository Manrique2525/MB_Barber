<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformAuditLog extends Model
{
    protected $table = 'platform_audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'actor_user_id',
        'actor_platform_admin_id',
        'actor_role',
        'action',
        'module',
        'result',
        'entity_type',
        'entity_id',
        'request_id',
        'ip_address',
        'user_agent',
        'session_fingerprint',
        'context',
        'before',
        'after',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'before' => 'array',
            'after' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
