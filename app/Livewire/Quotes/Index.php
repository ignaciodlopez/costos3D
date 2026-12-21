<?php

namespace App\Livewire\Quotes;

use App\Models\Quote;
use App\Models\Setting;
use App\Services\FileSaver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Historial · Costos3D')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'desde', except: '')]
    public string $dateFrom = '';

    #[Url(as: 'hasta', except: '')]
    public string $dateTo = '';

    public function updated($property): void
    {
        if (in_array($property, ['search', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function delete(Quote $quote): void
    {
        $quote->delete();
        session()->flash('status', "Cotización «{$quote->part_name}» eliminada.");
    }

    private function query(): Builder
    {
        $tz = Setting::get('timezone') ?: 'UTC';

        return Quote::query()
            ->when(trim($this->search) !== '', function (Builder $q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn (Builder $q) => $q
                    ->where('part_name', 'like', $term)
                    ->orWhere('client', 'like', $term)
                    ->orWhere('notes', 'like', $term));
            })
            // Las fechas se guardan en UTC; el filtro se escribe en hora local.
            ->when($this->validDate($this->dateFrom), fn (Builder $q) => $q->where(
                'created_at', '>=', CarbonImmutable::parse($this->dateFrom, $tz)->startOfDay()->utc()
            ))
            ->when($this->validDate($this->dateTo), fn (Builder $q) => $q->where(
                'created_at', '<=', CarbonImmutable::parse($this->dateTo, $tz)->endOfDay()->utc()
            ))
            ->latest('id');
    }

    private function validDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);
    }

    public function exportCsv()
    {
        $rows = $this->query()->get();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // BOM: Excel abre bien los acentos
        $headers = ['N°', 'Fecha', 'Pieza', 'Cliente', 'Impresora', 'Filamento', 'Peso (g)', 'Minutos',
            'Consumo (kW)', 'Precio kg', 'Valor kWh', 'Amortización %', 'Otros %', 'Utilidad %',
            'Energía', 'Material', 'Costo base', 'Con amortización', 'Con otros', 'Precio final', 'Notas'];
        fputcsv($handle, $headers, ';');

        foreach ($rows as $q) {
            fputcsv($handle, [
                $q->id, local_datetime($q->created_at), $q->part_name, $q->client, $q->printer_name, $q->filament_name,
                $this->decimal($q->weight_grams), $q->minutes, $this->decimal($q->power_kw), $this->decimal($q->price_per_kg),
                $this->decimal($q->kwh_price), $this->decimal($q->amortization_pct), $this->decimal($q->other_pct),
                $this->decimal($q->profit_pct), $this->decimal($q->energy_cost), $this->decimal($q->material_cost),
                $this->decimal($q->base_cost), $this->decimal($q->with_amortization), $this->decimal($q->with_other),
                $this->decimal($q->final_price), $q->notes,
            ], ';');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $result = app(FileSaver::class)->save('cotizaciones-'.now()->format('Y-m-d').'.csv', $csv, 'CSV (Excel)', ['csv']);

        if (is_string($result)) {
            session()->flash('status', 'Historial exportado.');
            $this->redirectRoute('quotes.index', navigate: true);

            return null;
        }

        return $result;
    }

    /** Número con coma decimal para que Excel en español lo reconozca. */
    private function decimal(float $value): string
    {
        return str_replace('.', ',', (string) round($value, 4));
    }

    public function render()
    {
        $query = $this->query();

        return view('livewire.quotes.index', [
            'quotes' => (clone $query)->paginate(15),
            'total' => (clone $query)->count(),
        ]);
    }
}
