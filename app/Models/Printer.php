<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Printer extends Model
{
    protected $fillable = ['name', 'power_kw', 'active'];

    protected function casts(): array
    {
        return [
            'power_kw' => 'float',
            'active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }
}
