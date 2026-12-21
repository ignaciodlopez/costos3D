<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value')->nullable();
            $table->timestamps();
        });

        Schema::create('printers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('power_kw', 10, 4);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('filaments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->nullable();
            $table->string('brand')->nullable();
            $table->decimal('price_per_kg', 14, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('part_name');
            $table->string('client')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('printer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('filament_id')->nullable()->constrained()->nullOnDelete();
            // Nombres copiados, para que el historial siga legible si se borra la impresora o el filamento.
            $table->string('printer_name')->nullable();
            $table->string('filament_name')->nullable();

            $table->decimal('weight_grams', 12, 2);
            $table->unsignedInteger('minutes');

            // Copia de los parámetros vigentes al momento de cotizar.
            $table->decimal('power_kw', 10, 4);
            $table->decimal('price_per_kg', 14, 2);
            $table->decimal('kwh_price', 14, 4);
            $table->decimal('amortization_pct', 8, 2);
            $table->decimal('other_pct', 8, 2);
            $table->decimal('profit_pct', 8, 2);

            // Resultados.
            $table->decimal('energy_cost', 16, 4);
            $table->decimal('material_cost', 16, 4);
            $table->decimal('base_cost', 16, 4);
            $table->decimal('with_amortization', 16, 4);
            $table->decimal('with_other', 16, 4);
            $table->decimal('final_price', 16, 4);

            $table->timestamps();
        });

        // Valores iniciales tomados de ARTILLERY.xlsx. Van en la migración (no en un seeder)
        // para que la app instalada arranque configurada sin pasos manuales.
        $now = now();

        DB::table('settings')->insert(collect([
            'kwh_price' => '277',
            'amortization_pct' => '40',
            'other_pct' => '40',
            'profit_pct' => '100',
            'currency_symbol' => '$',
            'decimals' => '0',
            'timezone' => 'America/Argentina/Buenos_Aires',
        ])->map(fn ($value, $key) => [
            'key' => $key, 'value' => $value, 'created_at' => $now, 'updated_at' => $now,
        ])->values()->all());

        DB::table('printers')->insert([
            'name' => 'Artillery', 'power_kw' => 0.35, 'active' => true,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::table('filaments')->insert([
            'name' => 'PLA genérico', 'type' => 'PLA', 'brand' => null, 'price_per_kg' => 23000,
            'active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('filaments');
        Schema::dropIfExists('printers');
        Schema::dropIfExists('settings');
    }
};
