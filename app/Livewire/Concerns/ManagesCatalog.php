<?php

namespace App\Livewire\Concerns;

/**
 * Comportamiento compartido por las pantallas de Impresoras y Filamentos:
 * mostrar u ocultar el formulario, crear, editar, cancelar y avisar el resultado.
 *
 * Requiere que el componente defina la propiedad $form (un Livewire\Form con
 * edit() y save()).
 */
trait ManagesCatalog
{
    public bool $showForm = false;

    public function create(): void
    {
        $this->form->reset();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->form->reset();
        $this->resetValidation();
        $this->showForm = false;
    }

    /** Cierra el formulario y avisa el resultado sin recargar la pantalla. */
    protected function finish(string $message): void
    {
        $this->cancel();
        $this->dispatch('notify', message: $message);
    }
}
