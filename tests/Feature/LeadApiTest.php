<?php

namespace Tests\Feature;

use App\Enums\StatutCrm;
use App\Models\Lead;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->token = $this->creerSite('devisassurancedecennale.fr');
    }

    public function test_enregistre_un_lead_et_rend_son_id(): void
    {
        $reponse = $this->withToken($this->token)->postJson('/api/leads', $this->lead());

        $reponse->assertCreated()->assertJsonStructure(['id']);
        $this->assertIsInt($reponse->json('id'));

        $lead = Lead::query()->findOrFail($reponse->json('id'));
        $this->assertSame('https://www.devisassurancedecennale.fr/', $lead->provenance);
        $this->assertSame('devisassurancedecennale.fr', $lead->site->nom);
        $this->assertSame(StatutCrm::EnCours, $lead->statut_crm);
        $this->assertSame('250000', $lead->donnees['chiffreAffaires']);
        $this->assertNotNull($lead->fresh()->recu_le);
    }

    public function test_accepte_les_champs_facultatifs_absents(): void
    {
        $lead = $this->lead(['societe' => null, 'siren' => null, 'activite' => null, 'code_postal' => null]);

        $this->withToken($this->token)->postJson('/api/leads', $lead)->assertCreated();
    }

    public function test_refuse_sans_token(): void
    {
        $this->postJson('/api/leads', $this->lead())
            ->assertUnauthorized()
            ->assertJson(['erreur' => 'Token absent ou inconnu.']);

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_refuse_un_token_inconnu(): void
    {
        $this->withToken('dl_inconnu')->postJson('/api/leads', $this->lead())->assertUnauthorized();

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_ne_stocke_pas_le_token_en_clair(): void
    {
        $this->assertDatabaseMissing('sites', ['token_hash' => $this->token]);
        $this->assertDatabaseHas('sites', ['token_hash' => hash('sha256', $this->token)]);
    }

    public function test_rejette_un_lead_incomplet_en_nommant_les_champs(): void
    {
        $lead = $this->lead();
        unset($lead['nom'], $lead['email']);

        $this->withToken($this->token)->postJson('/api/leads', $lead)
            ->assertUnprocessable()
            ->assertJsonStructure(['erreur'])
            ->assertJsonPath('champs', ['nom', 'email']);

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_rejette_les_valeurs_invalides(): void
    {
        $lead = $this->lead([
            'email' => 'pas-un-email',
            'siren' => '12345',
            'origine' => 'autre',
            'provenance' => 'pas une url',
            'donnees' => 'pas un objet',
        ]);

        $this->withToken($this->token)->postJson('/api/leads', $lead)
            ->assertUnprocessable()
            ->assertJsonPath('champs', ['provenance', 'origine', 'email', 'siren', 'donnees']);
    }

    public function test_consigne_une_transmission_au_crm(): void
    {
        $id = $this->enregistrer();

        $this->withToken($this->token)
            ->patchJson("/api/leads/{$id}", ['statut_crm' => 'transmis', 'motif_crm' => null])
            ->assertOk()
            ->assertJson(['id' => $id, 'statut_crm' => 'transmis']);

        $lead = Lead::query()->findOrFail($id);
        $this->assertSame(StatutCrm::Transmis, $lead->statut_crm);
        $this->assertNotNull($lead->traite_le);
    }

    public function test_consigne_un_refus_avec_son_motif(): void
    {
        $id = $this->enregistrer();

        $this->withToken($this->token)
            ->patchJson("/api/leads/{$id}", ['statut_crm' => 'refuse', 'motif_crm' => 'HTTP 500 — CRM indisponible'])
            ->assertOk();

        $this->assertDatabaseHas('leads', ['id' => $id, 'statut_crm' => 'refuse', 'motif_crm' => 'HTTP 500 — CRM indisponible']);
    }

    public function test_ne_consigne_le_resultat_qu_une_fois(): void
    {
        $id = $this->enregistrer();
        $this->withToken($this->token)->patchJson("/api/leads/{$id}", ['statut_crm' => 'transmis'])->assertOk();

        $this->withToken($this->token)->patchJson("/api/leads/{$id}", ['statut_crm' => 'refuse'])
            ->assertConflict();

        $this->assertDatabaseHas('leads', ['id' => $id, 'statut_crm' => 'transmis']);
    }

    public function test_rejette_un_statut_qui_n_est_pas_un_resultat(): void
    {
        $id = $this->enregistrer();

        $this->withToken($this->token)->patchJson("/api/leads/{$id}", ['statut_crm' => 'en_cours'])
            ->assertUnprocessable()
            ->assertJsonPath('champs', ['statut_crm']);
    }

    public function test_repond_404_pour_un_id_inconnu(): void
    {
        $this->withToken($this->token)->patchJson('/api/leads/999', ['statut_crm' => 'transmis'])
            ->assertNotFound()
            ->assertJson(['erreur' => 'Demande introuvable.']);
    }

    public function test_un_site_ne_touche_pas_aux_leads_d_un_autre(): void
    {
        $id = $this->enregistrer();
        $autre = $this->creerSite('autre-site.fr');

        $this->withToken($autre)->patchJson("/api/leads/{$id}", ['statut_crm' => 'refuse'])
            ->assertNotFound();

        $this->assertDatabaseHas('leads', ['id' => $id, 'statut_crm' => 'en_cours']);
    }

    public function test_verifie_le_token_avant_de_chercher_le_lead(): void
    {
        // Sans token, un id inconnu répond 401 et non 404 : l'API ne dit rien
        // de ce qu'elle contient à qui n'est pas reconnu.
        $this->patchJson('/api/leads/999', ['statut_crm' => 'transmis'])->assertUnauthorized();
    }

    public function test_n_expose_aucune_suppression(): void
    {
        $id = $this->enregistrer();

        $this->withToken($this->token)->deleteJson("/api/leads/{$id}")->assertMethodNotAllowed();

        $this->assertDatabaseHas('leads', ['id' => $id]);
    }

    public function test_limite_le_debit_par_site(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->withToken($this->token)->postJson('/api/leads', $this->lead())->assertCreated();
        }

        $this->withToken($this->token)->postJson('/api/leads', $this->lead())->assertTooManyRequests();

        // Un autre site n'est pas freiné par le premier.
        $this->withToken($this->creerSite('autre-site.fr'))->postJson('/api/leads', $this->lead())->assertCreated();
    }

    private function creerSite(string $nom): string
    {
        $token = Site::genererToken();
        Site::query()->create(['nom' => $nom, 'token_hash' => Site::hacherToken($token)]);

        return $token;
    }

    private function enregistrer(): int
    {
        return $this->withToken($this->token)->postJson('/api/leads', $this->lead())->json('id');
    }

    /**
     * Ce qu'envoie le site devisassurancedecennale.fr (src/lib/apiLeads.ts).
     *
     * @param  array<string, mixed>  $surcharges
     * @return array<string, mixed>
     */
    private function lead(array $surcharges = []): array
    {
        return array_merge([
            'provenance' => 'https://www.devisassurancedecennale.fr/',
            'origine' => 'devis',
            'nom' => 'Paul Durand',
            'telephone' => '0612345678',
            'email' => 'paul.durand@exemple.fr',
            'societe' => 'Durand Maçonnerie',
            'siren' => '123456789',
            'activite' => 'Maçonnerie',
            'code_postal' => '75011',
            'donnees' => ['activite' => 'Maçonnerie', 'chiffreAffaires' => '250000'],
        ], $surcharges);
    }
}
