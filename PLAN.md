# Plan: Costos3D, app de escritorio para Windows con NativePHP

> **Estado (20/12/2026): fases 0 a 5 implementadas.** Ver README.md para uso y build.
> Cambios respecto del plan: Livewire 4 (no 3), PHPUnit en lugar de Pest, PHP 8.4 portátil en `C:\php84`
> (NativePHP Desktop 2 exige PHP 8.3 o más), exportación CSV del historial adelantada desde la v1.1,
> y dos variantes de PDF (para el cliente y con desglose).

App de escritorio para calcular el costo de una impresión 3D FDM. Replica la lógica de `ARTILLERY.xlsx` y le suma gestión de impresoras y filamentos y un historial de cotizaciones.

---

## 1. Qué hace el Excel (fuente de verdad)

**Variables iniciales (configuración)**

| Celda | Variable | Valor ejemplo | Unidad |
|---|---|---|---|
| D7 | Consumo de la impresora funcionando | 0,35 | kW |
| D8 | Valor de 1 kg de filamento | 23.000 | $/kg |
| D9 | Valor del kWh | 277 | $/kWh |
| D10 | Amortización y mantención | 0,40 | % (40 %) |
| D11 | Otras variables (post-producción) | 0,40 | % (40 %) |
| D12 | Utilidad | 1,00 | % (100 %) |

**Variables del modelo (entrada por pieza)**

| Celda | Variable | Valor ejemplo |
|---|---|---|
| D15 | Peso de la impresión | 400 g |
| D16 | Tiempo de impresión | 960 min |

**Fórmulas (los porcentajes se acumulan, cada uno se aplica sobre el resultado anterior)**

```
D20  costo_base      = (minutos/60 × kW × $kWh) + (gramos/1000 × $kg)
D21  con_amortizacion = D20 × (1 + amortizacion)
D22  con_otros        = D21 × (1 + otros)
D23  precio_final     = D22 × (1 + utilidad)
```

**Resultado esperado con los valores de ejemplo** (va a ser el test de referencia):

| Concepto | Valor |
|---|---|
| Energía | 1.551,20 |
| Material | 9.200,00 |
| D20 Costo sin amortización | 10.751,20 |
| D21 Con amortización/mantención | 15.051,68 |
| D22 Con otras variables | 21.072,352 |
| D23 Precio con utilidad | 42.144,704 |

---

## 2. Stack

| Capa | Tecnología | Por qué |
|---|---|---|
| Framework | **Laravel 12** | Lo que pide NativePHP; ya lo usás en Gaviota, FunesPOS, etc. |
| Escritorio | **NativePHP Desktop** (Electron) | Genera un `.exe` instalable para Windows con PHP incluido |
| UI reactiva | **Livewire 3** | Recalcula en vivo mientras escribís, sin escribir JS |
| Estilos | **Tailwind CSS 4** (Vite) | |
| Base de datos | **SQLite** (local, incluida) | NativePHP la configura sola en la carpeta de datos del usuario |
| Tests | **Pest** | |
| PDF (fase 4) | `barryvdh/laravel-dompdf` | Exportar cotizaciones |

**Requisitos de entorno, a verificar al arrancar:**
- PHP: hoy tenés 8.2.12 (XAMPP). Revisar la versión mínima de la versión actual de NativePHP Desktop. Si pide 8.3+, instalar un PHP aparte (no el de XAMPP) o actualizar.
- Node.js: ya instalado. Composer: ya instalado.
- Extensiones PHP: `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo`, `zip`. Hay que habilitarlas en `C:\xampp\php\php.ini` si faltan.

---

## 3. Modelo de datos

```
settings              (clave/valor, una sola fila lógica)
  - precio_kwh              decimal   277
  - amortizacion_pct        decimal   0.40
  - otros_pct               decimal   0.40
  - utilidad_pct            decimal   1.00
  - moneda_simbolo          string    "$"
  - decimales               int       0

printers
  - id, nombre ("Artillery Sidewinder X2"), consumo_kw (0.35), activa, timestamps

filaments
  - id, nombre ("PLA Negro"), tipo (PLA/PETG/ABS/TPU…), marca, precio_kg (23000), activo, timestamps

quotes   (historial de cotizaciones)
  - id, nombre_pieza, cliente (nullable), notas (nullable)
  - printer_id, filament_id                ← referencia
  - peso_g, minutos
  - snapshot de parámetros usados: consumo_kw, precio_kg, precio_kwh,
    amortizacion_pct, otros_pct, utilidad_pct
  - resultados: costo_energia, costo_material, costo_base,
    con_amortizacion, con_otros, precio_final
  - timestamps
```

> En `quotes` se guarda una **copia de los parámetros**. Así, si mañana sube el filamento o la luz, las cotizaciones viejas siguen mostrando lo que se cotizó en su momento.

**Datos iniciales (seeder):** una impresora "Artillery" de 0,35 kW, un filamento "PLA genérico" a 23.000/kg y los porcentajes del Excel.

---

## 4. Arquitectura

```
app/
  Services/CostCalculator.php     ← lógica pura, sin BD (replica el Excel)
  DTO/CostInput.php, CostBreakdown.php
  Models/Printer.php, Filament.php, Quote.php, Setting.php
  Livewire/
    Calculator.php                ← pantalla principal
    Quotes/Index.php, Show.php    ← historial
    Printers/Manager.php          ← CRUD impresoras
    Filaments/Manager.php         ← CRUD filamentos
    Settings/Form.php             ← tarifas y porcentajes
  Providers/NativeAppServiceProvider.php  ← ventana, menú, tamaño
```

`CostCalculator::calculate(CostInput $in): CostBreakdown` es la única fuente de verdad del cálculo. La usan Livewire, los tests y el PDF.

---

## 5. Pantallas

1. **Calculadora** (pantalla de inicio)
   - Selector de impresora y de filamento (con "valor manual" para cargar un precio puntual).
   - Peso en gramos, y tiempo en **horas + minutos** (el slicer muestra "16 h 0 min", no 960 min). Internamente se guarda en minutos.
   - Los porcentajes vienen de la configuración, con opción de ajustarlos solo para esa pieza (por ejemplo, más utilidad si es una pieza riesgosa, como sugiere el Excel).
   - Panel de resultados en vivo: energía, material, costo base, con amortización, con otros y **precio final** destacado.
   - Botón "Guardar cotización" (nombre de pieza, cliente y notas opcionales).
   - Debajo de cada campo, la ayuda de la columna "Otra descripción" del Excel.
2. **Historial**: tabla con búsqueda y filtros por fecha o cliente. Ver detalle, duplicar ("recotizar con precios actuales"), borrar y exportar a PDF.
3. **Impresoras**: alta, baja y modificación (nombre, consumo kW).
4. **Filamentos**: alta, baja y modificación (nombre, tipo, marca, precio/kg).
5. **Configuración**: precio kWh, % amortización, % otros, % utilidad, moneda y decimales.

Navegación con una barra lateral. Ventana de unos 1100×750, redimensionable y con tamaño mínimo.

---

## 6. Fases de implementación

### Fase 0: Entorno (½ día)
- [ ] Verificar o ajustar la versión de PHP y las extensiones (`php -m`).
- [ ] `composer create-project laravel/laravel .` dentro de `costos3D` (ojo: el repo ya tiene `.git` y `.gitattributes`).
- [ ] `composer require nativephp/desktop` (o el paquete vigente) y luego `php artisan native:install`.
- [ ] Instalar Livewire y Tailwind. `php artisan native:run` tiene que abrir una ventana con la bienvenida de Laravel.
- [ ] Commit.

### Fase 1: Núcleo de cálculo (½ día)
- [ ] `CostCalculator` + DTOs.
- [ ] Test Pest con los valores del Excel: base 10.751,20 / 15.051,68 / 21.072,352 / 42.144,704.
- [ ] Tests de borde: peso 0, tiempo 0, porcentajes 0, rechazo de valores negativos.
- [ ] Commit.

### Fase 2: Base de datos y configuración (½ día)
- [ ] Migraciones, modelos y seeder (sección 3).
- [ ] Pantallas de Configuración, Impresoras y Filamentos.
- [ ] Commit.

### Fase 3: Calculadora (1 día)
- [ ] Componente Livewire `Calculator` con recálculo en vivo (`wire:model.live.debounce`).
- [ ] Entrada de tiempo en h/min, validaciones y formato de moneda (`number_format` con `.` de miles y `,` de decimales).
- [ ] Guardar cotización con snapshot.
- [ ] Commit.

### Fase 4: Historial y PDF (1 día)
- [ ] Listado, detalle, duplicar y borrar.
- [ ] Exportar PDF con el diálogo nativo "Guardar como" (`Dialog::new()->saveFile()` de NativePHP).
- [ ] Commit.

### Fase 5: Escritorio y distribución (½ día)
- [ ] `NativeAppServiceProvider`: título, tamaño, menú (Archivo → Nueva cotización / Salir; Ayuda → Acerca de).
- [ ] Ícono de la app (`public/icon.png`, 512×512).
- [ ] `config/nativephp.php`: `app_id` (por ejemplo `com.tunombre.costos3d`), versión y autor.
- [ ] `php artisan native:build win` genera el instalador `.exe` en `dist/`.
- [ ] Probar la instalación en limpio: los datos tienen que persistir entre aperturas (SQLite en `%APPDATA%`).
- [ ] Commit y tag `v1.0.0`.

**Total estimado: 4 a 5 días de trabajo.**

---

## 7. Mejoras opcionales (v1.1+)
- Importar peso y tiempo desde el G-code o el `.3mf` del slicer (Cura, PrusaSlicer y OrcaSlicer escriben esos datos en comentarios del archivo).
- Cotizaciones con varias piezas (una placa con N objetos, o un pedido con varias placas).
- Costo de mano de obra por hora, aparte del % de post-producción.
- Tasa de fallo (por ejemplo, +10 % de material por impresiones fallidas).
- Exportar el historial a Excel (`maatwebsite/excel`).
- Backup y restauración de la base SQLite desde el menú.
- Auto-update de NativePHP con releases de GitHub.

---

## 8. Decisiones a confirmar
1. **¿Porcentajes acumulados o sobre el costo base?** El Excel los acumula (40 % sobre 40 % sobre 100 %). El plan respeta eso; se podría ofrecer como opción en Configuración.
2. **Moneda**: se asume pesos sin decimales (los valores parecen de Chile o Argentina). Es configurable.
3. **¿Una sola impresora o varias?** El plan soporta varias.
