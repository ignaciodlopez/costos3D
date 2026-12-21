<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Filament extends Model
{
    protected $fillable = ['name', 'type', 'brand', 'price_per_kg', 'active'];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'float',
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

    public function label(): string
    {
        return collect([$this->name, $this->brand ? "({$this->brand})" : null])->filter()->implode(' ');
    }
}
