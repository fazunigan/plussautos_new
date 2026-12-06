<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * La recomendación en una línea. Es lo primero que lee el cliente y la decide
 * el inspector, no un puntaje: un auto con 140 puntos correctos y el chasis
 * reparado no se recomienda.
 */
enum RevisionVerdict: string implements HasColor, HasDescription, HasLabel
{
    case Recomendable = 'recomendable';
    case ConReparaciones = 'con_reparaciones';
    case NoRecomendable = 'no_recomendable';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recomendable => 'Recomendable',
            self::ConReparaciones => 'Recomendable con reparaciones',
            self::NoRecomendable => 'No recomendable',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Recomendable => 'En buen estado general. Los detalles encontrados son propios del uso.',
            self::ConReparaciones => 'Se puede comprar, considerando en el precio las reparaciones indicadas.',
            self::NoRecomendable => 'Tiene fallas o antecedentes que no justifican la compra.',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Recomendable => 'success',
            self::ConReparaciones => 'warning',
            self::NoRecomendable => 'danger',
        };
    }

    public function hex(): string
    {
        return match ($this) {
            self::Recomendable => '#1F8A4C',
            self::ConReparaciones => '#E88B23',
            self::NoRecomendable => '#B91C1E',
        };
    }
}
