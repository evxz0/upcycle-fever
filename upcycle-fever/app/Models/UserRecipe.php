<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRecipe extends Model
{
    protected $table = 'user_recipes';

    protected $fillable = [
        'user_id',
        'recipe_id',
        'unlocked_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id'     => 'integer',
            'recipe_id'   => 'integer',
            'unlocked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}

