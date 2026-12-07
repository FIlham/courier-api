<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'email', 'phone', 'level',
        'vehicle_type', 'vehicle_plate', 'city', 'is_active',
    ];

    protected function casts(): array
    {
        return ['level' => 'integer', 'is_active' => 'boolean'];
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $words = preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $query->where('name', 'like', '%'.$word.'%');
        }

        return $query;
    }

    public function scopeLevels(Builder $query, array $levels): Builder
    {
        return $levels ? $query->whereIn('level', $levels) : $query;
    }
}
