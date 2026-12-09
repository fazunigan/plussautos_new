<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Http\Requests\StoreInspectionRequest;
use App\Models\Lead;
use App\Models\Revision;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Revisión precompra: el cliente encontró un auto en otra parte y nos contrata
 * para revisarlo antes de comprarlo. Es la misma pauta que aplicamos a nuestro
 * propio stock, vendida como servicio.
 */
class InspectionServiceController extends Controller
{
    public function create(): View
    {
        // Si hay un informe marcado como ejemplo, la página lo enlaza: nada
        // explica mejor el servicio que ver un informe real.
        $hasSample = Revision::query()->completed()->where('is_sample', true)->exists();

        return view('inspection', ['hasSample' => $hasSample]);
    }

    public function store(StoreInspectionRequest $request): RedirectResponse
    {
        $lead = Lead::create([
            ...$request->safe()->except(['website', 'auto']),
            'type' => LeadType::Revision,
            'status' => LeadStatus::Nuevo,
            'source' => 'revision-precompra',
        ]);

        // El lead se guarda primero y recién después se manda a WhatsApp: si la
        // persona no llega a enviar el mensaje, la solicitud igual quedó en el
        // panel y se puede contactar. Al revés se perdería.
        return redirect()->away($lead->whatsappUrl());
    }
}
