<?php

namespace App\Enums;

enum SettingKey: string
{
    case KwhPrice = 'kwh_price';
    case AmortizationPct = 'amortization_pct';
    case OtherPct = 'other_pct';
    case ProfitPct = 'profit_pct';
    case CurrencySymbol = 'currency_symbol';
    case Decimals = 'decimals';
    case Timezone = 'timezone';
    /** "1" cuando la zona horaria ya se detectó del sistema o la eligió el usuario. */
    case TimezoneLocked = 'timezone_locked';
    /** Última impresora y filamento elegidos en la cotización: vuelven a quedar seleccionados al abrir la app. */
    case LastPrinterId = 'last_printer_id';
    case LastFilamentId = 'last_filament_id';

    /** Valor por defecto: los mismos del Excel. */
    public function default(): string
    {
        return match ($this) {
            self::KwhPrice => '277',
            self::AmortizationPct => '40',
            self::OtherPct => '40',
            self::ProfitPct => '100',
            self::CurrencySymbol => '$',
            self::Decimals => '0',
            self::Timezone => 'America/Argentina/Buenos_Aires',
            self::TimezoneLocked => '0',
            self::LastPrinterId, self::LastFilamentId => '',
        };
    }
}
