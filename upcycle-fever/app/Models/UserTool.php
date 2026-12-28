<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserTool extends Model
{
    protected $table = 'user_tools';

    protected $fillable = [
        'user_id',
        'tool_id',
        'level',
        'upgraded_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id'     => 'integer',
            'tool_id'     => 'integer',
            'level'       => 'integer',
            'upgraded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }
}

