<?php

namespace App\Filament\Resources\Revisions\Pages;

use App\Filament\Resources\Revisions\RevisionResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

/**
 * Solo lo mínimo para arrancar: quién pide y qué auto. Todo lo demás se llena
 * en el asistente, al lado del auto, y se guarda solo.
 */
class CreateRevision extends CreateRecord
{
    protected static string $resource = RevisionResource::class;

    protected static ?string $title = 'Nueva revisión precompra';

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        parent::mount();

        // Desde la bandeja de leads: la solicitud web trae cliente y auto.
        if ($lead = Lead::find(request()->integer('lead'))) {
            $this->form->fill([
                'lead_id' => $lead->id,
                'client_name' => $lead->name,
                'client_phone' => $lead->phone,
                'client_email' => $lead->email,
                'brand' => $lead->t_brand,
                'model' => $lead->t_model,
                'version' => $lead->t_version,
                'year' => $lead->t_year,
                'plate' => $lead->t_plate,
                'mileage_km' => $lead->t_mileage_km,
                'location' => $lead->t_comuna,
                'inspected_at' => now()->format('Y-m-d H:i'),
                'inspector_name' => auth()->user()?->name,
            ]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();
        $data['plate'] = isset($data['plate']) ? strtoupper(str_replace([' ', '-', '·'], '', $data['plate'])) : null;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return RevisionResource::getUrl('take', ['record' => $this->getRecord()]);
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Comenzar revisión');
    }
}
