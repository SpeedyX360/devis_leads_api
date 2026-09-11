<?php

namespace App\Http\Controllers;

use App\Enums\StatutCrm;
use App\Http\Requests\ConsignerResultatCrmRequest;
use App\Http\Requests\EnregistrerLeadRequest;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    /**
     * Enregistre une demande, avant que le site ne l'envoie au CRM.
     */
    public function store(EnregistrerLeadRequest $request): JsonResponse
    {
        $lead = $this->site($request)->leads()->create($request->validated());

        return response()->json(['id' => $lead->id], 201);
    }

    /**
     * Consigne ce que le CRM a répondu. Une seule fois : le résultat d'un envoi
     * ne se réécrit pas.
     */
    public function update(ConsignerResultatCrmRequest $request, string $id): JsonResponse
    {
        // Cherché parmi les demandes du site seulement : celles des autres
        // sites lui répondent 404, comme si elles n'existaient pas.
        $lead = $this->site($request)->leads()->whereKey($id)->first();

        if ($lead === null) {
            return response()->json(['erreur' => 'Demande introuvable.'], 404);
        }

        if ($lead->statut_crm !== StatutCrm::EnCours) {
            return response()->json(['erreur' => 'Le résultat du CRM est déjà consigné.'], 409);
        }

        $lead->update([
            'statut_crm' => $request->validated('statut_crm'),
            'motif_crm' => $request->validated('motif_crm'),
            'traite_le' => now(),
        ]);

        return response()->json(['id' => $lead->id, 'statut_crm' => $lead->statut_crm]);
    }

    private function site(Request $request): Site
    {
        return $request->attributes->get('site');
    }
}
