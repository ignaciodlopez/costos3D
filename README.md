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
| **Cotización** | Peso + tiempo (h/min) → resultado en vivo, con el precio de venta destacado, la ganancia y el margen sobre la venta. Recuerda la última impresora y filamento usados. Lo que casi nunca cambia (potencia, precio del filamento, tarifa y recargos) queda plegado en «Ajustar valores para esta cotización»: si cambiás alguno se marca «Modificado» (con «Volver al original»); con impresora o filamento manual, ese dato se pide a la vista. Cliente y notas también van plegados. Si salís sin guardar, queda un borrador que se recupera al volver. |
| **Historial** | Cotizaciones guardadas, con búsqueda, filtro por fecha y exportación a CSV (se abre en Excel). |
| **Detalle** | PDF para el cliente (solo precio) o PDF con desglose; "Recotizar con precios actuales". |
| **Impresoras / Filamentos** | Alta, edición, activar/desactivar y baja. Borrarlos no afecta a las cotizaciones guardadas. |
| **Configuración** | Dos pestañas. *Tarifas y formato*: valor del kWh, % de amortización, otros y utilidad, moneda, decimales y zona horaria. *Copia de seguridad*: exporta todos los datos a un archivo `.sqlite` y los restaura desde ese archivo (reemplaza los datos actuales, con confirmación que muestra qué se pierde). |

Cada cotización guarda una copia de los precios usados: si después cambia el filamento o la luz, el historial no se altera.

Los números se escriben con coma decimal (`0,35`). En los campos también se acepta punto (`1.5`) y
separador de miles (`23.000` o `1.234,56`). Cuando lo escrito es ambiguo, la app muestra cómo lo leyó
(«Se lee como 23000») antes de usarlo. La validación definitiva siempre se hace en el servidor.

> «Utilidad» es un **recargo sobre el costo**, no un margen sobre la venta: 100 % de recargo equivale
> a un 50 % del precio de venta. Los resultados muestran las dos cifras. Las fórmulas no cambiaron.

### Interfaz y atajos

- **Teclado (solo dentro de la app):** `Ctrl+S` guarda en *Cotización* y *Configuración*, `Ctrl+F` busca en
  *Historial*, `Esc` cierra los formularios de impresoras y filamentos (pregunta si hay cambios).
- **Cambios sin guardar:** al salir de Configuración o de un formulario con cambios, un diálogo pide confirmar.
- **Tema:** oscuro por defecto (gris azulado, sin negro ni blanco puros). Se cambia a claro desde el menú lateral
  (*Tema oscuro*) y la elección se guarda en el equipo. Los colores del tema oscuro son una segunda tanda de
  tokens en `app.css` (`html[data-theme='dark']`).
- **Ventana:** mínimo 800 × 600. Por debajo de 960 px el menú lateral pasa a mostrar solo íconos.
- **Accesibilidad:** HTML semántico, etiquetas persistentes, foco visible, navegación por teclado, diálogos
  nativos `<dialog>` con foco atrapado, enlace «Saltar al contenido», `prefers-reduced-motion` respetado.
- **Sistema de diseño:** todo vive en `resources/css/app.css` (tokens `@theme`: tipografía Segoe UI, escala
  de 12/14/16/24 px, radios de 3/4/6 px, colores semánticos) y en los componentes Blade de
  `resources/views/components/` (`page-header`, `field`, `confirm`, `catalog-form`, `quote-result`,
  `settings-tabs`, `icon`). Sin fuentes ni íconos externos: funciona sin internet.

### Comportamiento de la app de escritorio

- **Una sola instancia:** si se abre Costos3D por segunda vez, se enfoca la ventana que ya está abierta.
- **Zona horaria:** en el primer arranque se toma la de Windows. Si no se puede leer, se reintenta en el siguiente.
  Si la cambiás en Configuración, ya no se vuelve a tocar.
- **PDF:** dentro de la app lo genera Chromium (el motor de la ventana). En el navegador se usa DomPDF.
- **Clave de cifrado por instalación:** cada PC genera la suya en `%APPDATA%\costos3d\storage\app\installation.key`.
  El instalador no lleva la `APP_KEY` de desarrollo.
- **Errores:** páginas propias para 404, 419 y 500. La de 500 indica la carpeta de logs.
- **Actualizaciones:** opcional, desde GitHub Releases (ver más abajo). Si está activo, el menú
  *Ayuda → Buscar actualizaciones* lo revisa a mano y avisa con una notificación cuando una versión está lista.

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
composer84 native:dev                 # lo mismo, más Vite con recarga en caliente
```

Si al arrancar aparece **"Error: Electron uninstall"**, el binario de Electron no se descargó durante `npm install`:

```bash
node vendor/nativephp/desktop/resources/electron/node_modules/electron/install.js
```

### Probar en el navegador (más rápido para la interfaz)

```bash
php84 artisan serve      # http://127.0.0.1:8000 (el diálogo "Guardar como" se reemplaza por una descarga)
npm run dev              # en otra terminal: recarga en vivo de CSS/JS
```

Si la página se ve sin estilos, probablemente quedó un archivo `public/hot` de un `npm run dev` que ya no
corre: borralo (está en `.gitignore`). Los cambios de PHP/Livewire en la app de escritorio requieren
reiniciar `native:run`; solo Vite recarga en caliente.

### Tests

```bash
php84 artisan test
composer84 lint          # estilo (Pint) + análisis estático (Larastan nivel 6)
```

## Generar el instalador

```bash
composer84 build:win                  # sube la versión (patch) y genera el instalador
# o por partes:
php84 artisan app:version minor       # patch | minor | major | 1.4.0   (--dry-run para ver sin guardar)
php84 artisan native:build win x64
```

El instalador queda en `nativephp/electron/dist/Costos3D-<versión>-setup.exe` (unos 150 MB, ignorado por git).
La versión sale de `NATIVEPHP_APP_VERSION` en `.env`. La app instalada solo corre las migraciones cuando cambia la versión,
así que **hay que subirla en cada entrega**.
El build corre `npm run build` antes de empaquetar e incluye su propio PHP 8.4.
En la app instalada quita `APP_ENV`, `APP_DEBUG`, `APP_KEY` y los tokens del `.env`, así que corre en modo producción.

En la PC donde se instala, los datos (base SQLite) quedan en `%APPDATA%\costos3d\` y se conservan al actualizar la app.
El instalador no está firmado: Windows SmartScreen puede advertirlo la primera vez ("Más información → Ejecutar de todas formas").

### Actualizaciones automáticas (GitHub Releases)

1. Crear un repositorio en GitHub y completar en `.env`: `GITHUB_OWNER`, `GITHUB_REPO` y `NATIVEPHP_UPDATER_ENABLED=true`.
2. Para publicar desde esta PC: un token con permiso de escritura en `GITHUB_TOKEN` y luego `composer84 publish:win`.
3. O desde GitHub Actions: [`.github/workflows/ci.yml`](.github/workflows/ci.yml) corre lint y tests en cada push.
   Al subir un tag `v1.2.0`, el workflow pone esa versión, genera el instalador y lo publica como release.

Las apps instaladas buscan la versión nueva al arrancar, la descargan y la instalan al cerrarse.
El repositorio debe ser **público**: las apps instaladas leen los releases sin credenciales (con uno privado haría falta `GITHUB_PRIVATE` y `GITHUB_AUTOUPDATE_TOKEN`).
Para publicar: `git tag v1.2.0` y `git push origin v1.2.0`. Un push normal a `main` solo corre lint y tests, no genera release.
**El workflow todavía no se probó en GitHub**: revisar la primera ejecución.

### Firma del instalador (opcional)

Para que SmartScreen no lo advierta, NativePHP puede firmar con Azure Trusted Signing.
Las variables `AZURE_*` y `NATIVEPHP_AZURE_*` están comentadas en `.env.example`.
Para usarlas en CI, agregarlas como *secrets* del repositorio y pasarlas al paso `native:publish` del workflow
(el comentario en el workflow indica dónde).

## Estructura

```
app/Services/CostCalculator.php   cálculo con decimales exactos (brick/math), sin base de datos
app/Support/Decimal.php           lectura y formato de números con coma decimal
app/Actions/                      CreateQuote, DetectSystemTimezone
app/Services/FileSaver.php        diálogo nativo "Guardar como" / descarga en el navegador
app/Services/QuotePdf.php         PDF con Chromium (app) o DomPDF (navegador)
app/Services/DatabaseBackup.php   exportar / restaurar la base
app/Livewire/                     pantallas (Forms/ = formularios; Concerns/ = lógica compartida de catálogos)
app/Support/QuoteDraft.php        borrador de la cotización en sesión
resources/css/app.css             sistema de diseño (tokens y componentes)
resources/views/components/       componentes Blade compartidos
app/Models/                       Printer, Filament, Quote, Setting (claves en app/Enums/SettingKey.php)
app/Listeners/HandleAppUpdates.php           avisos del actualizador
app/Providers/NativeAppServiceProvider.php   ventana, menú de Windows y zona horaria
database/migrations/2026_12_20_000001_create_costing_tables.php   tablas + valores iniciales del Excel
resources/views/pdf/quote.blade.php          plantilla del PDF
```
