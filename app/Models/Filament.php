<?php

namespace App\Models;

use Database\Factories\FilamentFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $type
 * @property string|null $brand
 * @property string $price_per_kg Decimal como string ("23000.00")
 * @property bool $active
 */
class Filament extends Model
{
    /** @use HasFactory<FilamentFactory> */
    use HasFactory;

    public const TYPES = ['PLA', 'PLA+', 'PETG', 'ABS', 'ASA', 'TPU', 'Nylon', 'PC', 'Otro'];

    protected $fillable = ['name', 'type', 'brand', 'price_per_kg', 'active'];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * Los activos, más uno en particular aunque esté inactivo (por ejemplo, al recotizar).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function activeOr(Builder $query, ?int $id): void
    {
        $query->where(fn (Builder $q) => $q->where('active', true)->orWhere('id', $id));
    }

    /** @return HasMany<Quote, $this> */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function label(): string
    {
        return $this->brand ? "{$this->name} ({$this->brand})" : $this->name;
    }
}
