<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WasteCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $category) {
            if (empty($category->slug)) {
                $base = Str::slug($category->name) ?: 'kategori';
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . (++$i);
                }
                $category->slug = $slug;
            }
        });
    }

    /**
     * Pastikan 5 kategori sampah bawaan tersedia saat tabel masih kosong.
     */
    public static function ensureDefaults(): Collection
    {
        if (static::count() === 0) {
            $defaults = [
                ['name' => 'Plastik',       'slug' => 'plastik',       'icon' => '🧴', 'description' => 'PET, HDPE, Sachet',            'sort_order' => 1],
                ['name' => 'Kertas/Karton', 'slug' => 'kertas-karton', 'icon' => '📦', 'description' => 'Karton, Box, Koran',           'sort_order' => 2],
                ['name' => 'Logam',         'slug' => 'logam',         'icon' => '🥫', 'description' => 'Aluminium, Tutup Kaleng',      'sort_order' => 3],
                ['name' => 'Tekstil',       'slug' => 'tekstil',       'icon' => '🧵', 'description' => 'Denim, Katun, Perca',          'sort_order' => 4],
                ['name' => 'Kaca',          'slug' => 'kaca',          'icon' => '🍾', 'description' => 'Botol Sirup, Toples, Beling',  'sort_order' => 5],
            ];

            foreach ($defaults as $row) {
                static::firstOrCreate(['name' => $row['name']], $row);
            }
        }

        return static::orderBy('sort_order')->orderBy('id')->get();
    }
}
