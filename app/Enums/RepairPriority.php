<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RepairPriority: string implements HasLabel
{
    case Inmediata = 'inmediata';
    case Pronto = 'pronto';
    case Mantencion = 'mantencion';

    public function getLabel(): string
    {
        return match ($this) {
            self::Inmediata => 'Inmediata',
            self::Pronto => 'En los próximos meses',
            self::Mantencion => 'En la próxima mantención',
        };
    }

    public function hex(): string
    {
        return match ($this) {
            self::Inmediata => '#B91C1E',
            self::Pronto => '#E88B23',
            self::Mantencion => '#4F5661',
        };
    }
}
