<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ str_pad($quote->id, 4, '0', STR_PAD_LEFT) }}</title>
    <style>
        @page { margin: 32px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .muted { color: #64748b; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 10px; margin-bottom: 18px; }
        .header table { width: 100%; }
        .brand { font-size: 16px; font-weight: bold; color: #2563eb; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.data th { text-align: left; font-size: 10px; text-transform: uppercase; color: #64748b; border-bottom: 1px solid #cbd5e1; padding: 6px 4px; }
        table.data td { padding: 6px 4px; border-bottom: 1px solid #e2e8f0; }
        .right, table.data th.right { text-align: right; }
        .total { background: #2563eb; color: #fff; padding: 12px 14px; }
        .total .label { font-size: 10px; text-transform: uppercase; }
        .total .amount { font-size: 22px; font-weight: bold; }
        .notes { background: #f1f5f9; padding: 10px; white-space: pre-line; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 9px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
<div class="header">
    <table>
        <tr>
            <td><span class="brand">Costos3D</span><br><span class="muted">Cotización de impresión 3D</span></td>
            <td class="right">
                <strong>Cotización N° {{ str_pad($quote->id, 4, '0', STR_PAD_LEFT) }}</strong><br>
                <span class="muted">{{ local_datetime($quote->created_at, 'd/m/Y') }}</span>
            </td>
        </tr>
    </table>
</div>

<h1>{{ $quote->part_name }}</h1>
@if ($quote->client)
    <p class="muted">Cliente: {{ $quote->client }}</p>
@endif

<table class="data">
    <thead><tr><th>Detalle</th><th class="right">Valor</th></tr></thead>
    <tbody>
    <tr><td>Peso de la pieza</td><td class="right">{{ num($quote->weight_grams) }} g</td></tr>
    <tr><td>Tiempo de impresión</td><td class="right">{{ $quote->durationLabel() }}</td></tr>
    @if ($quote->filament_name)
        <tr><td>Material</td><td class="right">{{ $quote->filament_name }}</td></tr>
    @endif
    @if ($detailed && $quote->printer_name)
        <tr><td>Impresora</td><td class="right">{{ $quote->printer_name }} ({{ num($quote->power_kw, 4) }} kW)</td></tr>
    @endif
    </tbody>
</table>

@if ($detailed)
    <table class="data">
        <thead><tr><th>Desglose de costos</th><th class="right">Importe</th></tr></thead>
        <tbody>
        <tr><td>Energía ({{ num($quote->minutes / 60 * $quote->power_kw, 2) }} kWh × {{ money($quote->kwh_price, 2) }})</td><td class="right">{{ money($quote->energy_cost) }}</td></tr>
        <tr><td>Material ({{ num($quote->weight_grams) }} g × {{ money($quote->price_per_kg) }}/kg)</td><td class="right">{{ money($quote->material_cost) }}</td></tr>
        <tr><td><strong>Costo de impresión</strong></td><td class="right"><strong>{{ money($quote->base_cost) }}</strong></td></tr>
        <tr><td>Con amortización y mantención (+{{ num($quote->amortization_pct) }} %)</td><td class="right">{{ money($quote->with_amortization) }}</td></tr>
        <tr><td>Con otras variables (+{{ num($quote->other_pct) }} %)</td><td class="right">{{ money($quote->with_other) }}</td></tr>
        <tr><td>Ganancia (utilidad +{{ num($quote->profit_pct) }} %)</td><td class="right">{{ money($quote->final_price - $quote->with_other) }}</td></tr>
        </tbody>
    </table>
@endif

<div class="total">
    <div class="label">Precio final</div>
    <div class="amount">{{ money($quote->final_price) }}</div>
</div>

@if ($quote->notes)
    <p style="margin-top: 18px;"><strong>Notas</strong></p>
    <div class="notes">{{ $quote->notes }}</div>
@endif

<div class="footer">Generado con Costos3D · {{ local_datetime(now()) }}</div>
</body>
</html>
