<?php

namespace Database\Factories;

use App\Enums\CheckResult;
use App\Enums\Fuel;
use App\Enums\RevisionStatus;
use App\Enums\RevisionVerdict;
use App\Enums\Transmission;
use App\Models\Revision;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Revision> */
class RevisionFactory extends Factory
{
    protected $model = Revision::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'client_name' => fake()->name(),
            'client_phone' => '+569'.fake()->numerify('########'),
            'client_email' => fake()->safeEmail(),
            'brand' => 'Toyota',
            'model' => 'RAV4',
            'version' => '2.0 LE',
            'year' => 2019,
            'plate' => 'KXTR'.fake()->numerify('##'),
            'color' => 'Gris',
            'mileage_km' => 84_000,
            'fuel' => Fuel::cases()[0],
            'transmission' => Transmission::cases()[0],
            'location' => 'Ñuñoa',
            'inspected_at' => now(),
            'inspector_name' => 'Inspector Pluss',
        ];
    }

    /** Revisión terminada: todo correcto salvo una observación y una falla. */
    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => RevisionStatus::Completada,
            'verdict' => RevisionVerdict::ConReparaciones,
            'summary' => 'Auto en buen estado general. Requiere cambio de pastillas delanteras.',
            'completed_at' => now(),
            'paint' => ['capo' => 110, 'techo' => 120, 'puerta_di' => 260],
            'tires' => ['di' => ['depth' => 5.5, 'dot' => '2321', 'brand' => 'Michelin']],
            'repairs' => [['description' => 'Cambio de pastillas delanteras', 'priority' => 'pronto', 'cost' => 85000]],
        ])->afterCreating(function (Revision $revision): void {
            $revision->checks()->update(['result' => CheckResult::Correcto->value]);
            $checks = $revision->checks()->get();
            $checks[3]->update(['result' => CheckResult::Observacion->value, 'note' => 'Permiso vence el próximo mes.']);
            $checks[70]->update(['result' => CheckResult::Incorrecto->value, 'note' => 'Pastillas al 15 %.']);
        });
    }
}
