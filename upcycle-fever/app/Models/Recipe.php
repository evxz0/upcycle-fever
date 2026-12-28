<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Recipe extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'tool_id',
        'output_icon',
        'description',
        'estimated_utility_value',
        'fun_fact',
        'eco_points',
        'coin_reward',
        'is_locked_by_default',
        'unlock_cost',
        'tier',
    ];

    protected function casts(): array
    {
        return [
            'eco_points'           => 'integer',
            'coin_reward'          => 'integer',
            'is_locked_by_default' => 'boolean',
            'unlock_cost'          => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($recipe) {
            if (empty($recipe->slug)) {
                $recipe->slug = Str::slug($recipe->name) . '-' . Str::random(4);
            }
        });
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Material::class, 'recipe_ingredients')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function userRecipes(): HasMany
    {
        return $this->hasMany(UserRecipe::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_recipes')
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }

    /**
     * Filter resep yang aktif/terbuka untuk pemain tertentu.
     * Resep terkunci (is_locked_by_default = true) hanya muncul jika sudah tercatat di user_recipes.
     */
    public function scopeAvailableForUser(Builder $query, ?int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId) {
            $q->where('is_locked_by_default', false);
            if ($userId) {
                $q->orWhereIn('id', function ($sub) use ($userId) {
                    $sub->select('recipe_id')
                        ->from('user_recipes')
                        ->where('user_id', $userId);
                });
            }
        });
    }

    public function isUnlockedForUser(?int $userId): bool
    {
        if (!$this->is_locked_by_default) {
            return true;
        }

        if (!$userId) {
            return false;
        }

        return UserRecipe::where('user_id', $userId)
            ->where('recipe_id', $this->id)
            ->exists();
    }
}

