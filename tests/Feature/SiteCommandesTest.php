<?php

namespace Tests\Feature;

use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SiteCommandesTest extends TestCase
{
    use RefreshDatabase;

    public function test_creer_affiche_un_token_qui_fonctionne(): void
    {
        $token = $this->creer('devisassurancedecennale.fr');

        $this->assertStringStartsWith('dl_', $token);
        $this->assertSame(hash('sha256', $token), Site::query()->sole()->token_hash);
    }

    public function test_relancer_creer_remplace_le_token_apres_confirmation(): void
    {
        $ancien = $this->creer('devisassurancedecennale.fr');

        $this->artisan('site:creer', ['nom' => 'devisassurancedecennale.fr'])
            ->expectsConfirmation('« devisassurancedecennale.fr » a déjà un token. Le remplacer ? L\'ancien cessera aussitôt de fonctionner.', 'yes')
            ->assertSuccessful();

        $this->assertSame(1, Site::query()->count());
        $this->assertNull(Site::parToken($ancien));
    }

    public function test_relancer_creer_sans_confirmer_garde_le_token(): void
    {
        $ancien = $this->creer('devisassurancedecennale.fr');

        $this->artisan('site:creer', ['nom' => 'devisassurancedecennale.fr'])
            ->expectsConfirmation('« devisassurancedecennale.fr » a déjà un token. Le remplacer ? L\'ancien cessera aussitôt de fonctionner.', 'no')
            ->assertFailed();

        $this->assertNotNull(Site::parToken($ancien));
    }

    /**
     * Lance la vraie commande et relit le token dans ce qu'elle affiche.
     */
    private function creer(string $nom): string
    {
        Artisan::call('site:creer', ['nom' => $nom]);
        preg_match('/LEADS_API_CLE=(\S+)/', Artisan::output(), $trouve);

        return $trouve[1];
    }
}
