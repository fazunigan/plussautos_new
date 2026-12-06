<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\VehicleCondition;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'vehicle_id',
        'name',
        'phone',
        'email',
        'message',
        't_brand',
        't_model',
        't_version',
        't_year',
        't_mileage_km',
        't_condition',
        't_comuna',
        't_plate',
        't_listing_url',
        'status',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeadType::class,
            'status' => LeadStatus::class,
            't_condition' => VehicleCondition::class,
            't_year' => 'integer',
            't_mileage_km' => 'integer',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return HasOne<Revision, $this> */
    public function revision(): HasOne
    {
        return $this->hasOne(Revision::class)->latestOfMany();
    }

    /** Resumen del auto externo (tasación o revisión), para la bandeja del panel. */
    public function appraisalSummary(): ?string
    {
        if (! $this->type->aboutExternalVehicle()) {
            return null;
        }

        return collect([$this->t_brand, $this->t_model, $this->t_version, $this->t_year])
            ->filter()
            ->implode(' ') ?: null;
    }

    /**
     * Mensaje que el cliente envía por WhatsApp al terminar el formulario.
     *
     * El lead igual queda guardado en el panel: WhatsApp es el canal por el que
     * la conversación arranca de inmediato, no el registro. Si el cliente
     * cancela el envío, el dato no se pierde.
     */
    public function whatsappMessage(): string
    {
        $lineas = [$this->encabezadoWhatsapp(), ''];

        $auto = collect([$this->t_brand, $this->t_model, $this->t_version, $this->t_year])
            ->filter()->implode(' ');

        foreach ([
            'Auto' => $auto ?: null,
            'Kilometraje' => $this->t_mileage_km
                ? number_format($this->t_mileage_km, 0, ',', '.').' km'
                : null,
            'Estado' => $this->t_condition?->label(),
            'Comuna' => $this->t_comuna,
            'Patente' => $this->t_plate,
            'Publicación' => $this->t_listing_url,
        ] as $etiqueta => $valor) {
            if ($valor) {
                $lineas[] = "{$etiqueta}: {$valor}";
            }
        }

        $lineas[] = '';
        $lineas[] = "Mis datos: {$this->name} · {$this->phone}";

        if ($this->email) {
            $lineas[] = $this->email;
        }

        if ($this->message) {
            $lineas[] = '';
            $lineas[] = $this->message;
        }

        return implode(PHP_EOL, $lineas);
    }

    private function encabezadoWhatsapp(): string
    {
        return match ($this->type) {
            LeadType::Revision => 'Hola, quiero pedir una revisión precompra.',
            LeadType::Tasacion => 'Hola, quiero cotizar mi auto.',
            LeadType::Consulta => 'Hola, tengo una consulta.',
        };
    }

    public function whatsappUrl(): string
    {
        return SiteSetting::current()->whatsappUrl($this->whatsappMessage());
    }

    /** Segunda línea de la bandeja: lo que define la oferta o la visita. */
    public function appraisalDetail(): ?string
    {
        if (! $this->type->aboutExternalVehicle()) {
            return null;
        }

        return collect([
            $this->t_mileage_km ? number_format($this->t_mileage_km, 0, ',', '.').' km' : null,
            $this->t_condition?->label(),
            $this->t_comuna,
        ])->filter()->implode(' · ') ?: null;
    }
}
