<?php

namespace App\Models;

use Database\Factories\PrinterFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $power_kw Decimal como string ("0.3500")
 * @property bool $active
 */
class Printer extends Model
{
    /** @use HasFactory<PrinterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'power_kw', 'active'];

    protected function casts(): array
    {
        return [
            'power_kw' => 'decimal:4',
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
     * Las activas, más una en particular aunque esté inactiva (por ejemplo, al recotizar).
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
}
