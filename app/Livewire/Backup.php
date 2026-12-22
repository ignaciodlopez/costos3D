<?php

namespace App\Livewire;

use App\Models\Filament;
use App\Models\Printer;
use App\Models\Quote;
use App\Services\DatabaseBackup;
use App\Services\FileSaver;
use App\Support\QuoteDraft;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

#[Title('Copia de seguridad · Costos3D')]
class Backup extends Component
{
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    #[Validate(['required', 'file', 'max:51200'], as: 'archivo de copia')]
    public $file = null;

    public function export(DatabaseBackup $backup, FileSaver $saver): ?StreamedResponse
    {
        try {
            $result = $saver->save(
                'costos3d-copia-'.now()->format('Y-m-d').'.sqlite',
                $backup->export(),
                'Copia de Costos3D',
                ['sqlite'],
            );
        } catch (Throwable $e) {
            Log::error('No se pudo exportar la copia de seguridad.', ['exception' => $e::class]);
            $this->dispatch('notify', message: 'No se pudo guardar la copia. Probá en otra carpeta.', type: 'error');

            return null;
        }

        if (is_string($result)) {
            $this->dispatch('notify', message: 'Copia guardada en '.$result);

            return null;
        }

        return $result;
    }

    public function restore(DatabaseBackup $backup): void
    {
        $this->validate();

        try {
            $counts = $backup->restore($this->file->getRealPath());
        } catch (RuntimeException $e) {
            // Mensajes pensados para la persona: "no es una copia de Costos3D", "faltan tablas".
            $this->addError('file', $e->getMessage());

            return;
        } catch (Throwable $e) {
            Log::error('No se pudo restaurar la copia de seguridad.', ['exception' => $e::class]);
            $this->dispatch('notify', message: 'No se pudo restaurar la copia. Tus datos actuales no se modificaron.', type: 'error');

            return;
        }

        $this->file->delete();
        $this->file = null;

        // Los ids del borrador pertenecían a los datos anteriores: no se arrastran a los nuevos.
        QuoteDraft::forget();

        $this->dispatch('notify', message: sprintf(
            'Copia restaurada: %d cotizaciones, %d impresoras y %d filamentos.',
            $counts['quotes'], $counts['printers'], $counts['filaments'],
        ));
    }

    public function render(): View
    {
        return view('livewire.backup', [
            'current' => [
                'quotes' => Quote::query()->count(),
                'printers' => Printer::query()->count(),
                'filaments' => Filament::query()->count(),
            ],
        ]);
    }
}
