<?php

use App\Livewire\Backup;
use App\Livewire\Calculator;
use App\Livewire\FilamentManager;
use App\Livewire\PrinterManager;
use App\Livewire\Quotes;
use App\Livewire\SettingsForm;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Calculator::class)->name('calculator');
Route::livewire('/cotizaciones', Quotes\Index::class)->name('quotes.index');
Route::livewire('/cotizaciones/{quote}', Quotes\Show::class)->name('quotes.show');
Route::livewire('/impresoras', PrinterManager::class)->name('printers');
Route::livewire('/filamentos', FilamentManager::class)->name('filaments');
Route::livewire('/configuracion', SettingsForm::class)->name('settings');
Route::livewire('/copia-de-seguridad', Backup::class)->name('backup');
