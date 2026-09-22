<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Notifications\SiteEnPanne;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

#[Signature('site:verifier')]
#[Description('Charge la page de chaque site et envoie un courriel pour chacun qui ne répond pas')]
class VerifierSites extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $resultat = self::SUCCESS;

        foreach (Site::query()->orderBy('nom')->get() as $site) {
            $url = $this->url($site);
            $panne = $this->panne($url);

            if ($panne === null) {
                $this->components->twoColumnDetail($site->nom, '<fg=green>répond</>');

                continue;
            }

            $this->components->twoColumnDetail($site->nom, "<fg=red>{$panne}</>");
            Log::warning("« {$site->nom} » ne répond pas : {$panne}", ['url' => $url]);

            // Un courriel qui ne part pas n'empêche pas de vérifier les sites suivants.
            try {
                $this->prevenir($site, $url, $panne);
            } catch (Throwable $e) {
                report($e);
                $this->components->error("Le courriel pour « {$site->nom} » n'est pas parti : {$e->getMessage()}");
                $resultat = self::FAILURE;
            }
        }

        return $resultat;
    }

    /**
     * Le nom d'un site est son domaine, ex. devisassurancedecennale.fr. Un site
     * de développement (localhost:3000) n'a pas de certificat : il se charge en http.
     */
    private function url(Site $site): string
    {
        $local = in_array(Str::before($site->nom, ':'), ['localhost', '127.0.0.1'], true);

        return ($local ? 'http' : 'https')."://{$site->nom}";
    }

    /**
     * Charge la page ; rend la raison de l'échec, ou null si elle répond.
     */
    private function panne(string $url): ?string
    {
        try {
            // Trois essais espacés de 5 s : un raté isolé ne déclenche pas d'alerte.
            $reponse = Http::timeout(10)
                ->withUserAgent('devis_leads_api (surveillance)')
                ->retry(3, 5000, throw: false)
                ->get($url);
        } catch (ConnectionException $e) {
            return 'injoignable — '.$e->getMessage();
        }

        return $reponse->successful() ? null : 'HTTP '.$reponse->status();
    }

    private function prevenir(Site $site, string $url, string $panne): void
    {
        $destinataires = config('surveillance.destinataires');

        if ($destinataires === []) {
            $this->components->warn('SURVEILLANCE_DESTINATAIRES est vide : panne journalisée, aucun courriel envoyé.');

            return;
        }

        Notification::route('mail', $destinataires)->notify(new SiteEnPanne($site, $url, $panne));
    }
}
