<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Resultado de un punto de la revisión precompra.
 *
 * Cuatro respuestas posibles y una de trabajo (pendiente). "Observación" es un
 * detalle que el comprador debe conocer pero que no impide comprar; "Incorrecto"
 * es una falla que hay que reparar.
 */
enum CheckResult: string implements HasColor, HasLabel
{
    case Pendiente = 'pendiente';
    case Correcto = 'correcto';
    case Observacion = 'observacion';
    case Incorrecto = 'incorrecto';
    case NoAplica = 'na';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Correcto => 'Correcto',
            self::Observacion => 'Observación',
            self::Incorrecto => 'Incorrecto',
            self::NoAplica => 'No aplica',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Pendiente => '—',
            self::Correcto => 'OK',
            self::Observacion => 'Obs.',
            self::Incorrecto => 'Falla',
            self::NoAplica => 'N/A',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendiente => 'gray',
            self::Correcto => 'success',
            self::Observacion => 'warning',
            self::Incorrecto => 'danger',
            self::NoAplica => 'gray',
        };
    }

    /** Colores del informe impreso, en hex porque dompdf no entiende OKLCH. */
    public function hex(): string
    {
        return match ($this) {
            self::Pendiente => '#9AA3AF',
            self::Correcto => '#1F8A4C',
            self::Observacion => '#E88B23',
            self::Incorrecto => '#B91C1E',
            self::NoAplica => '#9AA3AF',
        };
    }

    /** Un hallazgo es lo que el comprador tiene que leer: observaciones y fallas. */
    public function isFinding(): bool
    {
        return $this === self::Observacion || $this === self::Incorrecto;
    }

    public function isEvaluated(): bool
    {
        return $this !== self::Pendiente;
    }
}
