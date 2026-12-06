<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RevisionStatus: string implements HasColor, HasLabel
{
    case EnCurso = 'en_curso';
    case Completada = 'completada';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnCurso => 'En curso',
            self::Completada => 'Completada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnCurso => 'warning',
            self::Completada => 'success',
        };
    }
}
