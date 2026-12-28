<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
        'last_seen_at',
        'coins',
        'eco_points',
        'xp',
        'preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'last_login_at'     => 'datetime',
            'last_seen_at'      => 'datetime',
            'is_active'         => 'boolean',
            'coins'             => 'integer',
            'eco_points'        => 'integer',
            'xp'                => 'integer',
            'preferences'       => 'array',   // JSON column untuk avatar, sound_enabled, graphic_quality
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPlayer(): bool
    {
        return $this->role === 'player';
    }

    public function inventoryItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function inventories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function materials(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Material::class, 'inventory_items')
            ->wherePivot('item_type', 'material')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function userAchievements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    public function achievements(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
            ->withPivot('achieved_at')
            ->withTimestamps();
    }

    public function userTools(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserTool::class);
    }

    public function tools(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Tool::class, 'user_tools')
            ->withPivot(['level', 'upgraded_at'])
            ->withTimestamps();
    }

    public function userRecipes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserRecipe::class);
    }

    public function unlockedRecipes(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Recipe::class, 'user_recipes')
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }
}
