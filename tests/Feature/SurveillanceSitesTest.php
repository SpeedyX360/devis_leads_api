<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Notifications\SiteEnPanne;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\TestCase;

class SurveillanceSitesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Notification::fake();
        // Les 5 s entre deux essais ne ralentissent pas les tests.
        Sleep::fake();
        config(['surveillance.destinataires' => ['alerte@exemple.fr']]);

        $this->creerSite('devisassurancedecennale.fr');
    }

    public function test_verifie_le_domaine_du_site_en_https(): void
    {
        Http::fake(['*' => Http::response('ok')]);

        $this->artisan('site:verifier')->assertSuccessful();

        Http::assertSent(fn (Request $requete) => $requete->url() === 'https://devisassurancedecennale.fr');
    }

    public function test_verifie_un_site_de_developpement_en_http(): void
    {
        $this->creerSite('localhost:3000');
        Http::fake(['*' => Http::response('ok')]);

        $this->artisan('site:verifier')->assertSuccessful();

        Http::assertSent(fn (Request $requete) => $requete->url() === 'http://localhost:3000');
        Http::assertSent(fn (Request $requete) => $requete->url() === 'https://devisassurancedecennale.fr');
    }

    public function test_un_site_qui_repond_ne_declenche_aucun_courriel(): void
    {
        Http::fake(['*' => Http::response('ok')]);

        $this->artisan('site:verifier')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_previent_quand_un_site_repond_en_erreur(): void
    {
        Http::fake(['*' => Http::response('panne', 503)]);

        $this->artisan('site:verifier')->assertSuccessful();

        // Trois essais avant de conclure à la panne.
        Http::assertSentCount(3);
        Notification::assertSentOnDemand(
            SiteEnPanne::class,
            fn (SiteEnPanne $alerte, array $canaux, AnonymousNotifiable $destinataire) => $alerte->panne === 'HTTP 503'
                && $destinataire->routes['mail'] === ['alerte@exemple.fr'],
        );
    }

    public function test_previent_quand_un_site_est_injoignable(): void
    {
        Http::fake(['*' => Http::failedConnection('Connection refused')]);

        $this->artisan('site:verifier')->assertSuccessful();

        Notification::assertSentOnDemand(
            SiteEnPanne::class,
            fn (SiteEnPanne $alerte) => str_starts_with($alerte->panne, 'injoignable'),
        );
    }

    public function test_un_rate_isole_ne_declenche_pas_de_courriel(): void
    {
        Http::fake(['*' => Http::sequence()->push('panne', 503)->push('ok')]);

        $this->artisan('site:verifier')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_previent_a_chaque_verification_tant_que_le_site_est_en_panne(): void
    {
        Http::fake(['*' => Http::response('panne', 500)]);

        $this->artisan('site:verifier');
        $this->artisan('site:verifier');

        Notification::assertSentOnDemandTimes(SiteEnPanne::class, 2);
    }

    public function test_previent_pour_chaque_site_en_panne(): void
    {
        $this->creerSite('autre-site.fr');
        Http::fake([
            'devisassurancedecennale.fr' => Http::response('panne', 500),
            'autre-site.fr' => Http::response('ok'),
        ]);

        $this->artisan('site:verifier')->assertSuccessful();

        Notification::assertSentOnDemandTimes(SiteEnPanne::class, 1);
        Notification::assertSentOnDemand(
            SiteEnPanne::class,
            fn (SiteEnPanne $alerte) => $alerte->site->nom === 'devisassurancedecennale.fr',
        );
    }

    public function test_sans_destinataire_la_panne_est_seulement_journalisee(): void
    {
        config(['surveillance.destinataires' => []]);
        Http::fake(['*' => Http::response('panne', 500)]);

        $this->artisan('site:verifier')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_un_courriel_qui_ne_part_pas_n_arrete_pas_la_verification(): void
    {
        $this->creerSite('autre-site.fr');
        Http::fake(['*' => Http::response('panne', 500)]);
        $this->mock(Dispatcher::class)
            ->shouldReceive('send')
            ->twice()
            ->andThrow(new RuntimeException('SMTP injoignable'));

        // Les deux sites sont vérifiés, et l'échec se voit dans le code de sortie.
        $this->artisan('site:verifier')->assertFailed();

        Http::assertSentCount(6);
    }

    public function test_le_courriel_nomme_le_site_l_adresse_et_l_erreur(): void
    {
        $alerte = new SiteEnPanne(Site::query()->sole(), 'https://devisassurancedecennale.fr', 'HTTP 503');

        $message = $alerte->toMail(new AnonymousNotifiable);
        $html = (string) $message->render();

        $this->assertSame('devisassurancedecennale.fr ne répond pas', $message->subject);
        $this->assertStringContainsString('https://devisassurancedecennale.fr', $html);
        $this->assertStringContainsString('HTTP 503', $html);
    }

    public function test_est_planifiee_toutes_les_5_minutes(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('*/5 * * * *  php artisan site:verifier')
            ->assertSuccessful();
    }

    private function creerSite(string $nom): void
    {
        Site::query()->create(['nom' => $nom, 'token_hash' => Site::hacherToken(Site::genererToken())]);
    }
}
