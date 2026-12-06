<?php

namespace App\Support;

use App\Enums\CheckResult;
use App\Models\Revision;
use App\Models\RevisionCheck;
use Illuminate\Support\Str;

/**
 * Borrador de la conclusión a partir de lo marcado en la pauta.
 *
 * No reemplaza el criterio del inspector: le ahorra escribir desde cero en el
 * celular. Lista lo correcto por sección en una frase y nombra cada hallazgo
 * con su nota, que es lo que el cliente necesita leer.
 */
final class RevisionSummary
{
    public static function draft(Revision $revision): string
    {
        $tally = $revision->tally();
        $parrafos = [];

        $parrafos[] = sprintf(
            'Se revisaron %d puntos del %s%s. %d resultaron correctos, %d con observaciones y %d con fallas.',
            $tally['evaluated'] - $tally['na'],
            $revision->vehicleTitle(),
            $revision->mileage_km ? ' con '.number_format($revision->mileage_km, 0, ',', '.').' km' : '',
            $tally['correcto'],
            $tally['observacion'],
            $tally['incorrecto'],
        );

        $limpias = $revision->checksBySection()
            ->filter(fn ($checks) => $checks->every(fn (RevisionCheck $c) => in_array($c->result, [CheckResult::Correcto, CheckResult::NoAplica], true))
                && $checks->contains(fn (RevisionCheck $c) => $c->result === CheckResult::Correcto))
            ->keys()
            ->map(fn (string $s) => Str::lower(RevisionChecklist::label($s)));

        if ($limpias->isNotEmpty()) {
            $parrafos[] = 'Sin observaciones en '.self::enumerar($limpias->all()).'.';
        }

        $fallas = $revision->findings()->where('result', CheckResult::Incorrecto);
        $observaciones = $revision->findings()->where('result', CheckResult::Observacion);

        if ($fallas->isNotEmpty()) {
            $parrafos[] = "Requiere atención:\n".self::listar($fallas);
        }

        if ($observaciones->isNotEmpty()) {
            $parrafos[] = "Observaciones:\n".self::listar($observaciones);
        }

        $pintura = collect($revision->paintReadings())
            ->filter(fn (int $um) => Revision::paintLevel($um) !== 'original')
            ->keys()
            ->map(fn (string $panel) => Str::lower(RevisionChecklist::paintPanels()[$panel] ?? $panel));

        if ($pintura->isNotEmpty()) {
            $parrafos[] = 'El medidor de espesor indica repintado en '.self::enumerar($pintura->all()).'.';
        } elseif ($revision->hasPaintReadings()) {
            $parrafos[] = 'El medidor de espesor no detecta repintados en los paneles medidos.';
        }

        if ($revision->obd_scanned) {
            $codigos = collect($revision->obdCodeList())->pluck('code');
            $parrafos[] = $codigos->isEmpty()
                ? 'El escáner no registra códigos de falla.'
                : 'El escáner registra los códigos '.self::enumerar($codigos->all()).'.';
        }

        if ($revision->keys_count !== null) {
            $parrafos[] = $revision->keys_count === 1
                ? 'Se entrega con 1 llave.'
                : "Se entrega con {$revision->keys_count} llaves.";
        }

        // Las etiquetas abreviadas ("del. der.") ya traen punto.
        return implode("\n\n", array_map(fn (string $p) => preg_replace('/\.\.$/', '.', $p), $parrafos));
    }

    /**
     * Un hallazgo por línea: el nombre corto del punto (sin la explicación
     * entre paréntesis de la pauta) y la nota del inspector.
     */
    private static function listar($checks): string
    {
        return $checks
            ->map(function (RevisionCheck $c) {
                $nombre = trim(preg_replace('/\s*\(.*$/u', '', $c->label));
                $nota = $c->note ? ': '.Str::lcfirst(rtrim($c->note, '.')) : '';

                return '• '.$nombre.$nota.($c->critical ? ' (punto crítico)' : '').'.';
            })
            ->implode("\n");
    }

    /** @param list<string> $items */
    private static function enumerar(array $items): string
    {
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }

        $ultimo = array_pop($items);

        return implode(', ', $items).' y '.$ultimo;
    }
}
