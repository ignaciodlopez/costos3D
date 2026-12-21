# Costos3D

App de escritorio para Windows que calcula el costo y el precio de venta de impresiones 3D FDM.
Replica la planilla `ARTILLERY.xlsx` y le suma impresoras, filamentos, historial de cotizaciones y exportación a PDF/CSV.

Hecha con **Laravel 12 + NativePHP Desktop 2 (Electron) + Livewire 4 + Tailwind 4 + SQLite**.

## Cómo calcula

```
energía          = horas × kW de la impresora × valor del kWh
material         = gramos / 1000 × valor del kg de filamento
costo base       = energía + material                       (D20 del Excel)
con amortización = costo base × (1 + amortización %)        (D21)
con otros        = con amortización × (1 + otros %)         (D22)
precio final     = con otros × (1 + utilidad %)             (D23)
```

Los porcentajes se aplican en cadena, igual que en el Excel. La lógica está en
[`app/Services/CostCalculator.php`](app/Services/CostCalculator.php) y el test
[`tests/Unit/CostCalculatorTest.php`](tests/Unit/CostCalculatorTest.php) verifica que da los mismos valores que la planilla
(400 g, 960 min → 10.751,20 / 15.051,68 / 21.072,35 / 42.144,70).

## Pantallas

| Pantalla | Qué hace |
|---|---|
| **Calculadora** | Peso + tiempo (h/min) → resultado en vivo. Elegís impresora y filamento, o escribís valores a mano. Los márgenes se pueden ajustar solo para esa pieza. |
| **Historial** | Cotizaciones guardadas, con búsqueda, filtro por fecha y exportación a CSV (se abre en Excel). |
| **Detalle** | PDF para el cliente (solo precio) o PDF con desglose; "Recotizar con precios actuales". |
| **Impresoras / Filamentos** | Alta, edición, activar/desactivar y baja. Borrarlos no afecta a las cotizaciones guardadas. |
| **Configuración** | Valor del kWh, % de amortización, otros y utilidad, moneda, decimales y zona horaria. |

Cada cotización guarda una copia de los precios usados: si después cambia el filamento o la luz, el historial no se altera.

## Requisitos para desarrollar

- **PHP 8.3 o superior** (NativePHP Desktop 2 no funciona con 8.2). En esta máquina está en `C:\php84\php.exe`,
  aparte del PHP 8.2 de XAMPP, que queda intacto.
- Composer, Node.js 22+ y npm.

```bash
# usar el PHP 8.4 (el "php" del PATH es el 8.2 de XAMPP)
alias php84=/c/php84/php.exe
alias composer84="/c/php84/php.exe /c/ProgramData/ComposerSetup/bin/composer.phar"

composer84 install
npm install && npm run build
cp .env.example .env && php84 artisan key:generate
php84 artisan migrate
```

### Correr la app de escritorio

```bash
php84 artisan native:migrate          # en desarrollo NativePHP no migra solo
php84 artisan native:run -D           # abre la ventana (-D = sin reinstalar dependencias npm)
```

Si al arrancar aparece **"Error: Electron uninstall"**, el binario de Electron no se descargó durante `npm install`:

```bash
node vendor/nativephp/desktop/resources/electron/node_modules/electron/install.js
```

### Probar en el navegador (más rápido para la interfaz)

```bash
php84 artisan serve      # http://127.0.0.1:8000 (el diálogo "Guardar como" se reemplaza por una descarga)
```

### Tests

```bash
php84 artisan test
```

## Generar el instalador

```bash
php84 artisan native:build win x64
```

El instalador queda en `nativephp/electron/dist/Costos3D-<versión>-setup.exe` (unos 150 MB, ignorado por git).
Para una nueva versión, subí `NATIVEPHP_APP_VERSION` en `.env`.
El build corre `npm run build` antes de empaquetar, incluye su propio PHP 8.4 y en la app instalada
quita `APP_ENV` y `APP_DEBUG` del `.env`, así que corre en modo producción.

En la PC donde se instala, los datos (base SQLite) quedan en `%APPDATA%\costos3d\` y se conservan al actualizar la app.
El instalador no está firmado: Windows SmartScreen puede advertirlo la primera vez ("Más información → Ejecutar de todas formas").

## Estructura

```
app/Services/CostCalculator.php   cálculo (sin base de datos)
app/Services/FileSaver.php        diálogo nativo "Guardar como" / descarga en el navegador
app/Livewire/                     pantallas
app/Models/                       Printer, Filament, Quote, Setting
app/Providers/NativeAppServiceProvider.php   ventana y menú de Windows
database/migrations/2026_12_20_000001_create_costing_tables.php   tablas + valores iniciales del Excel
resources/views/pdf/quote.blade.php          plantilla del PDF
```
